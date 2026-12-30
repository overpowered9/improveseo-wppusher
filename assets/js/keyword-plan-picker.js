/**
 * Keyword plan picker (31 Dec 2026): choose keywords from a saved keyword plan, or from a saved
 * keyword list, in the post wizards.
 *
 *   Single post: "Pick from a keyword plan" next to the keyword. One page; the wizard is filled in
 *   as "Write this page" fills it (keyword, the plan page, its Target town).
 *   Bulk: plans join the Keyword List dropdown. A plan or a list shows a table: sort it however you
 *   like, tick any rows (click, Shift+click for a range, or "Select the first N"), and the keywords
 *   go into the Keywords box in the order shown. Each plan keyword keeps its page and town
 *   (hidden iseo_plan_rows), so every bulk post gets what "Write this page" gives one post.
 *
 * A keyword that already has an article is shown in amber, unticked, with the post it went to.
 * Built with DOM APIs and textContent only: nothing is parsed as HTML.
 */
(function (window, document, $) {
	'use strict';

	var cfg = window.improveseoPlanPicker || {};
	var i18n = cfg.i18n || {};
	var T = function (key, fallback) { return i18n[key] || fallback; };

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

	/** One request; a timeout or a slow/failing server ("retry") is asked once more, 3 s later. */
	function post(action, data) {
		var send = function () {
			return $.ajax({ url: cfg.ajaxUrl, method: 'POST', dataType: 'json', timeout: 45000, data: $.extend({ action: action, nonce: cfg.nonce }, data || {}) });
		};
		var d = $.Deferred();
		var again = function () { window.setTimeout(function () { send().then(d.resolve, d.reject); }, 3000); };
		send().then(function (r) {
			if (r && !r.success && r.data && r.data.retry) { again(); } else { d.resolve(r); }
		}, again);
		return d.promise();
	}

	/* ---------- data ---------- */

	function planLabel(p) {
		return p.area_label ? sprintf(T('planFor', 'Plan for %1$s in %2$s'), p.seed, p.area_label) : sprintf(T('planForNation', 'Plan for %s'), p.seed);
	}

	/** Ready plans, newest first: [{id, label}]. */
	function loadPlans() {
		return post('improveseo_keyword_plan_list').then(function (r) {
			var plans = r && r.success && r.data ? r.data.plans || [] : [];
			return plans.filter(function (p) { return p.status === 'ready' && p.pages > 0; }).map(function (p) { return { id: p.id, label: planLabel(p) }; });
		});
	}

	/** A plan's pages as picker rows (dismissed pages left out). */
	function loadPlanRows(id) {
		return post('improveseo_keyword_plan_get', { id: id }).then(function (r) {
			if (!r || !r.success || !r.data) { return $.Deferred().reject(r && r.data).promise(); }
			return (r.data.items || []).filter(function (i) { return i.status !== 'dismissed' && i.can_write; }).map(function (i, n) {
				return {
					pos: n, keyword: i.main_keyword, item: i.id, type: i.page_type, typeLabel: i.page_label, start: i.start_here || 0,
					demand: i.demand_label || '', town: i.post_town || '', noTown: !!i.post_no_town, articles: i.articles || []
				};
			});
		});
	}

	/** A saved list's keywords as rows, with what is already written for each (never fails the list). */
	function listRows(keywords) {
		var rows = keywords.map(function (k, n) { return { pos: n, keyword: k, item: 0, articles: [] }; });
		if (!rows.length) { return $.Deferred().resolve(rows).promise(); }
		return post('improveseo_keyword_plan_articles', { keywords: keywords.join('\n') }).then(function (r) {
			var known = !!(r && r.success && r.data);
			var lists = known ? r.data.articles || [] : [];
			rows.forEach(function (row, n) { row.articles = lists[n] || []; });
			rows.unknown = !known;
			return rows;
		}, function () { rows.unknown = true; return $.Deferred().resolve(rows).promise(); });
	}

	/* ---------- the table ---------- */

	var SORTS = {
		plan: function (a, b) { return a.pos - b.pos; },
		start: function (a, b) { return (a.start || 99) - (b.start || 99) || a.pos - b.pos; },
		unwritten: function (a, b) { return (a.articles.length ? 1 : 0) - (b.articles.length ? 1 : 0) || a.pos - b.pos; },
		service: function (a, b) { return (a.type === 'service' ? 0 : 1) - (b.type === 'service' ? 0 : 1) || a.pos - b.pos; },
		az: function (a, b) { return a.keyword.localeCompare(b.keyword) || a.pos - b.pos; }
	};

	function writtenNote(articles) {
		var box = el('div', 'iseo-kpp-written');
		var a = articles[0];
		var p = a.post;
		var text = articles.length > 1 ? sprintf(T('writtenMany', '%d articles already written. Latest:'), articles.length) : T('writtenOne', 'Already written:');
		box.appendChild(el('span', 'iseo-kpp-written-label', text + ' '));
		box.appendChild(el('span', 'iseo-kpp-written-title', p ? p.title : a.title));
		var meta = p ? p.status : T('notOnSite', 'not saved as a post on this site');
		if (a.date) { meta += ' · ' + a.date; }
		box.appendChild(el('span', 'iseo-kpp-written-meta', ' (' + meta + ')'));
		[[p && p.edit, T('edit', 'Edit')], [p && p.view, T('view', 'View')]].forEach(function (l) {
			if (!l[0]) { return; }
			var link = el('a', 'iseo-kpp-written-link', l[1]);
			link.href = l[0];
			link.target = '_blank';
			link.rel = 'noopener';
			box.appendChild(document.createTextNode(' · '));
			box.appendChild(link);
		});
		return box;
	}

	/**
	 * A sortable, selectable table of rows inside `mount`.
	 *   opts.mode       'single' (radio) or 'multi' (checkboxes)
	 *   opts.plan       true: plan columns and sorts (type, Start here)
	 *   opts.preselect  multi: 'unwritten' ticks every row without an article; anything else ticks none
	 *   opts.onChange   called with the selected rows, in the order shown
	 */
	function table(mount, rows, opts) {
		opts = opts || {};
		var multi = opts.mode === 'multi';
		var name = 'iseo-kpp-' + Math.random().toString(36).slice(2);
		var sort = 'plan';
		var lastClicked = -1;
		rows.forEach(function (r) { r.selected = multi && opts.preselect === 'unwritten' && !r.articles.length; });

		mount.textContent = '';
		var bar = el('div', 'iseo-kpp-bar');
		var sortLabel = el('label', 'iseo-kpp-sort', T('sortBy', 'Sort by') + ' ');
		var sortSel = el('select', 'iseo-kpp-sort-select');
		var sorts = opts.plan
			? [['plan', T('sortPlan', 'Plan order (best first)')], ['start', T('sortStart', 'Start here first')], ['unwritten', T('sortUnwritten', 'Not written first')], ['service', T('sortService', 'Service pages first')], ['az', T('sortAz', 'A to Z')]]
			: [['plan', T('sortList', 'List order')], ['unwritten', T('sortUnwritten', 'Not written first')], ['az', T('sortAz', 'A to Z')]];
		sorts.forEach(function (s) { var o = el('option', '', s[1]); o.value = s[0]; sortSel.appendChild(o); });
		sortLabel.appendChild(sortSel);
		bar.appendChild(sortLabel);

		var count, firstN;
		if (multi) {
			var pick = el('span', 'iseo-kpp-first');
			pick.appendChild(document.createTextNode(T('selectFirst', 'Select the first') + ' '));
			firstN = el('input', 'iseo-kpp-first-n');
			firstN.type = 'number';
			firstN.min = '1';
			firstN.max = String(rows.length);
			firstN.value = String(Math.min(5, rows.length));
			pick.appendChild(firstN);
			var go = el('button', 'button iseo-kpp-first-go', T('selectFirstGo', 'not yet written'));
			go.type = 'button';
			pick.appendChild(document.createTextNode(' '));
			pick.appendChild(go);
			bar.appendChild(pick);
			var all = el('button', 'button-link iseo-kpp-all', T('selectAll', 'All not written'));
			all.type = 'button';
			var none = el('button', 'button-link iseo-kpp-none', T('clear', 'Clear'));
			none.type = 'button';
			bar.appendChild(all);
			bar.appendChild(none);
			count = el('span', 'iseo-kpp-count');
			bar.appendChild(count);
			go.addEventListener('click', function () {
				var n = Math.max(0, parseInt(firstN.value, 10) || 0);
				ordered().forEach(function (r) { r.selected = false; });
				ordered().filter(function (r) { return !r.articles.length; }).slice(0, n).forEach(function (r) { r.selected = true; });
				render();
			});
			all.addEventListener('click', function () { rows.forEach(function (r) { r.selected = !r.articles.length; }); render(); });
			none.addEventListener('click', function () { rows.forEach(function (r) { r.selected = false; }); render(); });
		}
		mount.appendChild(bar);
		if (multi) { mount.appendChild(el('p', 'iseo-kpp-hint', T('multiHint', 'Tick the keywords to write. Shift+click ticks a range. Posts are written in the order shown.'))); }
		var listEl = el('ol', 'iseo-kpp-rows');
		mount.appendChild(listEl);

		function ordered() { return rows.slice().sort(SORTS[sort] || SORTS.plan); }
		function selected() { return ordered().filter(function (r) { return r.selected; }); }

		function render() {
			listEl.textContent = '';
			var shown = ordered();
			shown.forEach(function (r, idx) {
				var li = el('li', 'iseo-kpp-row' + (r.articles.length ? ' is-written' : '') + (r.selected ? ' is-selected' : ''));
				var label = el('label', 'iseo-kpp-label');
				var input = el('input', 'iseo-kpp-input');
				input.type = multi ? 'checkbox' : 'radio';
				input.name = name;
				input.checked = !!r.selected;
				input.addEventListener('click', function (e) {
					if (multi && e.shiftKey && lastClicked >= 0) {
						var from = Math.min(lastClicked, idx);
						var to = Math.max(lastClicked, idx);
						for (var k = from; k <= to; k++) { shown[k].selected = input.checked; }
					} else if (multi) {
						r.selected = input.checked;
					} else {
						rows.forEach(function (o) { o.selected = o === r; });
					}
					lastClicked = idx;
					render();
				});
				label.appendChild(input);
				var body = el('span', 'iseo-kpp-body');
				var top = el('span', 'iseo-kpp-top');
				top.appendChild(el('span', 'iseo-kpp-keyword', r.keyword));
				if (r.typeLabel) { top.appendChild(el('span', 'iseo-kpp-chip iseo-kpp-chip--' + r.type, r.typeLabel)); }
				if (r.start) { top.appendChild(el('span', 'iseo-kpp-chip iseo-kpp-chip--start', sprintf(T('startBadge', 'Start here #%d'), r.start))); }
				if (r.demand) { top.appendChild(el('span', 'iseo-kpp-demand', r.demand)); }
				body.appendChild(top);
				if (r.articles.length) { body.appendChild(writtenNote(r.articles)); }
				label.appendChild(body);
				li.appendChild(label);
				listEl.appendChild(li);
			});
			if (count) {
				var sel = selected();
				count.textContent = sprintf(T('selectedCount', '%d selected'), sel.length);
			}
			if (opts.onChange) { opts.onChange(selected()); }
		}

		sortSel.addEventListener('change', function () { sort = sortSel.value; lastClicked = -1; render(); });
		render();
		return { selected: selected };
	}

	/* ---------- the dialog (single post) ---------- */

	function dialog(title) {
		var overlay = el('div', 'iseo-kpp-overlay');
		var panel = el('div', 'iseo-kpp-dialog');
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-modal', 'true');
		panel.setAttribute('aria-label', title);
		panel.appendChild(el('h2', 'iseo-kpp-title', title));
		var body = el('div', 'iseo-kpp-dialog-body');
		var foot = el('div', 'iseo-kpp-dialog-foot');
		panel.appendChild(body);
		panel.appendChild(foot);
		overlay.appendChild(panel);
		document.body.appendChild(overlay);
		function close() { if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); } document.removeEventListener('keydown', onKey, true); }
		function onKey(e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } }
		document.addEventListener('keydown', onKey, true);
		overlay.addEventListener('click', function (e) { if (e.target === overlay) { close(); } });
		return { body: body, foot: foot, close: close };
	}

	/** Plan selector + table inside `box`; calls back with the plan's table. */
	function planChooser(box, mode, onTable, onRows) {
		var top = el('div', 'iseo-kpp-plan-row');
		var label = el('label', 'iseo-kpp-plan-label', T('choosePlan', 'Keyword plan') + ' ');
		var sel = el('select', 'iseo-kpp-plan-select');
		label.appendChild(sel);
		top.appendChild(label);
		box.appendChild(top);
		var state = el('p', 'iseo-kpp-state', T('loading', 'Loading…'));
		box.appendChild(state);
		var mount = el('div', 'iseo-kpp-table');
		box.appendChild(mount);
		loadPlans().then(function (plans) {
			if (!plans.length) {
				state.textContent = T('noPlans', 'You have no finished keyword plans yet. Make one on the Keyword Generator page.');
				sel.disabled = true;
				return;
			}
			plans.forEach(function (p) { var o = el('option', '', p.label); o.value = String(p.id); sel.appendChild(o); });
			function show() {
				state.textContent = T('loading', 'Loading…');
				state.hidden = false;
				mount.textContent = '';
				loadPlanRows(sel.value).then(function (rows) {
					state.hidden = rows.length > 0;
					state.textContent = rows.length ? '' : T('emptyPlan', 'This plan has no pages to write.');
					if (onRows) { onRows(rows, sel.value); }
					onTable(table(mount, rows, { mode: mode, plan: true }));
				}, function () { state.textContent = T('failed', 'The plan could not be loaded. Please try again.'); });
			}
			sel.addEventListener('change', show);
			show();
		}, function () { state.textContent = T('failed', 'The plan could not be loaded. Please try again.'); });
	}

	/** Fill the single wizard as "Write this page" does. */
	function useInSingle(row) {
		var $p = $('#iseo_plan_item');
		$p.attr('data-item', String(row.item)).attr('data-keyword', row.keyword).val(String(row.item));
		$('#iseo_keyword_source').val('keyword_finder');
		var $town = $('#iseo_v3_target_town');
		if ($town.length) {
			var want = row.noTown ? '__none' : row.town;
			if (want && $town.find('option').filter(function () { return this.value === want; }).length) { $town.val(want).trigger('change'); }
		}
		$('#seed_keyword').val(row.keyword).trigger('input').trigger('change');
	}

	function confirmWritten(row) {
		if (!row.articles.length || !window.iseoModal || typeof window.iseoModal.confirm !== 'function') { return $.Deferred().resolve(true).promise(); }
		var d = $.Deferred();
		window.iseoModal.confirm({
			title: T('againTitle', 'This keyword already has an article'),
			message: T('againMessage', 'Writing it again makes a second post for the same search, and the two can compete in Google. Write it anyway?'),
			primary: { label: T('againYes', 'Write it anyway') }
		}).then(function (ok) { d.resolve(!!ok); }, function () { d.resolve(false); });
		return d.promise();
	}

	function initSingle() {
		var seed = document.getElementById('seed_keyword');
		if (!seed || !document.getElementById('iseo_plan_item') || document.getElementById('iseo-kpp-open')) { return; }
		var btn = el('button', 'button iseo-kpp-open', T('pickFromPlan', 'Pick from a keyword plan'));
		btn.type = 'button';
		btn.id = 'iseo-kpp-open';
		seed.parentNode.insertBefore(btn, seed.nextSibling);
		btn.addEventListener('click', function () {
			var dlg = dialog(T('pickTitle', 'Pick a keyword from a plan'));
			var tbl = null;
			planChooser(dlg.body, 'single', function (t) { tbl = t; });
			var use = el('button', 'button button-primary', T('useKeyword', 'Use this keyword'));
			use.type = 'button';
			var cancel = el('button', 'button', T('cancel', 'Cancel'));
			cancel.type = 'button';
			dlg.foot.appendChild(cancel);
			dlg.foot.appendChild(use);
			cancel.addEventListener('click', dlg.close);
			use.addEventListener('click', function () {
				var row = tbl ? tbl.selected()[0] : null;
				if (!row) { return; }
				confirmWritten(row).then(function (ok) {
					if (!ok) { return; }
					useInSingle(row);
					dlg.close();
				});
			});
		});
	}

	/* ---------- bulk ---------- */

	function initBulk() {
		var select = document.getElementById('keyword_list_name');
		var textarea = document.getElementById('keyword_list');
		var container = document.getElementById('keyword_list_container');
		if (!select || !textarea || !container) { return; }
		var mount = el('div', 'iseo-kpp-table iseo-kpp-bulk');
		mount.hidden = true;
		container.insertBefore(mount, textarea);
		var rowsField = el('input');
		rowsField.type = 'hidden';
		rowsField.name = 'iseo_plan_rows';
		rowsField.id = 'iseo_plan_rows';
		container.appendChild(rowsField);
		var townHint = el('span', 'iseo-kpp-town-hint', T('bulkTownHint', 'Pages from a keyword plan use their own town; this choice applies to the rest.'));
		var token = 0;

		function writeKeywords(sel) {
			textarea.value = sel.map(function (r) { return r.keyword; }).join('\n');
			rowsField.value = JSON.stringify(sel.filter(function (r) { return r.item; }).map(function (r) { return { k: r.keyword, item: r.item, town: r.noTown ? '__none__' : r.town }; }));
			$(textarea).trigger('input').trigger('change');
			$('#keywordcounts').text(sel.length);
			if (typeof window.formatEstimatedTime === 'function') { $('#keywordtime').text(window.formatEstimatedTime(sel.length)); }
		}

		function showTable(rows, isPlan) {
			mount.hidden = false;
			table(mount, rows, { mode: 'multi', plan: isPlan, preselect: isPlan ? 'none' : 'unwritten', onChange: writeKeywords });
			if (rows.unknown) {
				// The server did not answer in time: nothing can be shown as written, so say so.
				mount.insertBefore(el('p', 'iseo-kpp-warn', T('unknownWritten', 'Could not check which keywords already have an article (the server was slow). Look before you write them again.')), mount.firstChild);
			}
		}

		function planChosen(id) {
			var mine = ++token;
			container.style.display = '';
			$('#create_keyword_container').hide();
			textarea.readOnly = true;
			textarea.value = '';
			mount.hidden = false;
			mount.textContent = T('loading', 'Loading…');
			var town = document.getElementById('iseo_v3_bulk_town');
			if (town && !townHint.parentNode) { town.parentNode.insertBefore(townHint, town.nextSibling); }
			loadPlanRows(id).then(function (rows) { if (mine === token) { showTable(rows, true); } }, function () {
				if (mine === token) { mount.textContent = T('failed', 'The plan could not be loaded. Please try again.'); }
			});
		}

		// A list picked: the page's own code loads its keywords into the box; then the table is built from them.
		function listChosen() {
			var mine = ++token;
			textarea.readOnly = false;
			rowsField.value = '';
			mount.hidden = true;
			if (townHint.parentNode) { townHint.parentNode.removeChild(townHint); }
			var waited = 0;
			(function wait() {
				if (mine !== token) { return; }
				var v = textarea.value;
				if ((!v || v === 'Loading keywords...') && waited < 15000) { waited += 250; window.setTimeout(wait, 250); return; }
				var keywords = String(v || '').split('\n').map(function (k) { return k.trim(); }).filter(Boolean);
				if (!keywords.length || v === 'Loading keywords...') { return; }
				mount.hidden = false;
				mount.textContent = T('loading', 'Loading…');
				listRows(keywords.slice(0, 500)).then(function (rows) { if (mine === token) { showTable(rows, false); } });
			}());
		}

		// Before the page's own handler: a plan is not a saved list it could load.
		document.addEventListener('change', function (e) {
			if (e.target !== select) { return; }
			if (/^plan:\d+$/.test(select.value)) {
				e.stopImmediatePropagation();
				e.stopPropagation();
				planChosen(select.value.slice(5));
			} else if (select.value && select.value !== 'create_new_project' && select.value !== 'none') {
				window.setTimeout(listChosen, 0);
			} else {
				++token;
				mount.hidden = true;
				rowsField.value = '';
				textarea.readOnly = false;
			}
		}, true);

		loadPlans().then(function (plans) {
			if (!plans.length) { return; }
			var group = el('optgroup');
			group.label = T('plansGroup', 'Keyword plans');
			plans.forEach(function (p) { var o = el('option', '', p.label); o.value = 'plan:' + p.id; group.appendChild(o); });
			select.appendChild(group);
			// Arrived from a plan's "Write pages in bulk" (&kw_plan=<id>).
			var want = parseInt(cfg.preselectPlan, 10) || 0;
			if (want && plans.some(function (p) { return p.id === want; })) {
				select.value = 'plan:' + want;
				planChosen(String(want));
			}
		});
		// A list chosen before this script ran (Keyword Lists' "Create Bulk Project" link).
		if (select.value && !/^plan:/.test(select.value)) { listChosen(); }
	}

	$(function () {
		if (cfg.single) { initSingle(); }
		if (cfg.bulk) { initBulk(); }
	});

	window.iseoPlanPicker = { table: table };
}(window, document, jQuery));
