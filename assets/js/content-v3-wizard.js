/**
 * Content v3 — single post wizard, step 1 (W2, W5, W6, W12, W15).
 *
 * Loaded only while Content v3 is active for this site (modules/content-v3.php). It owns:
 *  - the Target town choice for a local business (#iseo_v3_target_town: a saved town, "A new
 *    town…", or "Not about a specific location");
 *  - Generate / Regenerate title: generateAITitle() (custom-plugin-script.js) hands over to
 *    window.iseoV3GenerateTitle(), which asks the server for the search data lookup and the v3
 *    Title. Only the title comes back; Regenerate sends the session's earlier titles server-side;
 *  - the town check line: one sentence when the keyword names a town other than the chosen one.
 *
 * Every failure is shown by assets/js/content-v3-errors.js (window.iseoErrors). When the server says
 * v3 is off, or cannot be reached, the popup offers the standard (v2) writer, so a rollback never
 * leaves the wizard stuck; it is the user's choice, never made for them.
 */
(function ($) {
  'use strict';

  var cfg = window.iseoContentV3 || {};
  var errors = window.iseoErrors;
  if (cfg.active !== '1' || !errors) {
    return;
  }
  var t = cfg.i18n || {};
  var generatedFor = ''; // keyword the current title was generated for (Regenerate detection)
  var checkTimer = null;

  function sessionKey() {
    return $('#iseo_target_key').val() || '';
  }

  function seedKeyword() {
    return ($('#seed_keyword').val() || '').trim();
  }

  /**
   * "Write this page" from a keyword plan: the page id, while the keyword is still the page's main
   * keyword ('' otherwise). The server reads the page's supporting searches, questions and local
   * details itself; another keyword means another post, so the page is left out.
   */
  function planItem() {
    var $p = $('#iseo_plan_item');
    var id = parseInt($p.attr('data-item'), 10) || 0;
    if (!id) { return ''; }
    var k = String($p.attr('data-keyword') || '').replace(/\s+/g, ' ').trim().toLowerCase();
    return k === seedKeyword().replace(/\s+/g, ' ').toLowerCase() ? String(id) : '';
  }
  // The article request reads the hidden field itself: keep it in step with the keyword.
  $(document).on('input change', '#seed_keyword', function () {
    var $p = $('#iseo_plan_item');
    if ($p.length && $p.attr('data-item')) { $p.val(planItem() || '0'); }
  });

  /** {town, notAbout, ok} for the current choice; ok is false for a local business with no choice. */
  function townChoice() {
    var $sel = $('#iseo_v3_target_town');
    if (!$sel.length) {
      return { town: '', notAbout: false, ok: true }; // nationwide business: no town question
    }
    var v = $sel.val() || '';
    if (v === '__none') {
      return { town: '', notAbout: true, ok: true };
    }
    if (v === '__new') {
      var typed = ($('#iseo_v3_new_town').val() || '').trim();
      return { town: typed, notAbout: false, ok: typed !== '' };
    }
    return { town: v, notAbout: false, ok: v !== '' };
  }

  /** The wizard's niche key (the server maps v2 keys); Business details' niche wins server-side. */
  function nicheLabel() {
    return $('#niche_select').val() || '';
  }

  function nicheOther() {
    return ($('#niche_other').val() || '').trim();
  }

  function sprintf2(tpl, a, b) {
    return String(tpl || '').replace('%1$s', a).replace('%2$s', b);
  }

  function showTownCheck(check) {
    var $line = $('#iseo_v3_town_check');
    if (!$line.length) {
      return;
    }
    if (check && check.keyword_town && check.target_town) {
      $line.text(sprintf2(t.townCheck, check.keyword_town, check.target_town)).show();
    } else {
      $line.text('').hide();
    }
  }

  function runTownCheck() {
    var c = townChoice();
    var kw = seedKeyword();
    if (!kw || !c.town || c.notAbout) {
      showTownCheck(null);
      return;
    }
    $.post(cfg.ajaxUrl, { action: 'improveseo_v3_town_check', nonce: cfg.nonce, seed_keyword: kw, target_town: c.town })
      .done(function (res) {
        showTownCheck(res && res.success && res.data ? res.data.town_check : null);
      })
      .fail(function () {
        showTownCheck(null);
      });
  }

  function scheduleTownCheck() {
    clearTimeout(checkTimer);
    // The old answer is about the old keyword or town: hide it until the new one is in.
    showTownCheck(null);
    checkTimer = setTimeout(runTownCheck, 600);
  }

  function notify(kind, message, heading) {
    if (typeof window.ImproveSEONotification !== 'undefined' && window.ImproveSEONotification[kind]) {
      window.ImproveSEONotification[kind](message, heading);
    } else {
      window.alert(message);
    }
  }

  function hideLoading() {
    $('#loader').hide();
    if (typeof window.ImproveSEOLoading !== 'undefined') {
      window.ImproveSEOLoading.hide();
    }
  }

  window.iseoV3GenerateTitle = function () {
    if (typeof window.iseoRequireConnection === 'function' && !window.iseoRequireConnection()) {
      return;
    }
    var seedtype = $('#seed_select').val();
    if (seedtype === 'seed_option1') {
      // Exact keyword as title: nothing to generate. The search data lookup runs on Approve title.
      $('#loader').hide();
      $('.hide_on_seed_option1').hide();
      $('#gettitle').hide();
      return;
    }
    var kw = seedKeyword();
    if (!kw) {
      notify('warning', t.keywordNeeded, t.keywordHeading);
      return;
    }
    $('#error_seed_keyword').html('');
    var c = townChoice();
    if (!c.ok) {
      var msg = $('#iseo_v3_target_town').val() === '__new' ? t.newTownEmpty : t.chooseTown;
      $('#error_iseo_v3_target_town').text(msg);
      notify('warning', msg, t.townHeading);
      return;
    }
    $('#error_iseo_v3_target_town').text('');

    $('#gettitle').css({ display: 'flex' });
    $('.hide_on_seed_option1').show();
    if (typeof window.ImproveSEOLoading !== 'undefined') {
      window.ImproveSEOLoading.show({ title: t.generating, message: t.generatingMsg });
    }

    var regenerate = generatedFor !== '' && generatedFor === kw.toLowerCase();
    errors.post({
      action: 'improveseo_v3_generate_title',
      session_key: sessionKey(),
      seed_keyword: kw,
      target_town: c.town,
      not_about_location: c.notAbout ? '1' : '0',
      language: $('#language').val() || '',
      niche: nicheLabel(),
      niche_other: nicheOther(),
      regenerate: regenerate ? '1' : '0',
      plan_item: planItem(),
      // FD2 / FD4: this post's ideal client and service (absent → Business details).
      ideal_client: idealClient() === null ? undefined : idealClient(),
      featured_service: serviceValue() === null ? undefined : serviceValue()
    }, { timeout: 270000 }).then(function (r) {
      hideLoading();
      if (!r.ok) {
        errors.show(r.err, { title: t.failedTitle, v2: true, hint: t.typeOwnHint }).then(function (action) {
          if (action === 'retry') {
            window.iseoV3GenerateTitle();
          } else if (action === 'v2' && typeof window.generateAITitle === 'function') {
            errors.useStandardWriter();
            window.generateAITitle({ forceV2: true });
          }
        });
        return;
      }
      var d = r.data;
      showTownCheck(d.town_check);
      if (d.failed || !d.title) {
        // T6: three failed attempts leave the title box empty for the user to type.
        $('#maintitlearea').val('');
        $('#aigeneratedtitle').val('');
        modal('warning', { title: t.failedTitle, message: d.message || t.genericError, primary: { label: t.tryAgain }, secondary: { label: t.typeOwn } }).then(function (result) {
          if (result === 'primary') {
            window.iseoV3GenerateTitle();
          } else {
            $('#maintitlearea').trigger('focus');
          }
        });
        return;
      }
      $('#maintitlearea').val(d.title);
      $('#aigeneratedtitle').val(d.title);
      $('#reload-btn-text').text('Regenerate');
      generatedFor = kw.toLowerCase();
      window.iseoV3SessionUsed = true;
    });
  };

  /* ----------------------------------------------------------------------------------
   * Approve title on step 1 (Task 1, 23 Nov 2026: RO3, RO4, FD6, FD7, FD8). Ticking "Approve"
   * runs the title check, research and the Planner at once; the post size (the Planner's
   * suggestion and reason, sizes too small for the title greyed out with a one-click fix), the
   * "Article type: … · change" line and, when flagged, the regulated line appear under the title.
   * Editing an approved title un-approves it with "Changing the approved title reruns research";
   * changing only its number reruns just the title check (the server keeps research and the
   * plan) and the size follows the new minimum. A new keyword, town, service or ideal client
   * also un-approves. The plan is cached per title and inputs, so Previous/Next never plans twice.
   * ---------------------------------------------------------------------------------- */
  var SIZE_VALUES = { small: '600 to 1200 words', medium: '1200 to 2400 words', large: '2400 to 3600 words' };
  var SIZE_ORDER = ['small', 'medium', 'large'];
  // Items each size can hold at the strictest 60 words per item, never above 15 (server:
  // planner-fallback.ts SIZE_TARGETS / STRICTEST_WORDS_PER_ITEM / NUMBERED_ITEMS_CAP).
  var SIZE_ITEM_CAP = { small: 8, medium: 15, large: 15 };
  var lastApproveSig = '';
  var approvedTitleText = '';
  var numberTimer = null;
  window.iseoV3Plan = null;

  function approvedTitle() {
    if ($('#seed_select').val() === 'seed_option1') {
      return seedKeyword(); // "Exact Keyword as Title" (v2 pages only; the v3 wizard has one title box)
    }
    return ($('#maintitlearea').val() || '').trim();
  }

  /** FD2: the ideal client for this post (null when the field is not on the page). */
  function idealClient() {
    var $i = $('#iseo_v3_ideal_client');
    return $i.length ? ($i.val() || '').trim() : null;
  }

  /** FD4: the service to feature ('' = none; null when the picker is not on the page). */
  function serviceValue() {
    var $s = $('#iseo_v3_service');
    if (!$s.length) {
      return null;
    }
    var v = $s.val() || '';
    return v === '__new' ? ($('#iseo_v3_new_service').val() || '').trim() : v;
  }

  /** Per-post business fields for the title and approve requests (absent → Business details). */
  function postFields(data) {
    var ic = idealClient();
    var sv = serviceValue();
    if (ic !== null) { data.ideal_client = ic; }
    if (sv !== null) { data.featured_service = sv; }
    $('#iseo_v3_featured_service').val(sv || '');
    return data;
  }
  window.iseoV3PostFields = postFields;

  function numberFree(title) {
    return String(title || '').toLowerCase().replace(/\d+/g, '#').replace(/\s+/g, ' ').trim();
  }

  function titleItems(title) {
    var m = /(?:^|\s)(\d{1,3})(?=\s)/.exec(' ' + String(title || '') + ' ');
    return m ? parseInt(m[1], 10) : null;
  }

  function inputsSig() {
    var c = townChoice();
    return [seedKeyword(), c.town, c.notAbout ? '1' : '0', $('#language').val() || '', serviceValue() || '', idealClient() || ''].join('|').toLowerCase();
  }

  function sizeKeyFromValue(v) {
    for (var k in SIZE_VALUES) {
      if (Object.prototype.hasOwnProperty.call(SIZE_VALUES, k) && SIZE_VALUES[k] === v) {
        return k;
      }
    }
    return '';
  }

  function sizeLabel(k) {
    return ({ small: t.sizeSmall, medium: t.sizeMedium, large: t.sizeLarge })[k] || k;
  }

  /** FD6: sizes below the minimum are greyed out (and in the hidden priced select that bills). */
  function applyMinimumSize(minimum) {
    var minIdx = Math.max(0, SIZE_ORDER.indexOf(minimum));
    $('#iseo_v3_post_size option').each(function () {
      $(this).prop('disabled', SIZE_ORDER.indexOf(this.value) < minIdx);
    });
    $('#post_size option').each(function () {
      var key = sizeKeyFromValue(this.value);
      $(this).prop('disabled', key !== '' && SIZE_ORDER.indexOf(key) < minIdx);
    });
  }

  function setSize(key) {
    if (!SIZE_VALUES[key]) {
      return;
    }
    $('#iseo_v3_post_size').val(key);
    // #post_size is what the credit check and the generation read; keep it in step.
    $('#post_size').val(SIZE_VALUES[key]).trigger('change');
  }

  /** FD6: the reason a size is greyed out, and the one-click fix that lowers the number in the title. */
  function renderSizeFix(minimum, title) {
    var $fix = $('#iseo_v3_size_fix').empty().hide();
    var minIdx = SIZE_ORDER.indexOf(minimum);
    var items = titleItems(title);
    if (minIdx <= 0 || !items) {
      return;
    }
    var blocked = SIZE_ORDER.slice(0, minIdx);
    $fix.append(document.createTextNode(sprintf2(t.sizeTooSmall, String(items), blocked.map(sizeLabel).join(', ')) + ' '));
    var target = blocked[blocked.length - 1];
    var fits = SIZE_ITEM_CAP[target];
    if (fits && fits < items) {
      $('<a href="#" class="iseo-v3-size-fix-link"></a>')
        .text(sprintf2(t.sizeFixButton, String(fits), sizeLabel(target)))
        .attr('data-fits', String(fits))
        .appendTo($fix);
    }
    $fix.show();
  }

  function typeLabel(type) {
    return ({ cost: t.typeCost, decision: t.typeDecision, question: t.typeQuestion, topic: t.typeTopic })[type] || type;
  }

  /**
   * Step 2 (11.3, 23 Nov): the top 5 of the Planner's up to 10 questions, most useful first. Each
   * row's "Different question" swaps in the next unused question from the same list (no extra call)
   * and clears that answer; when the list runs out every button is greyed out. Optional, not saved.
   */
  var OWNER_SHOWN = 5;
  function renderOwnerQuestions(all) {
    var pool = (all || []).filter(function (q) { return typeof q === 'string' && q.trim(); });
    var next = Math.min(OWNER_SHOWN, pool.length);
    var $q = $('#iseo_v3_owner_questions').empty();
    if (!pool.length) {
      return;
    }
    $q.append($('<p style="margin:0 0 6px;font-weight:600;"></p>').text(t.ownerHeading || ''));
    function syncButtons() {
      var done = next >= pool.length;
      $q.find('.iseo-v3-owner-swap').prop('disabled', done).attr('aria-disabled', done ? 'true' : 'false')
        .attr('title', done ? (t.noMoreQuestions || '') : '').css('opacity', done ? 0.5 : 1);
    }
    pool.slice(0, next).forEach(function (question, i) {
      var id = 'iseo_v3_owner_answer_' + i;
      var $field = $('<div class="seo-form-field iseo-v3-owner-q"></div>');
      var $label = $('<label></label>').attr('for', id).text(question);
      // Named so the wizard form carries them to the article request (iseo_v3_owner_q[] / _a[]).
      var $hidden = $('<input type="hidden" name="iseo_v3_owner_q[]">').val(question);
      var $answer = $('<textarea class="form-control" rows="2" maxlength="600" name="iseo_v3_owner_a[]"></textarea>')
        .attr('id', id).attr('data-question', question).attr('placeholder', t.ownerPlaceholder || '');
      var $swap = $('<button type="button" class="button button-small iseo-v3-owner-swap" style="margin-top:4px;"></button>').text(t.differentQuestion || 'Different question');
      $swap.on('click', function () {
        if (next >= pool.length) {
          return;
        }
        var q = pool[next];
        next += 1;
        $label.text(q);
        $hidden.val(q);
        $answer.val('').attr('data-question', q);
        syncButtons();
      });
      $field.append($label, $hidden, $answer, $swap);
      $q.append($field);
    });
    syncButtons();
  }

  function renderPlan(d) {
    var plan = d.plan || {};
    var type = plan.article_type || 'topic';
    $('#iseo_v3_article_type').val(type).hide();
    $('#iseo_v3_type_label').text(typeLabel(type));
    applyMinimumSize(plan.minimum_size || 'small');
    setSize(plan.post_size || plan.minimum_size || 'small');
    $('#iseo_v3_size_reason').text(plan.size_reason || '');
    renderSizeFix(plan.minimum_size || 'small', d.title || approvedTitle());

    renderOwnerQuestions(plan.owner_questions || []);

    // FD8: Keep / Turn off for a post-level suggestion. Not shown for a business confirmed as
    // Regulated: the business level applies (the article request then sends no override).
    var r = d.regulated || {};
    if (r.suggested && r.by !== 'business') {
      var text = r.phrase ? sprintf2(t.regulatedTopic, r.phrase, '') : sprintf2(t.regulatedPlanner, r.reason || t.regulatedGeneric, '');
      $('#iseo_v3_regulated_text').text(text);
      $('input[name="iseo_v3_regulated_choice"][value="keep"]').prop('checked', true);
      $('#iseo_v3_regulated_shown').val('1');
      $('#iseo_v3_regulated').show();
    } else {
      $('#iseo_v3_regulated_shown').val('0');
      $('#iseo_v3_regulated').hide();
    }

    var notes = [];
    if (d.fallback) {
      notes.push(t.planFallback);
    }
    if (d.research && d.research.status && d.research.status !== 'ok' && d.research.status !== 'kept') {
      notes.push(t.researchSkipped);
    }
    $('#iseo_v3_plan_note').text(notes.join(' ')).toggle(notes.length > 0);
    $('#iseo_v3_reruns_line').hide();
    $('#iseo_v3_plan').show();
  }

  /**
   * Approve title on the server: title check → research → Planner (or the number-only check).
   * opts.quiet: no loading popup. opts.keep: plan again because the server no longer holds this
   * post's plan (it keeps one for a week): what the user chose and typed on step 2 stays.
   */
  function runApprove(opts) {
    opts = opts || {};
    return new Promise(function (resolve) {
      if (!window.iseoContentV3 || window.iseoContentV3.active !== '1') {
        resolve(true);
        return;
      }
      var title = approvedTitle();
      var kw = seedKeyword();
      var c = townChoice();
      if (!c.ok) {
        var msg = $('#iseo_v3_target_town').val() === '__new' ? t.newTownEmpty : t.chooseTown;
        $('#error_iseo_v3_target_town').text(msg);
        notify('warning', msg, t.townHeading);
        resolve(false);
        return;
      }
      if ($('#iseo_v3_service').val() === '__new' && !serviceValue()) {
        notify('warning', t.newServiceEmpty, t.planFailedHeading);
        resolve(false);
        return;
      }
      if (!title) {
        notify('warning', t.approveFirst, t.planFailedHeading);
        resolve(false);
        return;
      }
      var sig = [title.toLowerCase(), inputsSig()].join('|');
      if (sig === lastApproveSig && window.iseoV3Plan && !opts.keep) {
        resolve(true);
        return;
      }
      if (!opts.quiet && typeof window.ImproveSEOLoading !== 'undefined') {
        window.ImproveSEOLoading.show({ title: t.planning, message: t.planningMsg });
      }
      errors.post(postFields({
        action: 'improveseo_v3_approve_title',
        session_key: sessionKey(),
        title: title,
        seed_keyword: kw,
        target_town: c.town,
        not_about_location: c.notAbout ? '1' : '0',
        language: $('#language').val() || '',
        niche: nicheLabel(),
        niche_other: nicheOther(),
        plan_item: planItem()
      }), { timeout: 450000 }).then(function (r) {
        hideLoading();
        if (!r.ok) {
          errors.show(r.err, { title: t.planFailedHeading, v2: true }).then(function (action) {
            if (action === 'retry') {
              resolve(runApprove(opts));
            } else if (action === 'v2') {
              errors.useStandardWriter();
              resolve(true);
            } else {
              resolve(false);
            }
          });
          return;
        }
        window.iseoV3Plan = r.data;
        window.iseoV3SessionUsed = true;
        lastApproveSig = sig;
        approvedTitleText = title;
        if (opts.keep) {
          keepChoices(r.data.plan || {});
        } else {
          renderPlan(r.data);
        }
        if (r.data.title_notes && r.data.title_notes.length && !r.data.number_only && !opts.keep) {
          notify('info', r.data.title_notes.join(' '), t.titleNotesHeading);
        }
        resolve(true);
      });
    });
  }

  /** A plan made again mid-wizard: only a size the title no longer fits changes. */
  function keepChoices(plan) {
    var minimum = plan.minimum_size || 'small';
    var size = $('#iseo_v3_post_size').val() || '';
    applyMinimumSize(minimum);
    if (SIZE_ORDER.indexOf(size) < SIZE_ORDER.indexOf(minimum)) {
      setSize(minimum);
    }
  }

  // The user chose the standard writer in an error popup (content-v3-errors.js): its own size box
  // (every size, with the price) takes the place of the v3 plan and questions on this form.
  $(document).on('iseo:standard-writer', function () {
    $('#iseo_v3_plan, #iseo_v3_reruns_line, #iseo_v3_owner_questions').hide();
    $('#post_size option').prop('disabled', false);
    var $size = $('[data-iseo-v3-hidden="post_size"]').show();
    if (window.iseoToast) {
      window.iseoToast.info(t.standardOn, $size.is(':visible') ? t.standardOnSize : '');
    }
  });

  /** The server no longer holds this post's plan: plan it again, then the article can be written. */
  window.iseoV3Replan = function () {
    window.iseoV3RequestId = null;
    return runApprove({ keep: true });
  };

  /** Back to "not approved": the plan is hidden; a title edit also shows the RO4 line. */
  function unapprove(showLine) {
    window.iseoV3Plan = null;
    lastApproveSig = '';
    approvedTitleText = '';
    $('#iseo_v3_plan').hide();
    $('#iseo_v3_reruns_line').toggle(!!showLine);
    var $box = $('#checkbox_need');
    if ($box.prop('checked')) {
      $box.prop('checked', false).trigger('change');
    }
  }

  // Ticking "Approve" plans the article right away (step 1).
  $(document).on('change', '#checkbox_need', function () {
    if (!this.checked || !window.iseoContentV3 || window.iseoContentV3.active !== '1') {
      return;
    }
    var box = this;
    runApprove().then(function (ok) {
      if (!ok && box.checked) {
        $(box).prop('checked', false).trigger('change');
      }
    });
  });

  // RO4: editing the approved title.
  $(document).on('input', '#maintitlearea', function () {
    if (!window.iseoV3Plan || !approvedTitleText) {
      return;
    }
    var now = approvedTitle();
    clearTimeout(numberTimer);
    if (now === approvedTitleText) {
      return;
    }
    if (titleItems(now) && numberFree(now) === numberFree(approvedTitleText)) {
      // Only the number changed: the title check runs again; research and the plan stay.
      numberTimer = setTimeout(function () { runApprove({ quiet: true }); }, 700);
      return;
    }
    unapprove(true);
  });

  // A new keyword, town, service or ideal client makes the plan stale (DC6: a new keyword clears it).
  $(document).on('input change', '#seed_keyword, #iseo_v3_target_town, #iseo_v3_new_town, #iseo_v3_service, #iseo_v3_new_service, #iseo_v3_ideal_client, #language', function () {
    if (window.iseoV3Plan && approvedTitleText && inputsSig() !== lastApproveSig.split('|').slice(1).join('|')) {
      unapprove(false);
    }
  });

  // FD7: "change" opens the article type dropdown.
  $(document).on('click', '#iseo_v3_type_change', function (e) {
    e.preventDefault();
    $('#iseo_v3_article_type').toggle();
  });
  $(document).on('change', '#iseo_v3_article_type', function () {
    $('#iseo_v3_type_label').text(typeLabel($(this).val()));
  });

  // FD6: the one-click fix lowers the number in the title (then the number-only check runs).
  $(document).on('click', '.iseo-v3-size-fix-link', function (e) {
    e.preventDefault();
    var fits = $(this).attr('data-fits');
    var title = approvedTitle();
    var fixed = (' ' + title + ' ').replace(/(\s)(\d{1,3})(?=\s)/, '$1' + fits).trim();
    if (fixed !== title) {
      $('#maintitlearea').val(fixed).trigger('input');
    }
  });

  // FD4: "A new service…" shows its text box.
  $(document).on('change', '#iseo_v3_service', function () {
    $('#iseo_v3_new_service').toggle($(this).val() === '__new');
  });

  /* ---- RO5: credits for the chosen size, then the save prompt (Next) ---- */

  function modal(kind, spec) {
    if (window.iseoModal && window.iseoModal[kind]) {
      return window.iseoModal[kind](spec);
    }
    return Promise.resolve(window.confirm(spec.message) ? 'primary' : 'secondary');
  }

  function confirmCredits() {
    var key = $('#iseo_v3_post_size').val() || sizeKeyFromValue($('#post_size').val());
    var price = window.iseoCreditEstimate && typeof window.iseoCreditEstimate.unitPrice === 'function' ? window.iseoCreditEstimate.unitPrice(SIZE_VALUES[key]) : null;
    var message = price ? sprintf2(t.creditConfirm, sizeLabel(key), String(price)) : sprintf2(t.creditConfirmNoPrice, sizeLabel(key), '');
    return modal('info', { title: t.creditHeading, message: message, primary: { label: t.continue }, secondary: { label: t.cancel } })
      .then(function (r) { return r === 'primary'; });
  }

  var answered = {}; // change key + value already answered in a save prompt: never asked twice

  function savePrompt(changes) {
    var open = changes.filter(function (c) { return c.value !== '' && !answered[c.key + '|' + c.value]; });
    if (!open.length || !window.iseoModal) {
      return Promise.resolve(true);
    }
    var list = document.createElement('div');
    open.forEach(function (c, i) {
      var row = document.createElement('label');
      row.style.display = 'block';
      row.style.margin = '6px 0';
      var box = document.createElement('input');
      box.type = 'checkbox';
      box.className = 'iseo-v3-save-tick';
      box.setAttribute('data-i', String(i));
      row.appendChild(box);
      row.appendChild(document.createTextNode(' ' + c.label + ': ' + (c.display || c.value)));
      list.appendChild(row);
    });
    return modal('info', { title: t.saveHeading, message: t.saveLead, content: list, primary: { label: t.saveTicked }, secondary: { label: t.saveSkip } })
      .then(function (r) {
        var ticked = {};
        if (r === 'primary') {
          list.querySelectorAll('.iseo-v3-save-tick').forEach(function (b) {
            if (b.checked) {
              var c = open[Number(b.getAttribute('data-i'))];
              ticked[c.key] = c.value;
            }
          });
        }
        open.forEach(function (c) { answered[c.key + '|' + c.value] = true; });
        if (!Object.keys(ticked).length) {
          return true;
        }
        return errors.post({ action: 'improveseo_v3_save_details', details: ticked }, { timeout: 60000 })
          .then(function (r) {
            if (!r.ok) {
              // The post uses these values either way, so the wizard goes on.
              notify('warning', t.saveFailed, t.saveHeading);
            } else {
              notify('success', t.saveDone, t.saveHeading);
              if (ticked.ideal_client !== undefined) { $('#iseo_v3_ideal_client').attr('data-saved', ticked.ideal_client); }
              if (ticked.business_description !== undefined) { $('#iseo_v3_business_description').attr('data-saved', ticked.business_description); }
              if (ticked.stand_out !== undefined) { $('#iseo_v3_stand_out').attr('data-saved', ticked.stand_out); }
              if (ticked.proof !== undefined) { $('#iseo_v3_proof').attr('data-saved', ticked.proof); }
              if (ticked.tone !== undefined) { $('#iseo_v3_tone_wrap select').attr('data-saved', ticked.tone); }
              if (ticked.cta_text !== undefined) { $('#call_to_action').attr('data-saved', ticked.cta_text); }
              if (ticked.cta_url !== undefined) { $('#cta_url').attr('data-saved', ticked.cta_url); }
              if (ticked.cta_phone !== undefined) { $('#iseo_v3_cta_phone').attr('data-saved', ticked.cta_phone); }
              if (ticked.point_of_view !== undefined) { cfg.pov = ticked.point_of_view; }
            }
            return true;
          });
      });
  }

  function stepOneChanges() {
    var out = [];
    var c = townChoice();
    if ($('#iseo_v3_target_town').val() === '__new' && c.town) {
      out.push({ key: 'town', label: t.labelTown, value: c.town });
    }
    if ($('#iseo_v3_service').val() === '__new' && serviceValue()) {
      out.push({ key: 'service', label: t.labelService, value: serviceValue() });
    }
    var $ic = $('#iseo_v3_ideal_client');
    if ($ic.length && ($ic.val() || '').trim() !== ($ic.attr('data-saved') || '').trim()) {
      out.push({ key: 'ideal_client', label: t.labelIdealClient, value: ($ic.val() || '').trim() });
    }
    return out;
  }

  function stepTwoChanges() {
    var out = [];
    var $pov = $('select[name="point_of_view"][data-iseo-v3-pov]');
    if ($pov.length && $pov.val() && $pov.val() !== cfg.pov) {
      out.push({ key: 'point_of_view', label: t.labelPov, value: $pov.val(), display: $pov.find('option:selected').text() });
    }
    // Spec, step 2: a tone or call to action changed from its Business details value is offered for
    // saving too (prefilled from data-saved; GenerateAIpopuphtml.php).
    var $tone = $('#iseo_v3_tone_wrap select');
    if ($tone.length && $tone.attr('data-saved') !== undefined && $tone.val() && $tone.val() !== $tone.attr('data-saved')) {
      out.push({ key: 'tone', label: t.labelTone, value: $tone.val(), display: $tone.find('option:selected').text() });
    }
    [['#iseo_v3_business_description', 'business_description', t.labelDescription], ['#iseo_v3_stand_out', 'stand_out', t.labelStandOut], ['#iseo_v3_proof', 'proof', t.labelProof]].forEach(function (f) {
      var $f = $(f[0]);
      if ($f.length && ($f.val() || '').trim() !== ($f.attr('data-saved') || '').trim() && ($f.val() || '').trim() !== '') {
        out.push({ key: f[1], label: f[2], value: ($f.val() || '').trim(), display: ($f.val() || '').trim().slice(0, 80) });
      }
    });
    // The CTA fields carry data-saved only under v3 (the single wizard's own fields, not the bulk ones).
    [['#call_to_action', 'cta_text', t.labelCtaText], ['#cta_url', 'cta_url', t.labelCtaUrl], ['#iseo_v3_cta_phone', 'cta_phone', t.labelCtaPhone]].forEach(function (f) {
      var $f = $(f[0]);
      if ($f.length && $f.attr('data-saved') !== undefined && ($f.val() || '').trim() !== ($f.attr('data-saved') || '').trim() && ($f.val() || '').trim() !== '') {
        out.push({ key: f[1], label: f[2], value: ($f.val() || '').trim(), display: ($f.val() || '').trim().slice(0, 80) });
      }
    });
    return out;
  }

  /** Next, step 1 → 2 (called by the wizard after its connection/credit check). */
  window.iseoV3BeforeAdvance = function () {
    var wasOn = !!window.iseoContentV3 && window.iseoContentV3.active === '1';
    return runApprove().then(function (ok) {
      if (!ok || !window.iseoContentV3 || window.iseoContentV3.active !== '1') {
        // Moved to the standard writer just now: stay here, so its size and price are seen first.
        return ok && !wasOn;
      }
      return confirmCredits().then(function (go) {
        if (!go) {
          return false;
        }
        return savePrompt(stepOneChanges());
      });
    });
  };

  /** Next, step 2 → 3: the same save prompt for what changed on step 2. */
  window.iseoV3BeforeLeaveStep2 = function () {
    if (!window.iseoContentV3 || window.iseoContentV3.active !== '1') {
      return Promise.resolve(true);
    }
    return savePrompt(stepTwoChanges());
  };

  /** RO7: "Approve Content" (step 4 → 5) writes the meta from the article being approved. */
  window.iseoV3BeforeApproveContent = function () {
    if (!window.iseoContentV3 || window.iseoContentV3.active !== '1') {
      return Promise.resolve(true);
    }
    var html = '';
    try {
      html = window.tinymce && window.tinymce.activeEditor ? window.tinymce.activeEditor.getContent() : '';
    } catch (e) {
      html = '';
    }
    if (!html) {
      html = $('#showmydataindivText').val() || '';
    }
    if (!html.replace(/<[^>]+>/g, '').trim()) {
      return Promise.resolve(true);
    }
    if (typeof window.ImproveSEOLoading !== 'undefined') {
      window.ImproveSEOLoading.show({ title: t.metaWriting, message: t.metaWritingMsg });
    }
    return errors.post({ action: 'improveseo_v3_meta', session_key: sessionKey(), content: html }, { timeout: 150000 }).then(function (r) {
      hideLoading();
      if (r.ok && (r.data.meta_title || r.data.meta_description)) {
        $('#meta_title').val(r.data.meta_title || '').trigger('input');
        $('#meta_descreption').val(r.data.meta_description || '').trigger('input');
        return true;
      }
      // The article is safe: the next step has both boxes, so typing them is always a way on. A
      // limit ("already written several times") does not pass by trying again.
      var err = r.ok ? { code: 'failed', message: t.metaFailed } : r.err;
      return errors.show(err, {
        title: t.metaFailedHeading,
        hint: t.metaTypeHint,
        closeLabel: t.metaTypeMyself,
        noRetry: err.code === 'rate_limited',
        noReplan: true
      }).then(function (action) {
        return action === 'retry' ? window.iseoV3BeforeApproveContent() : true;
      });
    });
  };

  /**
   * After Generate AI Post (W4, W11): keep the article's proof level and generation id for the
   * saved post, and when the checks still found problems after the Writer's second run, say so
   * plainly with "Use anyway" or "Regenerate".
   */
  window.iseoV3LastArticle = null;
  window.iseoV3AfterArticle = function (data) {
    if (!data || !data.v3) {
      // The standard writer wrote this one: nothing of an earlier v3 article applies to it.
      window.iseoV3LastArticle = null;
      $('#ai_v3_proof_level_hidden, #ai_v3_generation_id_hidden').val('');
      $('#iseo_v3_step4_notes').empty().hide();
      return;
    }
    window.iseoV3LastArticle = data.v3;
    $('#ai_v3_proof_level_hidden').val(data.v3.proof_level || '');
    $('#ai_v3_generation_id_hidden').val(data.v3.generation_id || '');
    // 11.2 / R4 (23 Nov): step 4 says how many owner answers the article used, and what Repair
    // could not fix in plain words (e.g. "answer the owner questions to make this article yours").
    var notFixed = (data.v3.not_fixed || []).filter(function (m) { return typeof m === 'string' && m; });
    var oa = data.v3.owner_answers || {};
    var $notes = $('#iseo_v3_step4_notes').empty().hide();
    if (oa.given > 0) {
      var usedCount = typeof oa.used_count === 'number' ? oa.used_count : (oa.used || []).length;
      $notes.append($('<p style="margin:0;"></p>').text(sprintf2(t.answersUsed || '', String(usedCount), String(oa.given))));
    }
    if (notFixed.length) {
      $notes.append($('<p style="margin:6px 0 2px;font-weight:600;"></p>').text(t.notFixedTitle || ''));
      var $nf = $('<ul style="margin:0 0 0 18px;"></ul>');
      notFixed.forEach(function (m) { $nf.append($('<li></li>').text(m)); });
      $notes.append($nf);
    }
    if ($notes.children().length) {
      $notes.show();
    }
    if (!data.v3.needs_review) {
      return;
    }
    var problems = (data.v3.issues || []).filter(function (i) { return i.severity === 'error'; }).map(function (i) { return i.message; });
    notFixed.forEach(function (m) { if (problems.indexOf(m) === -1) { problems.push(m); } });
    var list = document.createElement('ul');
    list.style.margin = '8px 0 0 18px';
    problems.slice(0, 6).forEach(function (m) {
      var li = document.createElement('li');
      li.textContent = m;
      list.appendChild(li);
    });
    if (window.iseoModal && window.iseoModal.warning) {
      // Only an explicit click on Regenerate regenerates (and that still goes through the
      // regenerate dialog, which shows the cost). Closing the notice, or another notice
      // replacing it, keeps the article.
      window.iseoModal.warning({
        title: t.reviewTitle,
        message: t.reviewLead,
        content: list,
        primary: { label: t.useAnyway },
        secondary: { label: t.regenerate }
      }).then(function (result) {
        if (result === 'secondary') {
          $('#generateapivalue').trigger('click');
        }
      });
    } else {
      notify('warning', t.reviewLead + ' ' + problems.join(' '), t.reviewTitle);
    }
  };

  /** What step 2 decided, for the article request (phase 8). */
  window.iseoV3StepTwoChoices = function () {
    var answers = [];
    $('#iseo_v3_owner_questions textarea').each(function () {
      var a = ($(this).val() || '').trim();
      if (a) {
        answers.push({ question: $(this).attr('data-question') || '', answer: a });
      }
    });
    return {
      article_type: $('#iseo_v3_article_type').val() || '',
      post_size: $('#iseo_v3_post_size').val() || '',
      owner_answers: answers,
      regulated: $('#iseo_v3_regulated').is(':visible') ? ($('input[name="iseo_v3_regulated_choice"]:checked').val() === 'keep') : null
    };
  };

  /** G5: the Witty tone is not offered for a regulated niche. */
  function hideWittyForRegulated() {
    if (cfg.regulatedNiche !== '1') {
      return;
    }
    // Every tone select: the single and bulk popups both use id "cotnt_type".
    $('select[name="content_type"]').each(function () {
      var $tone = $(this);
      if ($tone.val() === 'witty') {
        $tone.val('professional').trigger('change');
      }
      $tone.find('option[value="witty"]').remove();
    });
  }

  /* ----------------------------------------------------------------------------------
   * W10: leaving the wizard deletes everything stored for this post — the server session
   * (search data, titles, research, plan) and the image files generated for it. The leave
   * modal (views/posting/leave-wizard-modal.php) uses this wording and calls cleanup() on
   * Leave. Closing the tab or reloading also cleans up (a beacon on pagehide). After Submit
   * only the server session goes: the saved post uses its image.
   * ---------------------------------------------------------------------------------- */
  var submitted = false;
  var cleaned = false;
  // The leave modal is shared with the bulk wizard; this wording and cleanup are for one post.
  var onSingleWizard = /(?:^|[?&])action=create_post_single(?:&|$)/.test(window.location.search);
  window.iseoV3SessionUsed = false;
  function clearBody(keepFiles) {
    var fd = new FormData();
    fd.append('action', 'improveseo_content_v3_clear_session');
    fd.append('nonce', cfg.nonce);
    fd.append('session_key', sessionKey());
    fd.append('keep_files', keepFiles ? '1' : '0');
    return fd;
  }
  if (onSingleWizard) window.iseoV3Leave = {
    title: t.leaveTitle,
    message: t.leaveMessage,
    stay: t.leaveStay,
    leave: t.leaveLeave,
    cleanup: function () {
      cleaned = true;
      return new Promise(function (resolve) {
        if (!sessionKey()) { resolve(); return; }
        var timer = setTimeout(resolve, 4000); // never keep the user waiting longer
        fetch(cfg.ajaxUrl, { method: 'POST', body: clearBody(false), credentials: 'same-origin', keepalive: true })
          .then(function () { clearTimeout(timer); resolve(); }, function () { clearTimeout(timer); resolve(); });
      });
    }
  };
  document.addEventListener('submit', function (e) {
    if (e.target && e.target.id === 'main_form' && !e.defaultPrevented) { submitted = true; }
  });
  // L3: a form sent with form.submit() fires no submit event; that path calls this first, so the
  // page-hide cleanup keeps the new post's images and article.
  window.iseoV3MarkSubmitted = function () { submitted = true; };
  window.addEventListener('pagehide', function () {
    if (!onSingleWizard || !window.iseoV3SessionUsed || cleaned || !sessionKey() || !navigator.sendBeacon) { return; }
    cleaned = true;
    navigator.sendBeacon(cfg.ajaxUrl, clearBody(submitted));
  });

  $(function () {
    hideWittyForRegulated();
    $(document).on('change', '#iseo_v3_post_size', function () {
      setSize($(this).val());
    });
    $(document).on('change', '#post_size', function () {
      var key = sizeKeyFromValue($(this).val());
      if (key && $('#iseo_v3_post_size').val() !== key) {
        $('#iseo_v3_post_size').val(key);
      }
    });
    $(document).on('change', '#iseo_v3_target_town', function () {
      var isNew = $(this).val() === '__new';
      $('#iseo_v3_new_town').toggle(isNew);
      if (isNew) {
        $('#iseo_v3_new_town').trigger('focus');
      }
      $('#error_iseo_v3_target_town').text('');
      scheduleTownCheck();
    });
    $(document).on('input', '#iseo_v3_new_town', scheduleTownCheck);
    $(document).on('change blur', '#seed_keyword', function () {
      // A new keyword starts a new title series: the next Generate is not a Regenerate.
      if (generatedFor && generatedFor !== seedKeyword().toLowerCase()) {
        generatedFor = '';
      }
      scheduleTownCheck();
    });
    if (seedKeyword()) {
      scheduleTownCheck();
    }
  });
})(jQuery);
