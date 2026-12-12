/**
 * Errors while a post is being generated: one place that works out what went wrong and shows the
 * popup for it, with the button that gets the user moving again.
 *
 * A request from the wizard goes browser → this WordPress site → the ImproveSEO server, and can
 * fail at each hop. Every failure becomes {code, message, refund, retryAfter}:
 *   - the server's own codes (modules/content-v3.php, improveseo_content_v3_error_code()):
 *     v3_disabled, v3_regulated_disabled, invalid_request, insufficient_credits, rate_limited,
 *     step_failed, timeout, service_unavailable, not_configured, session_expired,
 *     already_generating, server_error;
 *   - between this site and the server: unreachable, blocked, not_available, not_connected, empty;
 *   - between the browser and this site: offline, wp_session (logged out, or a page open longer
 *     than its security token lasts), forbidden, wp_gateway / wp_timeout / wp_unreachable (the web
 *     host cut the request off), wp_blocked (a firewall), wp_error (WordPress itself failed);
 *   - lost / waiting: what is known about an article whose answer never arrived (below).
 *
 * THE ARTICLE. It takes minutes to write, and many hosts cut a request off long before that. The
 * server goes on, finishes, and charges, so "it failed, try again" would be wrong: waitForArticle()
 * asks the server what became of that click (improveseo_v3_article_status) until the article is
 * there or the run really failed.
 *
 *   iseoErrors.post(data, {timeout})        → Promise<{ok, data, err}>  one wizard request
 *   iseoErrors.read(response, xhr, status)  → {ok, data, err}           read any jQuery answer
 *   iseoErrors.show(err, ctx)               → Promise<'retry'|'v2'|'replan'|'close'>  the popup
 *   iseoErrors.article(err, ctx)            the Generate button's failures (custom-plugin-script.js)
 *   iseoErrors.useStandardWriter()          this wizard is on v2 from now on (the user chose it)
 */
