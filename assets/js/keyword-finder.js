/**
 * Keyword Finder: the user view (Nathan's changes 2 to 5, 23 Nov 2026).
 *
 *   Keyword · Verdict (Easy win / Possible / Skip) · Why (one line) · Write this post
 *
 * Long-tail keywords carry the label "Long-tail: fewer searches, ready to buy". "Near me" keywords
 * are not post ideas: they appear once, in a Google Business Profile tip. Skip rows come last,
 * without the button (D7). No search volume, difficulty, intent, score or cost is shown, or even
 * received: modules/keyword-finder.php passes on only those fields.
 *
 * Saving a list and creating a bulk project reuse the existing handler
 * (sw_saved_search_results_keyword) and the Bulk wizard; "Write this post" is the existing
 * hand-off into the single wizard (&keyword=…&kw_src=finder[&kw_list=…]).
 *
 * Built with DOM APIs and textContent only: nothing from the server is parsed as HTML.
 */
(function (window, document, $) {
	'use strict';

	var cfg = window.improveseoKeywordFinder || {};
	var i18n = cfg.i18n || {};
	var T = function (key, fallback) { return i18n[key] || fallback; };

	var state = { seed: '', items: [], listId: 0, busy: false };
	var root, seedInput, nationwideBox, goBtn, leftEl, stateBox, results, headingEl, noteEl, wrap, tipBox, countEl, saveBtn, bulkBtn;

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

	function verdictLabel(v) {
		var map = i18n.verdicts || {};
		return map[v] || v;
	}

	function verdictClass(v) {
		return v === 'Easy win' ? 'easy' : (v === 'Skip' ? 'skip' : 'possible');
	}

	function writePostUrl(kw) {
		var url = cfg.writePostUrl || '';
		if (!url) { return '#'; }
		url += '&keyword=' + encodeURIComponent(kw) + '&kw_src=finder';
		if (state.listId > 0) { url += '&kw_list=' + state.listId; }
		return url;
	}

	function setState(kind, message) {
		stateBox.className = 'iseo-kf-state' + (kind ? ' iseo-kf-state--' + kind : '');
		stateBox.textContent = '';
		stateBox.hidden = !message;
		if (!message) { return; }
		if (kind === 'loading') { stateBox.appendChild(el('span', 'iseo-kf-spinner')); }
		stateBox.appendChild(document.createTextNode(message));
	}

	function selectedKeywords() {
		var out = [];
		wrap.querySelectorAll('tbody input[type="checkbox"]:checked').forEach(function (cb) { out.push(cb.value); });
		return out;
	}

	function updateSelection() {
		var n = selectedKeywords().length;
		countEl.textContent = n ? n + ' ' + T('selected', 'selected') : '';
		saveBtn.disabled = n === 0 || state.busy;
		bulkBtn.disabled = n === 0 || state.busy;
	}

	function renderTable() {
		wrap.textContent = '';
		if (!state.items.length) { return; }
		var table = el('table', 'iseo-kf-table');
		var thead = el('thead');
		var hr = el('tr');
		var thCheck = el('th', 'iseo-kf-check');
		var all = document.createElement('input');
		all.type = 'checkbox';
		all.setAttribute('aria-label', T('selectAll', 'Select all'));
		all.addEventListener('change', function () {
			wrap.querySelectorAll('tbody input[type="checkbox"]:not(:disabled)').forEach(function (cb) { cb.checked = all.checked; });
			updateSelection();
		});
		thCheck.appendChild(all);
		hr.appendChild(thCheck);
		hr.appendChild(el('th', '', T('keyword', 'Keyword')));
		hr.appendChild(el('th', '', T('verdict', 'Verdict')));
		hr.appendChild(el('th', '', T('why', 'Why')));
		var thAct = el('th');
		thAct.appendChild(el('span', 'screen-reader-text', T('actions', 'Actions')));
		hr.appendChild(thAct);
		thead.appendChild(hr);
		table.appendChild(thead);

		var tbody = el('tbody');
		state.items.forEach(function (item) {
			var skip = item.verdict === 'Skip';
			var tr = el('tr', skip ? 'iseo-kf-row--skip' : '');
			tr.setAttribute('data-verdict', item.verdict);

			var tdCheck = el('td', 'iseo-kf-check');
			var cb = document.createElement('input');
			cb.type = 'checkbox';
			cb.value = item.keyword;
			cb.setAttribute('aria-label', item.keyword);
			cb.disabled = skip;
			cb.addEventListener('change', updateSelection);
			tdCheck.appendChild(cb);
			tr.appendChild(tdCheck);

			var tdKw = el('td', 'iseo-kf-kw');
			tdKw.appendChild(el('span', 'iseo-kf-kw-text', item.keyword));
			if (item.long_tail) {
				tdKw.appendChild(el('span', 'iseo-kf-longtail', T('longTail', 'Long-tail: fewer searches, ready to buy')));
			}
			tr.appendChild(tdKw);

			var tdV = el('td');
			tdV.appendChild(el('span', 'iseo-kf-verdict iseo-kf-verdict--' + verdictClass(item.verdict), verdictLabel(item.verdict)));
			tr.appendChild(tdV);

			tr.appendChild(el('td', 'iseo-kf-why', item.reason || ''));

			var tdAct = el('td', 'iseo-kf-act');
			if (item.can_write && !skip) {
				var a = el('a', 'iseo-kf-write', T('writePost', 'Write this post'));
				a.href = writePostUrl(item.keyword);
				tdAct.appendChild(a);
			}
			tr.appendChild(tdAct);
			tbody.appendChild(tr);
		});
		table.appendChild(tbody);
		wrap.appendChild(table);
		updateSelection();
	}

	function renderTip(tip) {
		tipBox.textContent = '';
		if (!tip || !tip.keywords || !tip.keywords.length) {
			tipBox.hidden = true;
			return;
		}
		tipBox.appendChild(el('p', 'iseo-kf-tip-title', T('tipTitle', 'Google Business Profile tip')));
		tipBox.appendChild(el('p', 'iseo-kf-tip-text', sprintf(T('tip', 'Searches like "%s" mostly show Google Maps results, so a blog post won\'t rank for them. To show up there, keep your Google Business Profile complete and current: services, hours, photos and recent reviews.'), tip.example)));
		tipBox.appendChild(el('p', 'iseo-kf-tip-label', T('tipKeywords', 'Searches this covers:')));
		var ul = el('ul', 'iseo-kf-tip-list');
		tip.keywords.forEach(function (k) { ul.appendChild(el('li', '', k)); });
		tipBox.appendChild(ul);
		tipBox.hidden = false;
	}

	function render(data) {
		state.items = data.items || [];
		state.listId = 0;
		results.hidden = false;
		headingEl.textContent = data.place
			? sprintf(T('ideasFor', 'Post ideas for %1$s in %2$s'), data.seed, data.place)
			: sprintf(T('ideasForNation', 'Post ideas for %s'), data.seed);
		noteEl.textContent = '';
		noteEl.hidden = true;
		var missed = Array.isArray(data.not_found) ? data.not_found : [];
		if (missed.length && data.place) {
			// Some saved places are unknown to Google; the search ran for the rest of the service area.
			noteEl.textContent = sprintf(T('notFound', 'We could not find these places in Google\'s list, so they were left out: %s.'), missed.join(', '));
			noteEl.hidden = false;
		} else if (data.town_found === false || missed.length) {
			noteEl.textContent = T('townNotFound', 'We could not find that town in Google\'s list, so these ideas are for the whole country.');
			noteEl.hidden = false;
		}
		renderTable();
		renderTip(data.tip);
		if (!state.items.length && !data.tip) {
			setState('warning', T('empty', 'No post ideas came back for that keyword. Try a broader keyword, such as your main service.'));
		} else {
			setState('', '');
		}
		if (typeof data.searches_left_today === 'number') {
			leftEl.textContent = sprintf(T('left', 'Searches left today: %d'), data.searches_left_today);
			leftEl.hidden = false;
		}
	}

	function run() {
		if (state.busy) { return; }
		var seed = (seedInput.value || '').trim();
		if (!seed) {
			if (window.iseoModal) { window.iseoModal.warning({ title: T('keyword', 'Keyword'), message: T('seedRequired', 'Please enter a keyword to search for.') }); }
			seedInput.focus();
			return;
		}
		if (typeof window.iseoRequireConnection === 'function' && !window.iseoRequireConnection()) { return; }

		state.busy = true;
		state.seed = seed;
		goBtn.disabled = true;
		results.hidden = true;
		setState('loading', T('loading', 'Finding keywords your customers search for. This can take up to a minute…'));

		$.ajax({
			url: cfg.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			timeout: 190000,
			data: { action: 'improveseo_keyword_finder', nonce: cfg.nonce, seed: seed, nationwide: nationwideBox && nationwideBox.checked ? '1' : '0' }
		}).done(function (resp) {
			if (!resp || !resp.success) {
				var d = (resp && resp.data) || {};
				if (d.not_connected && typeof window.iseoShowConnectionGuard === 'function') { window.iseoShowConnectionGuard(); }
				if (d.limit_reached) {
					setState('', '');
					if (window.iseoModal) {
						window.iseoModal.warning({ title: T('limitTitle', 'Daily limit reached'), message: d.message || T('limitMessage', 'You\'ve used today\'s keyword searches for this site. You can search again tomorrow.') });
					} else {
						setState('warning', d.message || T('limitMessage', ''));
					}
					return;
				}
				setState('error', d.message || T('failed', 'The keyword search failed. Please try again.'));
				return;
			}
			render(resp.data || {});
		}).fail(function (xhr) {
			var msg = T('failed', 'The keyword search failed. Please try again.');
			if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) { msg = xhr.responseJSON.data.message; }
			setState('error', msg);
		}).always(function () {
			state.busy = false;
			goBtn.disabled = false;
			if (!results.hidden) { updateSelection(); }
		});
	}

	function listName() {
		var d = new Date();
		var stamp = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
		return ((state.seed || 'keywords').trim() + ' ' + T('selection', 'ideas') + ' ' + stamp).slice(0, 50);
	}

	/** Save the checked keywords as a list (keywords only: no figures are stored or shown). */
	function saveList(then) {
		var selected = selectedKeywords();
		if (!selected.length || state.busy) { return; }
		state.busy = true;
		saveBtn.disabled = true;
		bulkBtn.disabled = true;
		var btn = then === 'bulk' ? bulkBtn : saveBtn;
		var label = btn.textContent;
		btn.textContent = T('saving', 'Saving…');
		$.post(cfg.ajaxUrl, {
			action: 'sw_saved_search_results_keyword',
			nonce: cfg.nonce,
			proj_name: listName(),
			search_results: selected.join('\n')
		}).done(function (resp) {
			var data = (resp && resp.data) || {};
			var id = parseInt(data.id, 10) || 0;
			if (!(resp && resp.success && id > 0)) {
				if (window.iseoModal) { window.iseoModal.error({ title: label, message: data.message || T('saveFailed', 'The keyword list could not be saved. Please try again.') }); }
				return;
			}
			if (then === 'bulk' && cfg.bulkUrl) {
				window.location.href = cfg.bulkUrl + '&keyword_list=' + id;
				return;
			}
			state.listId = id;
			renderTable();
			setState('success', T('saved', 'Saved as a keyword list.'));
			if (cfg.listsUrl) {
				var a = el('a', 'iseo-kf-lists-link', T('viewLists', 'View keyword lists'));
				a.href = cfg.listsUrl;
				stateBox.appendChild(document.createTextNode(' '));
				stateBox.appendChild(a);
			}
		}).fail(function () {
			if (window.iseoModal) { window.iseoModal.error({ title: label, message: T('saveFailed', 'The keyword list could not be saved. Please try again.') }); }
		}).always(function () {
			state.busy = false;
			btn.textContent = label;
			updateSelection();
		});
	}

	$(function () {
		root = document.getElementById('iseo-kf');
		if (!root) { return; }
		seedInput = document.getElementById('iseo-kf-seed');
		nationwideBox = document.getElementById('iseo-kf-nationwide');
		goBtn = document.getElementById('iseo-kf-go');
		leftEl = root.querySelector('.iseo-kf-left');
		stateBox = root.querySelector('.iseo-kf-state');
		results = root.querySelector('.iseo-kf-results');
		headingEl = root.querySelector('.iseo-kf-heading');
		noteEl = root.querySelector('.iseo-kf-note');
		wrap = root.querySelector('.iseo-kf-wrap');
		tipBox = root.querySelector('.iseo-kf-tip');
		countEl = root.querySelector('.iseo-kf-count');
		saveBtn = root.querySelector('.iseo-kf-save');
		bulkBtn = root.querySelector('.iseo-kf-bulk');
		goBtn.addEventListener('click', run);
		seedInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); run(); } });
		saveBtn.addEventListener('click', function () { saveList('save'); });
		bulkBtn.addEventListener('click', function () { saveList('bulk'); });
	});
})(window, document, jQuery);
