/**
 * Keyword plan: the user view.
 *
 *   "Make a plan" → the server builds it in the background → this page polls until it is ready,
 *   showing service pages as soon as they are saved.
 *
 * Each page: its type (Service page / Local article / Article), the main search and the searches it
 * also covers, a demand label, the questions to answer, local details, and for a service page the
 * firms in Google's map (the Google Business to-do). "Write this page" opens the single wizard with
 * the keyword and &kw_plan_item=<id>, so the article is linked to the page.
 *
 * No volume, score, chance or cost is shown, or received: modules/keyword-plan.php passes on only
 * the fields above. Built with DOM APIs and textContent only: nothing is parsed as HTML.
 */
(function (window, document, $) {
	'use strict';

	var cfg = window.improveseoKeywordPlan || {};
	var i18n = cfg.i18n || {};
	var T = function (key, fallback) { return i18n[key] || fallback; };
	var POLL_MS = Math.max(2000, parseInt(cfg.pollMs, 10) || 4000);
	var MAX_POLLS = 450; // 30 minutes at 4 s: the server gives up on a plan after 20.

	var root, seedInput, nationwideBox, goBtn, stateBox, planBox, headingEl, noteEl, pagesEl, savedBox, savedList;
	var current = { id: 0, timer: null, polls: 0, busy: false, misses: 0 };

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) { node.className = className; }
		if (text !== undefined && text !== null) { node.textContent = text; }
		return node;
	}

	function sprintf(tpl) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return String(tpl).replace(/%(\d+\$)?[sd]/g, function (m, pos) {
			var v = pos ? args[parseInt(pos, 10) - 1] : args[i++];
			return v === undefined ? '' : String(v);
		});
	}

	function post(action, data, timeoutMs) {
		return $.ajax({
			url: cfg.ajaxUrl,
			method: 'POST',
			dataType: 'json',
			timeout: timeoutMs || 45000,
			data: $.extend({ action: action, nonce: cfg.nonce }, data || {})
		});
	}

	function setState(kind, message) {
		if (!message) {
			stateBox.hidden = true;
			stateBox.textContent = '';
			return;
		}
		stateBox.hidden = false;
		stateBox.className = 'iseo-kp-state iseo-kp-state--' + kind;
		stateBox.textContent = '';
		if (kind === 'loading') { stateBox.appendChild(el('span', 'iseo-kp-spinner')); }
		stateBox.appendChild(el('span', '', message));
	}

	function showFailure(d) {
		d = d || {};
		if (d.not_connected && typeof window.iseoShowConnectionGuard === 'function') { window.iseoShowConnectionGuard(); }
		var title = d.no_credits ? T('noCredits', 'Not enough credits') : (d.limit_reached ? T('limitTitle', 'Daily limit reached') : '');
		var message = d.message || T('failed', 'The plan could not be loaded. Please try again.');
		if (title && window.iseoModal && typeof window.iseoModal.warning === 'function') {
			window.iseoModal.warning({ title: title, message: message });
			setState('', '');
		} else {
			setState('error', message);
		}
	}

	/** The plan is empty because Business details describe another business: say so in a popup. */
	function mismatchPopup(plan) {
		if (current.mismatchShown === plan.id || !window.iseoModal || typeof window.iseoModal.confirm !== 'function') { return; }
		current.mismatchShown = plan.id;
		window.iseoModal.confirm({
			title: T('mismatchTitle', 'Your Business details do not match this service'),
			message: plan.error,
			primary: { label: T('openSettings', 'Open Business details') },
			secondary: { label: T('close', 'Close') }
		}).then(function (go) {
			if (go && cfg.settingsUrl) { window.location.href = cfg.settingsUrl; }
		});
	}

	function stopPolling() {
		if (current.timer) { window.clearTimeout(current.timer); }
		current.timer = null;
	}

	function writeUrl(item) {
		var url = cfg.writePostUrl || '';
		if (!url) { return '#'; }
		// The plan's Target town for this page, preselected in the wizard (the user can change it).
		var town = item.post_no_town ? '__none' : (item.post_town || '');
		return url + '&keyword=' + encodeURIComponent(item.main_keyword) + '&kw_src=finder&kw_plan_item=' + item.id +
			(town ? '&kw_town=' + encodeURIComponent(town) : '');
	}

	function list(title, values, className) {
		if (!values || !values.length) { return null; }
		var box = el('div', 'iseo-kp-block ' + (className || ''));
		box.appendChild(el('p', 'iseo-kp-block-title', title));
		var ul = el('ul', 'iseo-kp-list');
		values.forEach(function (v) { ul.appendChild(el('li', '', v)); });
		box.appendChild(ul);
		return box;
	}

	/** What is already written for this page or its keyword: the post, its status, Edit and View. */
	function articlesBlock(articles) {
		if (!articles || !articles.length) { return null; }
		var box = el('div', 'iseo-kp-block iseo-kp-articles');
		box.appendChild(el('p', 'iseo-kp-block-title', T('alreadyWritten', 'Already written for this keyword')));
		var ul = el('ul', 'iseo-kp-list');
		articles.forEach(function (a) {
			var li = el('li', '');
			var p = a.post;
			li.appendChild(el('strong', '', p ? p.title : a.title));
			var meta = p ? p.status : T('notOnSite', 'not saved as a post on this site');
			if (a.date) { meta += ' \u00b7 ' + a.date; }
			li.appendChild(document.createTextNode(' (' + meta + ')'));
			[[p && p.edit, T('edit', 'Edit')], [p && p.view, T('view', 'View')]].forEach(function (l) {
				if (!l[0]) { return; }
				var link = el('a', '', l[1]);
				link.href = l[0];
				link.target = '_blank';
				link.rel = 'noopener';
				li.appendChild(link);
			});
			ul.appendChild(li);
		});
		box.appendChild(ul);
		return box;
	}

	/** A keyword that already has an article: ask before writing a second post for the same search. */
	function confirmAgain(e, item) {
		if (!item.articles || !item.articles.length || !window.iseoModal || typeof window.iseoModal.confirm !== 'function') { return; }
		e.preventDefault();
		var href = e.currentTarget.href;
		window.iseoModal.confirm({
			title: T('againTitle', 'This keyword already has an article'),
			message: T('againMessage', 'Writing it again makes a second post for the same search, and the two can compete in Google. Write it anyway?'),
			primary: { label: T('againYes', 'Write it anyway') }
		}).then(function (ok) { if (ok) { window.location.href = href; } });
	}

	function setItemStatus(item, status, card) {
		card.classList.add('is-busy');
		post('improveseo_keyword_plan_item_status', { item: item.id, status: status }).done(function (r) {
			if (r && r.success) {
				item.status = status;
				item.can_write = status !== 'dismissed';
				card.parentNode.replaceChild(renderCard(item), card);
			} else {
				card.classList.remove('is-busy');
				showFailure(r && r.data);
			}
		}).fail(function () {
			card.classList.remove('is-busy');
			setState('error', T('failed', 'The plan could not be loaded. Please try again.'));
		});
	}

	function renderCard(item) {
		var hasArticles = !!(item.articles && item.articles.length);
		var card = el('div', 'iseo-kp-card iseo-kp-card--' + item.page_type + (item.status === 'dismissed' ? ' is-dismissed' : '') + (hasArticles ? ' has-articles' : ''));
		card.id = 'iseo-kp-item-' + item.id;
		var head = el('div', 'iseo-kp-card-head');
		head.appendChild(el('span', 'iseo-kp-type', item.page_label));
		if (item.start_here) { head.appendChild(el('span', 'iseo-kp-badge iseo-kp-badge--start', sprintf(T('startBadge', 'Start here #%d'), item.start_here))); }
		if (item.demand_label) { head.appendChild(el('span', 'iseo-kp-demand', item.demand_label)); }
		if (item.status === 'published') {
			head.appendChild(el('span', 'iseo-kp-badge iseo-kp-badge--published', T('published', 'Published')));
		} else if (item.written || hasArticles) {
			head.appendChild(el('span', 'iseo-kp-badge iseo-kp-badge--written', T('written', 'Written')));
		} else if (item.status === 'dismissed') {
			head.appendChild(el('span', 'iseo-kp-badge', T('dismissed', 'Dismissed')));
		}
		card.appendChild(head);
		card.appendChild(el('h3', 'iseo-kp-main', item.main_keyword));

		if (item.supporting && item.supporting.length) {
			var also = el('p', 'iseo-kp-also');
			also.appendChild(el('strong', '', T('keywords', 'Also covers') + ': '));
			also.appendChild(document.createTextNode(item.supporting.join(', ')));
			card.appendChild(also);
		}
		[list(T('outline', 'Questions to answer'), item.outline, 'iseo-kp-outline'),
			list(T('local', 'Local details to mention'), item.local_details, 'iseo-kp-local')].forEach(function (b) {
			if (b) { card.appendChild(b); }
		});
		if (item.map_firms && item.map_firms.length) {
			var firms = item.map_firms.map(function (f) {
				return f.rating !== null && f.reviews !== null ? f.name + ' (' + sprintf(T('rating', '%1$s stars, %2$s reviews'), f.rating, f.reviews) + ')' : f.name;
			});
			var gbp = list(T('mapFirms', 'Google Maps shows these firms for this search:'), firms, 'iseo-kp-gbp');
			if (gbp) { card.appendChild(gbp); }
		}
		var written = articlesBlock(item.articles);
		if (written) { card.appendChild(written); }

		var actions = el('div', 'iseo-kp-actions');
		if (item.published_url) {
			var view = el('a', 'iseo-kp-link', T('view', 'View'));
			view.href = item.published_url;
			view.target = '_blank';
			view.rel = 'noopener';
			actions.appendChild(view);
		}
		if (item.can_write) {
			var write = el('a', 'iseo-kp-write', item.written || hasArticles ? T('writeAgain', 'Write again') : T('writePage', 'Write this page'));
			write.href = writeUrl(item);
			write.addEventListener('click', function (e) { confirmAgain(e, item); });
			actions.appendChild(write);
		}
		if (item.status === 'suggested' || item.status === 'dismissed') {
			var toggle = el('button', 'iseo-kp-dismiss', item.status === 'dismissed' ? T('restore', 'Bring back') : T('dismiss', 'Not for me'));
			toggle.type = 'button';
			toggle.addEventListener('click', function () { setItemStatus(item, item.status === 'dismissed' ? 'suggested' : 'dismissed', card); });
			actions.appendChild(toggle);
		}
		card.appendChild(actions);
		return card;
	}

	/** "Start here": the 3–5 pages to write first, in order, each linked to its card. */
	function renderStartHere(plan) {
		var first = (plan.items || []).filter(function (i) { return i.start_here && i.status !== 'dismissed'; })
			.sort(function (a, b) { return a.start_here - b.start_here; });
		if (!first.length || plan.status !== 'ready') { return null; }
		var box = el('div', 'iseo-kp-start');
		box.appendChild(el('p', 'iseo-kp-block-title', T('startHere', 'Start here')));
		box.appendChild(el('p', 'iseo-kp-start-hint', T('startHereHint', 'Write these pages first.')));
		var ol = el('ol', 'iseo-kp-start-list');
		first.forEach(function (item) {
			var li = el('li', '');
			var jump = el('a', 'iseo-kp-start-link', item.main_keyword);
			jump.href = '#iseo-kp-item-' + item.id;
			li.appendChild(jump);
			li.appendChild(el('span', 'iseo-kp-start-type', ' · ' + item.page_label));
			ol.appendChild(li);
		});
		box.appendChild(ol);
		return box;
	}

	function renderPlan(plan) {
		planBox.hidden = false;
		headingEl.textContent = plan.area_label
			? sprintf(T('planFor', 'Plan for %1$s in %2$s'), plan.seed, plan.area_label)
			: sprintf(T('planForNation', 'Plan for %s'), plan.seed);
		pagesEl.textContent = '';
		// Several pages at once: the bulk wizard opens with this plan's pages to tick.
		if (plan.status === 'ready' && cfg.bulkUrl && (plan.items || []).length > 1) {
			var bulk = el('a', 'iseo-kp-bulk-link button', T('writeBulk', 'Write several pages in bulk'));
			bulk.href = cfg.bulkUrl + '&kw_plan=' + plan.id;
			pagesEl.appendChild(bulk);
		}
		var start = renderStartHere(plan);
		if (start) { pagesEl.appendChild(start); }
		(plan.items || []).forEach(function (item) { pagesEl.appendChild(renderCard(item)); });
		if (plan.status === 'running') {
			noteEl.hidden = !(plan.items && plan.items.length);
			noteEl.textContent = T('stillWorking', 'More pages are on the way. You can start writing the ones below.');
			setState('loading', plan.stage_label || T('starting', 'Starting your plan…'));
		} else if (plan.status === 'failed') {
			noteEl.hidden = true;
			setState('error', plan.error || T('failed', 'The plan could not be loaded. Please try again.'));
			if (plan.error_code === 'BUSINESS_MISMATCH') { mismatchPopup(plan); }
		} else {
			// A finished plan may say how it was found (few people search the service in those words).
			noteEl.hidden = !plan.note;
			noteEl.textContent = plan.note || '';
			setState('', '');
		}
	}

	/**
	 * A poll that got no answer (timeout, a sleeping or busy server). The plan keeps running on the
	 * server, so ask again, each time a little later (up to 30 s), and say so after a few misses.
	 */
	function missedPoll(id) {
		if (id !== current.id) { return; }
		current.misses += 1;
		if (current.misses >= 3) {
			setState('loading', T('slow', 'The server is slow to answer. Your plan keeps running; this page keeps checking.'));
		}
		if (++current.polls < MAX_POLLS) {
			current.timer = window.setTimeout(poll, Math.min(30000, POLL_MS * Math.pow(2, Math.min(current.misses, 3))));
		} else {
			stopPolling();
			goBtn.disabled = false;
			setState('error', T('gaveUp', 'The server did not answer. Your plan may still finish: open it from Your saved plans later.'));
			loadSaved();
		}
	}

	function poll() {
		var id = current.id;
		post('improveseo_keyword_plan_get', { id: id }).done(function (r) {
			if (id !== current.id) { return; }
			if (!r || !r.success) {
				if (r && r.data && r.data.retry) { missedPoll(id); return; }
				stopPolling();
				goBtn.disabled = false;
				showFailure(r && r.data);
				return;
			}
			current.misses = 0;
			renderPlan(r.data);
			if (r.data.status === 'running' && ++current.polls < MAX_POLLS) {
				current.timer = window.setTimeout(poll, POLL_MS);
			} else {
				stopPolling();
				goBtn.disabled = false;
				loadSaved();
			}
		}).fail(function () {
			// A dropped poll is not a failed plan: try again a little later.
			missedPoll(id);
		});
	}

	function openPlan(id) {
		stopPolling();
		current.id = id;
		current.polls = 0;
		current.misses = 0;
		pagesEl.textContent = '';
		planBox.hidden = true;
		setState('loading', T('starting', 'Starting your plan…'));
		poll();
	}

	/**
	 * Starting got no clear answer: the server may have started the plan anyway (and charged for it).
	 * Look for it in the saved plans before offering to start again, so nobody pays twice.
	 */
	function startUnclear(seed, startedAt) {
		setState('loading', T('checkingStart', 'The server was slow to answer. Checking whether your plan started…'));
		var tries = 0;
		var look = function () {
			post('improveseo_keyword_plan_list').done(function (r) {
				var list = r && r.success && r.data && r.data.plans ? r.data.plans : [];
				var want = seed.toLowerCase();
				var found = null;
				for (var i = 0; i < list.length; i++) {
					var p = list[i];
					var when = p.created_at ? Date.parse(p.created_at) : 0;
					if (String(p.seed || '').toLowerCase() === want && (!when || when >= startedAt - 120000)) { found = p; break; }
				}
				if (found) { openPlan(found.id); loadSaved(); return; }
				if (++tries < 4) { window.setTimeout(look, 15000); return; }
				goBtn.disabled = false;
				setState('error', T('startFailed', 'Your plan did not start. Please try again.'));
			}).fail(function () {
				if (++tries < 4) { window.setTimeout(look, 15000); return; }
				goBtn.disabled = false;
				setState('error', T('gaveUp', 'The server did not answer. Your plan may still finish: open it from Your saved plans later.'));
				loadSaved();
			});
		};
		window.setTimeout(look, 5000);
	}

	function start() {
		if (current.busy) { return; }
		var seed = (seedInput.value || '').trim();
		if (!seed) {
			setState('error', T('seedRequired', 'Please enter your main service to plan for.'));
			seedInput.focus();
			return;
		}
		current.busy = true;
		goBtn.disabled = true;
		stopPolling();
		planBox.hidden = true;
		setState('loading', T('starting', 'Starting your plan…'));
		var startedAt = Date.now();
		post('improveseo_keyword_plan_start', { seed: seed, nationwide: nationwideBox && nationwideBox.checked ? '1' : '' }, 75000).done(function (r) {
			if (r && r.success && r.data && r.data.plan_id) {
				openPlan(r.data.plan_id);
			} else if (r && r.data && r.data.retry) {
				startUnclear(seed, startedAt);
			} else {
				goBtn.disabled = false;
				showFailure(r && r.data);
			}
		}).fail(function () {
			startUnclear(seed, startedAt);
		}).always(function () { current.busy = false; });
	}

	/** Delete a saved plan after asking; its posts stay. */
	function deletePlan(p, li) {
		var ask = window.iseoModal && typeof window.iseoModal.destructive === 'function'
			? window.iseoModal.destructive({ title: T('deleteTitle', 'Delete this plan?'), message: T('deleteMessage', 'Posts you already wrote stay as they are.') })
			: $.Deferred().resolve(window.confirm(T('deleteTitle', 'Delete this plan?'))).promise();
		$.when(ask).then(function (ok) {
			if (!ok) { return; }
			li.classList.add('is-busy');
			post('improveseo_keyword_plan_delete', { id: p.id }).done(function (r) {
				if (r && r.success) {
					if (current.id === p.id) { stopPolling(); current.id = 0; planBox.hidden = true; pagesEl.textContent = ''; }
					if (li.parentNode) { li.parentNode.removeChild(li); }
					if (window.iseoToast && typeof window.iseoToast.success === 'function') { window.iseoToast.success(T('deleted', 'Plan deleted.'), ''); }
					if (!savedList.querySelector('.iseo-kp-saved-item')) { loadSaved(); }
				} else {
					li.classList.remove('is-busy');
					showFailure(r && r.data);
				}
			}).fail(function () {
				li.classList.remove('is-busy');
				setState('error', T('failed', 'The plan could not be loaded. Please try again.'));
			});
		});
	}

	function loadSaved() {
		post('improveseo_keyword_plan_list').done(function (r) {
			savedList.textContent = '';
			var plans = r && r.success && r.data ? r.data.plans || [] : [];
			if (!plans.length) {
				savedList.appendChild(el('p', 'iseo-kp-empty', T('noPlans', 'No plans yet.')));
				return;
			}
			var ul = el('ul', 'iseo-kp-saved-items');
			plans.forEach(function (p) {
				var li = el('li', 'iseo-kp-saved-item');
				var label = p.area_label ? sprintf(T('planFor', 'Plan for %1$s in %2$s'), p.seed, p.area_label) : sprintf(T('planForNation', 'Plan for %s'), p.seed);
				li.appendChild(el('span', 'iseo-kp-saved-name', label));
				var date = p.created_at ? new Date(p.created_at) : null;
				if (date && !isNaN(date.getTime())) { li.appendChild(el('span', 'iseo-kp-saved-date', date.toLocaleDateString())); }
				var info = p.status === 'running' ? T('building', 'Being built') : (p.status === 'failed' ? T('failedShort', 'Not finished') : sprintf(T('planCounts', '%1$d pages · %2$d written · %3$d published'), p.pages, p.written, p.published));
				li.appendChild(el('span', 'iseo-kp-saved-info', info));
				if (p.status !== 'failed') {
					var open = el('button', 'iseo-kp-open', T('open', 'Open'));
					open.type = 'button';
					open.addEventListener('click', function () {
						goBtn.disabled = p.status === 'running';
						openPlan(p.id);
						root.scrollIntoView({ behavior: 'smooth', block: 'start' });
					});
					li.appendChild(open);
				}
				if (p.status !== 'running') {
						var del = el('button', 'iseo-kp-delete', T('delete', 'Delete'));
						del.type = 'button';
						del.addEventListener('click', function () { deletePlan(p, li); });
						li.appendChild(del);
					}
					ul.appendChild(li);
			});
			savedList.appendChild(ul);
		});
	}

	$(function () {
		root = document.getElementById('iseo-kp');
		if (!root) { return; }
		seedInput = document.getElementById('iseo-kp-seed');
		nationwideBox = document.getElementById('iseo-kp-nationwide');
		goBtn = document.getElementById('iseo-kp-go');
		stateBox = root.querySelector('.iseo-kp-state');
		planBox = root.querySelector('.iseo-kp-plan');
		headingEl = root.querySelector('.iseo-kp-heading');
		noteEl = root.querySelector('.iseo-kp-note');
		pagesEl = root.querySelector('.iseo-kp-pages');
		savedBox = root.querySelector('.iseo-kp-saved');
		savedList = root.querySelector('.iseo-kp-saved-list');

		goBtn.addEventListener('click', start);
		seedInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); start(); } });
		savedBox.addEventListener('toggle', function () { if (savedBox.open) { loadSaved(); } });
	});
}(window, document, jQuery));