(function ($) {
  'use strict';

  if (window.iseoErrors) {
    return;
  }
  var cfg = window.iseoErrorsConfig || {};
  var t = cfg.i18n || {};
  var ajaxUrl = cfg.ajaxUrl || window.ajaxurl;

  // A request cut off because the user is leaving the page is not an error to show.
  var leaving = false;
  window.addEventListener('beforeunload', function () {
    leaving = true;
    setTimeout(function () { leaving = false; }, 4000); // they may have chosen to stay
  });

  /* ---------------------------------------------------------------- reading an answer */

  function error(code, message, extra) {
    return $.extend({ code: code, message: message || '', refund: '', retryAfter: 0 }, extra || {});
  }

  /** The JSON in a body that has something in front of it (a PHP warning a plugin printed), or null. */
  function salvage(text) {
    text = String(text || '');
    var at = text.lastIndexOf('{"success":');
    if (at === -1) {
      return null;
    }
    try {
      return JSON.parse(text.slice(at, text.lastIndexOf('}') + 1));
    } catch (e) {
      return null;
    }
  }

  /** An error the generator wrote as text: v2 answers this way, and so does an older page. */
  function fromText(text) {
    text = $.trim(String(text || ''));
    if (text.indexOf('ISEO_NOT_CONNECTED') === 0) {
      return error('not_connected', text.replace(/^ISEO_NOT_CONNECTED(::)?/, ''));
    }
    if (/status: 402|insufficient|not enough credits|\btrial\b/i.test(text)) {
      return error('insufficient_credits', text.replace(/^(Error:\s*)?(Content generation server returned error status: 402\s*—?\s*)?/i, ''));
    }
    return error(text ? 'failed' : 'empty', text.replace(/^Error:\s*/i, ''));
  }

  function fromFailure(data, status) {
    if (data && typeof data === 'object') {
      var message = data.message || data.content || data.error || '';
      if (data.code) {
        return error(data.code, message, { refund: data.refund || '', retryAfter: parseInt(data.retry_after, 10) || 0 });
      }
      if (status === 403) {
        return error('forbidden', message);
      }
      return status === 400 ? error('invalid_request', message) : fromText(message);
    }
    return status === 403 ? error('forbidden', data) : fromText(data);
  }

  /**
   * @param {*} response   The parsed body, when jQuery parsed one.
   * @param {object} xhr   The jqXHR.
   * @param {string} how   jQuery's textStatus ("timeout", "abort", "parsererror", ...).
   */
  function read(response, xhr, how) {
    var status = xhr && xhr.status ? xhr.status : 0;
    var body = xhr && typeof xhr.responseText === 'string' ? $.trim(xhr.responseText) : '';
    var res = response && typeof response === 'object' ? response : (xhr && xhr.responseJSON && typeof xhr.responseJSON === 'object' ? xhr.responseJSON : salvage(body));
    if (res && res.success === true) {
      return { ok: true, data: res.data || {}, err: null };
    }
    if (res && res.success === false) {
      return { ok: false, data: null, err: fromFailure(res.data, status) };
    }
    return { ok: false, data: null, err: fromTransport(status, body, how) };
  }

  function fromTransport(status, body, how) {
    if (how === 'abort' || (status === 0 && leaving)) {
      return error('aborted');
    }
    if (status === 0) {
      if (window.navigator && window.navigator.onLine === false) {
        return error('offline');
      }
      return error(how === 'timeout' ? 'wp_timeout' : 'wp_unreachable');
    }
    // WordPress answers "0" to a logged-out request and "-1" to an expired security token; some
    // sites send the login page instead.
    if (body === '0' || body === '-1' || /wp-login\.php|id="loginform"/.test(body)) {
      return error('wp_session');
    }
    if (status === 401 || status === 403 || status === 406) {
      return error('wp_blocked');
    }
    if (status === 429) {
      return error('rate_limited', t.tooMany);
    }
    if (status === 408 || status === 502 || status === 503 || status === 504 || (status >= 520 && status <= 530)) {
      return error('wp_gateway');
    }
    return error('wp_error');
  }

  /* ---------------------------------------------------------------- one request */

  function nonce() {
    return (window.improveseo_vars && window.improveseo_vars.nonce) || (window.iseoContentV3 && window.iseoContentV3.nonce) || cfg.nonce || '';
  }

  /** New security tokens for a page open longer than the old ones last. Resolves false when logged out. */
  function refreshNonce() {
    return new Promise(function (resolve) {
      $.ajax({ url: ajaxUrl, type: 'POST', dataType: 'json', timeout: 30000, data: { action: 'improveseo_v3_nonce' } })
        .done(function (res) {
          if (!res || !res.success || !res.data || !res.data.nonce) {
            resolve(false);
            return;
          }
          if (window.improveseo_vars) {
            window.improveseo_vars.nonce = res.data.nonce;
            window.improveseo_vars.gpt_nonce = res.data.gpt_nonce;
          }
          if (window.iseoContentV3) {
            window.iseoContentV3.nonce = res.data.nonce;
          }
          cfg.nonce = res.data.nonce;
          resolve(true);
        })
        .fail(function () { resolve(false); });
    });
  }

  function send(data, opts) {
    var body = {};
    Object.keys(data).forEach(function (k) {
      if (data[k] !== undefined && data[k] !== null) {
        body[k] = data[k];
      }
    });
    body.nonce = nonce();
    return new Promise(function (resolve) {
      $.ajax({ url: ajaxUrl, type: 'POST', dataType: 'json', timeout: (opts && opts.timeout) || 0, data: body })
        .done(function (res, how, xhr) { resolve(read(res, xhr, how)); })
        .fail(function (xhr, how) { resolve(read(null, xhr, how)); });
    });
  }

  function post(data, opts) {
    return send(data, opts).then(function (r) {
      if (r.ok || r.err.code !== 'wp_session') {
        return r;
      }
      // Usually only the page's token has run out: take a new one and repeat, once.
      return refreshNonce().then(function (fresh) {
        return fresh ? send(data, opts) : r;
      });
    });
  }

  /* ---------------------------------------------------------------- the popup */

  // title: the popup's heading (absent → the step's own, e.g. "Planning failed").
  // text:  the popup's sentence (absent → the message that came with the error).
  // first / second: the buttons: retry, v2, replan, credits, login, close.
  // v2: the standard writer may be offered as the second button.
  var SPECS = {
    offline: { title: 'offlineTitle', text: 'offline' },
    wp_session: { title: 'loginTitle', text: 'login', second: 'login' },
    forbidden: { title: 'forbiddenTitle', text: 'forbidden', first: 'close' },
    wp_gateway: { title: 'hostTitle', text: 'hostCut' },
    wp_timeout: { title: 'hostTitle', text: 'hostCut' },
    wp_unreachable: { title: 'hostTitle', text: 'hostCut' },
    wp_blocked: { title: 'hostBlockedTitle', text: 'hostBlocked' },
    wp_error: { title: 'wpErrorTitle', text: 'wpError' },
    insufficient_credits: { title: 'creditsTitle', first: 'credits', second: 'retry', after: 'creditsAfter' },
    v3_disabled: { title: 'v3OffTitle', text: 'v3Off', first: 'v2', second: 'retry', needsV2: true },
    not_available: { title: 'v3OffTitle', text: 'v3Off', first: 'v2', second: 'retry', needsV2: true },
    v3_regulated_disabled: { title: 'v3RegulatedTitle', text: 'v3Regulated', first: 'v2', needsV2: true },
    not_configured: { title: 'notAvailableTitle', v2: true },
    unreachable: { title: 'unreachableTitle', text: 'unreachable', v2: true },
    blocked: { title: 'blockedTitle', text: 'blocked', v2: true },
    service_unavailable: { title: 'busyTitle', v2: true },
    timeout: { title: 'slowTitle', v2: true },
    rate_limited: { title: 'tooManyTitle' },
    invalid_request: { title: 'checkTitle', first: 'close' },
    session_expired: { title: 'expiredTitle', text: 'expired', first: 'replan' },
    already_generating: { title: 'runningTitle' },
    lost: { title: 'lostTitle', text: 'lost', v2: true },
    waiting: { title: 'waitingTitle', text: 'waiting', label: 'checkAgain' },
    step_failed: { v2: true },
    server_error: { v2: true },
    empty: { v2: true },
    failed: {}
  };

  function onV3() {
    return !!(window.iseoContentV3 && window.iseoContentV3.active === '1');
  }

  function refundLine(err, message) {
    if (/refund|not charged/i.test(message)) {
      return '';
    }
    return ({ done: t.refunded, pending: t.refundPending, none: t.notCharged })[err.refund] || '';
  }

  /**
   * @param {object} err {code, message, refund, retryAfter}
   * @param {object} ctx title: the step's heading; v2: the standard writer may be offered;
   *                     hint: one more sentence; closeLabel: a second button that only closes;
   *                     noRetry: closing is the only way on; noReplan: the step cannot plan again.
   */
  function show(err, ctx) {
    ctx = ctx || {};
    if (err.code === 'aborted') {
      return Promise.resolve('close');
    }
    if (err.code === 'not_connected' && typeof window.iseoShowConnectionGuard === 'function') {
      window.iseoShowConnectionGuard();
      return Promise.resolve('close');
    }
    var spec = SPECS[err.code] || SPECS.failed;
    var canV2 = !!ctx.v2 && onV3();
    var first = spec.first || 'retry';
    var second = spec.second || '';
    if (spec.needsV2 && !canV2) {
      first = 'retry';
      second = '';
    }
    if (first === 'replan' && (ctx.noReplan || typeof window.iseoV3Replan !== 'function')) {
      spec = SPECS.failed;
      first = 'close';
    }
    if (ctx.noRetry) {
      first = 'close';
      second = '';
    }
    if (!second && spec.v2 && canV2 && first === 'retry') {
      second = 'v2';
    }
    if (!second && first !== 'close' && ctx.closeLabel) {
      second = 'close';
    }

    // Only where the standard writer can be offered does the sentence say so.
    var message = (spec.text && !(spec.needsV2 && !canV2) && t[spec.text]) || err.message || t.generic || '';
    var title = (spec.title && t[spec.title]) || ctx.title || t.failedTitle || '';
    if (err.code === 'insufficient_credits' && typeof window.improveseoIsTrialEnded === 'function' && window.improveseoIsTrialEnded(err.message)) {
      title = t.trialTitle;
      message = t.trial;
    }
    var parts = [message];
    if (err.code === 'rate_limited' && err.retryAfter > 0) {
      parts.push(String(t.waitSeconds || '').replace('%s', String(err.retryAfter)));
    }
    parts.push(refundLine(err, message));
    if (spec.after) { parts.push(t[spec.after]); }
    if (ctx.hint) { parts.push(ctx.hint); }
    message = parts.filter(Boolean).map(function (part) {
      return /[.!?…]$/.test($.trim(part)) ? $.trim(part) : $.trim(part) + '.';
    }).join(' ');

    var label = {
      retry: (spec.label && t[spec.label]) || t.tryAgain,
      v2: t.standardWriter,
      replan: t.planAgain,
      credits: t.buyCredits,
      login: t.logIn,
      close: (first !== 'close' && ctx.closeLabel) || t.ok
    };
    if (!window.iseoModal) {
      window.alert(title + '\n\n' + message);
      return Promise.resolve('close');
    }
    var opts = { title: title, message: message, primary: { label: label[first] } };
    if (second) {
      opts.secondary = { label: label[second] };
    }
    var kind = (err.code === 'insufficient_credits' || err.code === 'waiting' || spec.needsV2 || err.code === 'session_expired') ? 'warning' : 'error';
    return window.iseoModal[kind](opts).then(function (result) {
      var action = result === 'primary' ? first : (result === 'secondary' ? second : 'close');
      if (action === 'credits' || action === 'login') {
        // Opens beside this page; the popup stays, so coming back to "Try again" is one click.
        window.open(action === 'credits' ? cfg.buyUrl : cfg.loginUrl, '_blank', 'noopener');
        return show(err, ctx);
      }
      return action;
    });
  }

  function useStandardWriter() {
    if (window.iseoContentV3) {
      window.iseoContentV3.active = '0';
      $(document).trigger('iseo:standard-writer'); // content-v3-wizard.js changes the form
    }
  }

  /* ---------------------------------------------------------------- the article */

  // After these the article may still be on its way: the request was cut off, not refused.
  var MAY_BE_RUNNING = { unreachable: 1, wp_gateway: 1, wp_timeout: 1, wp_unreachable: 1, wp_error: 1, already_generating: 1 };
  var POLL_EVERY = 10000;
  var QUIET_LIMIT = 90000; // no word from the server for this long (a sleeping one wakes within a minute)
  var NOT_SEEN_LIMIT = 60000; // the server has not heard of the click after this long
  var WAIT_LIMIT = 11 * 60000; // the server gives up on an article after about 9 minutes

  /**
   * The Generate request failed. ctx:
   *   v3         the request was a Content v3 one
   *   requestId  its click id
   *   loading(on) show or hide the writing screen (and the "one at a time" flag with it)
   *   retry()    send it again
   *   deliver(response) show an article that arrived after all
   */
  function article(err, ctx) {
    if (err.code === 'wp_session' && !ctx.refreshed) {
      refreshNonce().then(function (fresh) {
        if (fresh) {
          ctx.retry({ refreshed: true });
        } else {
          askAboutArticle(err, ctx, false);
        }
      });
      return;
    }
    if (ctx.v3 && MAY_BE_RUNNING[err.code]) {
      waitForArticle(err, ctx);
      return;
    }
    // Offline: the article may be being written, but there is nobody to ask. Trying again with the
    // same click id finds it.
    askAboutArticle(err, ctx, err.code !== 'offline');
  }

  /** `sure`: nothing is being written any more, so a new attempt, or the standard writer, is safe. */
  function askAboutArticle(err, ctx, sure) {
    ctx.loading(false);
    if (sure && ctx.v3) {
      // That click is over: the next one is a new request. (Kept otherwise, so a second try gets
      // the article the first one made instead of paying for it again.)
      window.iseoV3RequestId = null;
    }
    // The standard writer has no click ids: its second try is a second article.
    var hint = !ctx.v3 && MAY_BE_RUNNING[err.code] ? t.paidAgain : '';
    show(err, { title: t.articleTitle, v2: sure && ctx.v3, hint: hint }).then(function (action) {
      if (action === 'retry') {
        if (err.code === 'waiting') {
          ctx.loading(true);
          waitForArticle(err, ctx);
        } else {
          ctx.retry();
        }
      } else if (action === 'v2') {
        useStandardWriter();
        ctx.retry();
      } else if (action === 'replan') {
        window.iseoV3Replan().then(function (ok) {
          if (ok) { ctx.retry(); }
        });
      }
    });
  }

  function waitForArticle(err, ctx) {
    var startedAt = Date.now();
    var lastWord = startedAt;
    var seen = false;
    var note = window.iseoToast ? window.iseoToast.info(t.stillWritingTitle, t.stillWriting, { duration: 15000 }) : null;

    function over(e, sure) {
      if (note) { note.close(); }
      askAboutArticle(e, ctx, sure);
    }

    function ask() {
      post({
        action: 'improveseo_v3_article_status',
        session_key: $('#iseo_target_key').val() || '',
        request_id: ctx.requestId,
        title: $('#maintitlearea').val() || $('#aigeneratedtitle').val() || $('#seed_keyword').val() || ''
      }, { timeout: 60000 }).then(function (r) {
        var now = Date.now();
        if (r.ok) {
          var d = r.data;
          lastWord = now;
          if (d.state === 'succeeded' && d.article) {
            if (note) { note.close(); }
            ctx.deliver({ success: true, data: d.article });
            return;
          }
          if (d.state === 'failed') {
            over(error(d.code || 'failed', d.message, { refund: d.refund || '' }), true);
            return;
          }
          if (d.state === 'running') {
            seen = true;
          } else if (err.code === 'already_generating') {
            over(err, true); // it was another click of this post, and that one is over
            return;
          } else if (seen || now - startedAt > NOT_SEEN_LIMIT) {
            over(err.code === 'wp_error' ? error('wp_error', '', { refund: 'none' }) : error('lost'), true);
            return;
          }
        } else if (r.err.code === 'not_available') {
          // A server without this question: say what happened to the request itself.
          over(err, false);
          return;
        } else if (/^(not_connected|forbidden|wp_session|invalid_request|aborted)$/.test(r.err.code)) {
          over(r.err, false);
          return;
        } else if (now - lastWord > QUIET_LIMIT) {
          over(r.err, false);
          return;
        }
        if (now - startedAt > WAIT_LIMIT) {
          over(error('waiting'), false);
          return;
        }
        setTimeout(ask, POLL_EVERY);
      });
    }
    setTimeout(ask, 3000);
  }

  window.iseoErrors = {
    read: read,
    fromText: fromText,
    post: post,
    show: show,
    article: article,
    useStandardWriter: useStandardWriter
  };
})(jQuery);
