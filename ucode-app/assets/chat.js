(function () {
  var root = document.getElementById('uc-chat');
  if (!root) return;

  var BASE = window.UC_CHAT_BASE || '';
  var KEY = window.UC_CHAT_KEY || '';
  var CODE = window.UC_CODE || '';
  var DOMAIN = window.UC_DOMAIN || '';
  function api(path) {
    var url = BASE + path, qs = [];
    if (KEY) qs.push('key=' + encodeURIComponent(KEY));
    if (CODE) { qs.push('code=' + encodeURIComponent(CODE)); qs.push('domain=' + encodeURIComponent(DOMAIN)); }
    if (qs.length) url += (url.indexOf('?') > -1 ? '&' : '?') + qs.join('&');
    return url;
  }
  function authFields(fd) {
    if (KEY) fd.append('key', KEY);
    if (CODE) { fd.append('code', CODE); fd.append('domain', DOMAIN); }
  }

  var COMPANY = (root.getAttribute('data-company') || 'Assistant').trim() || 'Assistant';
  var IDLE_MS = (parseInt(root.getAttribute('data-idle'), 10) || 90) * 1000;
  var TEASER = (root.getAttribute('data-teaser') || '').trim();
  var QUICK = (root.getAttribute('data-quick') || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
  function slug(s) { return s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, ''); }
  // Fill company name into header + launcher.
  Array.prototype.forEach.call(root.querySelectorAll('.uc-company'), function (el) { el.textContent = COMPANY; });

  var panel = document.getElementById('uc-panel');
  var launcher = document.getElementById('uc-launcher');
  var closeBtn = document.getElementById('uc-close');
  var expandBtn = document.getElementById('uc-expand');
  var body = document.getElementById('uc-body');
  var form = document.getElementById('uc-form');
  var composer = document.getElementById('uc-composer');
  var input = document.getElementById('uc-input');
  var formErr = document.getElementById('uc-form-err');
  var menuBtn = document.getElementById('uc-menu-btn');
  var menu = document.getElementById('uc-menu');
  var menuStartover = document.getElementById('uc-menu-startover');
  var menuConnect = document.getElementById('uc-menu-connect');

  var welcome = root.getAttribute('data-welcome') || 'Hi! How can we help?';
  var STORE_KEY = 'uc_cid', STAGE_KEY = 'uc_stage', NAME_KEY = 'uc_name', LAST_KEY = 'uc_last';
  var cid = localStorage.getItem(STORE_KEY);
  var custName = localStorage.getItem(NAME_KEY) || '';
  var pollTimer = null, idleTimer = null, replyPreviewTimer = null;
  var SEEN_KEY = 'uc_seen';
  var lastSeenId = parseInt(localStorage.getItem(SEEN_KEY) || '0', 10) || 0;
  var chatAudio = null;

  var SPARK = '<svg class="uc-spark" viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M12 2l1.6 4.9L18.5 8l-4.9 1.6L12 14.5 10.4 9.6 5.5 8l4.9-1.1L12 2zm6.5 9l.9 2.7 2.6.9-2.6.9-.9 2.6-.9-2.6-2.6-.9 2.6-.9.9-2.7z"/></svg>';

  function greetingText(name) {
    var h = new Date().getHours();
    var part = h < 12 ? 'Good morning' : (h < 18 ? 'Good afternoon' : 'Good evening');
    return part + (name ? ' ' + name : '') + '! Hope you\u2019re enjoying ' + COMPANY + '! Just let us know how we can help.';
  }

  function bubble(sender, text) {
    var d = document.createElement('div');
    d.className = 'uc-bubble ' + (sender === 'customer' ? 'customer' : 'agent');
    d.textContent = text;
    d.setAttribute('data-testid', 'chat-msg-' + sender);
    body.appendChild(d);
    body.scrollTop = body.scrollHeight;
  }
  function renderMessages(messages) {
    body.innerHTML = '';
    messages.forEach(function (m) { bubble(m.sender, m.body); });
  }

  // --- Unread tracking / notification while minimized ---
  function maxMsgId(messages) { var m = 0; messages.forEach(function (x) { var id = parseInt(x.id, 10) || 0; if (id > m) m = id; }); return m; }
  function seeAll(messages) {
    var m = maxMsgId(messages);
    if (m > lastSeenId) { lastSeenId = m; try { localStorage.setItem(SEEN_KEY, String(m)); } catch (e) {} }
    clearBadge();
  }
  function setBadge(n) {
    var b = document.getElementById('uc-badge');
    if (!b) { b = document.createElement('span'); b.id = 'uc-badge'; b.className = 'uc-badge'; b.setAttribute('data-testid', 'chat-unread-badge'); launcher.appendChild(b); }
    b.textContent = n > 9 ? '9+' : String(n);
  }
  function clearBadge() { var b = document.getElementById('uc-badge'); if (b) b.remove(); }
  function chatBeep() {
    try {
      if (!chatAudio) chatAudio = new (window.AudioContext || window.webkitAudioContext)();
      if (chatAudio.state === 'suspended') chatAudio.resume();
      var t = chatAudio.currentTime;
      var osc = chatAudio.createOscillator(), g = chatAudio.createGain();
      osc.type = 'sine'; osc.frequency.setValueAtTime(760, t);
      g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.2, t + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.22);
      osc.connect(g).connect(chatAudio.destination); osc.start(t); osc.stop(t + 0.24);
    } catch (e) {}
  }

  function showForm() { showWelcomeForm(); }

  // Initial screen: branded greeting + lead form together as ONE cohesive screen.
  function ensureWelcomeInForm() {
    var w = document.getElementById('uc-welcome');
    if (!w) {
      w = document.createElement('div');
      w.id = 'uc-welcome';
      w.className = 'uc-greeting';
      w.innerHTML = '<span class="uc-greet-spark">' + SPARK + '</span>';
      var p = document.createElement('p'); p.className = 'uc-welcome-text';
      w.appendChild(p);
      form.insertBefore(w, form.firstChild);
    }
    w.setAttribute('data-testid', 'chat-welcome-greeting');
    form.querySelector('.uc-welcome-text').textContent = welcome;
  }
  function showWelcomeForm() {
    ensureWelcomeInForm();
    body.style.display = 'none';
    form.style.display = 'flex';
    composer.style.display = 'none';
  }

  // Greeting + two option pills + footer, rendered inside the body.
  function showOptions() {
    form.style.display = 'none';
    composer.style.display = 'none';
    body.style.display = 'flex';
    body.innerHTML = '';

    var g = document.createElement('div');
    g.className = 'uc-greeting';
    g.setAttribute('data-testid', 'chat-greeting');
    var sp = document.createElement('span'); sp.className = 'uc-greet-spark'; sp.innerHTML = SPARK;
    var p = document.createElement('p'); p.textContent = greetingText(custName);
    g.appendChild(sp); g.appendChild(p);
    body.appendChild(g);

    if (QUICK.length) {
      var ql = document.createElement('div'); ql.className = 'uc-quick-label'; ql.textContent = 'Quick help';
      body.appendChild(ql);
      var qwrap = document.createElement('div'); qwrap.className = 'uc-quick'; qwrap.setAttribute('data-testid', 'chat-quick');
      QUICK.forEach(function (topic) {
        var qb = document.createElement('button');
        qb.type = 'button'; qb.className = 'uc-quick-pill';
        qb.textContent = topic; qb.setAttribute('data-testid', 'chat-quick-' + slug(topic));
        qb.addEventListener('click', function () { quickReply(topic); });
        qwrap.appendChild(qb);
      });
      body.appendChild(qwrap);
    }

    var opts = document.createElement('div');
    opts.className = 'uc-opts';
    opts.setAttribute('data-testid', 'chat-options');
    var chatIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';
    var callIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';

    var b1 = document.createElement('button');
    b1.type = 'button'; b1.className = 'uc-pill'; b1.setAttribute('data-testid', 'chat-option-continue');
    b1.innerHTML = chatIcon + '<span>Continue with the chat</span>';
    b1.addEventListener('click', function () { doContinue(b1); });

    var b2 = document.createElement('button');
    b2.type = 'button'; b2.className = 'uc-pill'; b2.setAttribute('data-testid', 'chat-option-callback');
    b2.innerHTML = callIcon + '<span>Request a call back</span>';
    b2.addEventListener('click', function () { doCallback(b2); });

    opts.appendChild(b1); opts.appendChild(b2);
    body.appendChild(opts);

    var f = document.createElement('div');
    f.className = 'uc-footer';
    f.innerHTML = '<div class="uc-powered">Powered by <b>' + COMPANY + ' Assistant</b></div>'
      + '<div class="uc-disclaimer">By continuing with this chat, you agree that your conversation may be recorded and used to improve support. Automated responses may include errors\u2014please double-check critical information.</div>';
    body.appendChild(f);
  }

  function showComposer() {
    form.style.display = 'none';
    body.style.display = 'flex';
    composer.style.display = 'flex';
    resetIdle();
  }

  function markActivity() { try { localStorage.setItem(LAST_KEY, String(Date.now())); } catch (e) {} }

  function resetChat() {
    stopPolling();
    clearIdle();
    clearBadge();
    hideMenu();
    lastSeenId = 0;
    localStorage.removeItem(STORE_KEY); localStorage.removeItem(STAGE_KEY);
    localStorage.removeItem(NAME_KEY); localStorage.removeItem(LAST_KEY); localStorage.removeItem(SEEN_KEY);
    cid = null; custName = '';
    if (form && form.reset) form.reset();
    if (formErr) formErr.textContent = '';
    showWelcomeForm();
  }

  // The stored conversation no longer exists on the server (expired / reset / different
  // deployment). Wipe local state and put the visitor back at the start — never a blank chat.
  function expireAndRestart() {
    var wasOpen = root.classList.contains('open');
    resetChat();
    if (wasOpen && formErr) formErr.textContent = 'Your previous chat session expired — please start again below.';
  }

  function typingBubble(on) {
    var t = document.getElementById('uc-typing');
    if (on) {
      if (t) return;
      t = document.createElement('div'); t.id = 'uc-typing'; t.className = 'uc-bubble agent uc-typing';
      t.setAttribute('data-testid', 'chat-typing'); t.innerHTML = '<span></span><span></span><span></span>';
      body.appendChild(t); body.scrollTop = body.scrollHeight;
    } else if (t) { t.remove(); }
  }

  /* ---- Idle "Start over" overlay ---- */
  function showIdle() {
    if (document.getElementById('uc-idle')) return;
    var ov = document.createElement('div');
    ov.id = 'uc-idle'; ov.className = 'uc-idle'; ov.setAttribute('data-testid', 'chat-idle');
    ov.innerHTML = '<div class="uc-idle-card"><p>Still there? You can start over anytime.</p>'
      + '<button type="button" class="uc-idle-btn" data-testid="chat-idle-startover">Start over</button></div>';
    panel.appendChild(ov);
    ov.querySelector('.uc-idle-btn').addEventListener('click', resetChat);
  }
  function clearIdle() { var o = document.getElementById('uc-idle'); if (o) o.remove(); if (idleTimer) { clearTimeout(idleTimer); idleTimer = null; } }
  function resetIdle() {
    clearIdle();
    markActivity();
    idleTimer = setTimeout(showIdle, IDLE_MS);
  }

  function open() {
    root.classList.add('open');
    hideTeaser();
    hideReplyPreview();
    clearBadge();
    if (cid) {
      var stage = localStorage.getItem(STAGE_KEY);
      if (stage === 'chat') {
        showComposer();
        poll();
        startPolling();
        // If they've been away a while, surface Start over immediately.
        var last = parseInt(localStorage.getItem(LAST_KEY) || '0', 10);
        if (last && (Date.now() - last) > IDLE_MS) showIdle();
      } else {
        poll();
        showOptions();
      }
    } else {
      showWelcomeForm();
    }
  }
  // Keep polling in the background after minimizing so we can detect agent replies.
  function close() { root.classList.remove('open'); clearIdle(); hideMenu(); }

  function startPolling() { stopPolling(); pollTimer = setInterval(poll, 4000); }
  function stopPolling() { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }
  function poll() {
    if (!cid) return;
    fetch(api('chat-api.php?action=poll&cid=' + encodeURIComponent(cid)))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) { if (res.gone) expireAndRestart(); return; }
        var msgs = res.messages || [];
        var isOpen = root.classList.contains('open');

        if (isOpen && composer.style.display !== 'none') {
          renderMessages(msgs);
          seeAll(msgs);
          return;
        }
        // Minimized (or not on the chat screen): detect new agent messages.
        if (!isOpen && localStorage.getItem(STAGE_KEY) === 'chat') {
          var newAgent = 0, maxId = 0, latestBody = '';
          msgs.forEach(function (m) {
            var id = parseInt(m.id, 10) || 0; if (id > maxId) maxId = id;
            if (m.sender !== 'customer' && id > lastSeenId) { newAgent++; latestBody = m.body; }
          });
          if (newAgent > 0 && !document.getElementById('uc-reply-preview')) {
            setBadge(newAgent);
            chatBeep();
            try { var ot = document.title; document.title = '(' + newAgent + ') New message'; setTimeout(function () { document.title = ot; }, 6000); } catch (e) {}
            // Show a short preview bubble by the launcher, then auto-open the chat.
            showReplyPreview(latestBody);
          }
        }
      })
      .catch(function () {});
  }

  function hideMenu() { if (menu) menu.style.display = 'none'; }

  launcher.addEventListener('click', open);
  closeBtn.addEventListener('click', close);
  var composerClose = document.getElementById('uc-composer-close');
  if (composerClose) composerClose.addEventListener('click', close);
  if (expandBtn) expandBtn.addEventListener('click', function () { root.classList.toggle('expanded'); });
  if (menuBtn) menuBtn.addEventListener('click', function (e) { e.stopPropagation(); menu.style.display = (menu.style.display === 'none' || !menu.style.display) ? 'block' : 'none'; });
  if (menuStartover) menuStartover.addEventListener('click', function () { hideMenu(); resetChat(); });
  if (menuConnect) menuConnect.addEventListener('click', function () { hideMenu(); if (window.ucConnectToServer) window.ucConnectToServer(); });
  document.addEventListener('click', function (e) { if (menu && menu.style.display === 'block' && !menu.contains(e.target) && e.target !== menuBtn) hideMenu(); });

  var promptBubble = document.getElementById('uc-bubble');
  var bubbleClose = document.getElementById('uc-bubble-close');
  if (bubbleClose) bubbleClose.addEventListener('click', function (e) { e.stopPropagation(); if (promptBubble) promptBubble.style.display = 'none'; });

  // Step 1: lead form.
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    formErr.textContent = '';
    custName = document.getElementById('uc-name').value.trim();
    var fd = new FormData();
    fd.append('action', 'start');
    fd.append('name', custName);
    fd.append('email', document.getElementById('uc-email').value.trim());
    fd.append('phone', document.getElementById('uc-phone').value.trim());
    fd.append('issue', document.getElementById('uc-issue').value.trim());
    fd.append('page', window.location.pathname);
    authFields(fd);
    fetch(api('chat-api.php'), { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) { formErr.textContent = res.error || 'Please check your details.'; return; }
        cid = String(res.cid);
        localStorage.setItem(STORE_KEY, cid);
        localStorage.setItem(STAGE_KEY, 'options');
        localStorage.setItem(NAME_KEY, custName);
        markActivity();
        showOptions();
      })
      .catch(function () { formErr.textContent = 'Something went wrong. Please try again.'; });
  });

  function doCallback(btn) {
    if (!cid) return;
    var fd = new FormData(); fd.append('action', 'callback'); fd.append('cid', cid); authFields(fd);
    if (btn) btn.disabled = true;
    fetch(api('chat-api.php'), { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (btn) btn.disabled = false;
        if (!res.ok) { if (res.gone) expireAndRestart(); return; }
        localStorage.setItem(STAGE_KEY, 'chat');
        showComposer();
        renderMessages(res.messages);
        seeAll(res.messages);
        startPolling();
      })
      .catch(function () { if (btn) btn.disabled = false; });
  }

  // Quick-reply topic pill: jump straight into the live chat with the chosen topic.
  function quickReply(topic) {
    if (!cid) return;
    localStorage.setItem(STAGE_KEY, 'chat');
    showComposer();
    body.innerHTML = '';
    bubble('customer', topic);
    var fd = new FormData(); fd.append('action', 'message'); fd.append('cid', cid); fd.append('body', topic); authFields(fd);
    fetch(api('chat-api.php'), { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) { if (res.ok) { renderMessages(res.messages); seeAll(res.messages); startPolling(); } else if (res.gone) { expireAndRestart(); } else { startPolling(); } })
      .catch(function () { startPolling(); });
  }

  /* ---- Proactive teaser bubble above the launcher ---- */
  function showTeaser() {
    if (!TEASER || root.classList.contains('open') || document.getElementById('uc-teaser')) return;
    try { if (sessionStorage.getItem('uc_teaser_dismissed') === '1') return; } catch (e) {}
    var t = document.createElement('div'); t.id = 'uc-teaser'; t.className = 'uc-teaser'; t.setAttribute('data-testid', 'chat-teaser');
    var cb = document.createElement('button'); cb.type = 'button'; cb.className = 'uc-teaser-close'; cb.innerHTML = '&times;'; cb.setAttribute('aria-label', 'Dismiss'); cb.setAttribute('data-testid', 'chat-teaser-close');
    var sp = document.createElement('span'); sp.textContent = TEASER; sp.style.cursor = 'pointer';
    t.appendChild(cb); t.appendChild(sp);
    root.insertBefore(t, launcher);
    sp.addEventListener('click', open);
    cb.addEventListener('click', function (e) { e.stopPropagation(); t.remove(); try { sessionStorage.setItem('uc_teaser_dismissed', '1'); } catch (err) {} });
  }
  function hideTeaser() { var t = document.getElementById('uc-teaser'); if (t) t.remove(); }

  /* ---- Agent reply preview bubble (shown by the launcher before auto-opening) ---- */
  function showReplyPreview(text) {
    if (root.classList.contains('open')) return;
    if (document.getElementById('uc-reply-preview')) return;
    hideTeaser();
    var p = document.createElement('div');
    p.id = 'uc-reply-preview'; p.className = 'uc-reply-preview'; p.setAttribute('data-testid', 'chat-reply-preview');
    p.innerHTML = '<span class="uc-rp-spark">' + SPARK + '</span>'
      + '<div class="uc-rp-main"><div class="uc-rp-name">' + COMPANY + ' Assistant</div>'
      + '<div class="uc-rp-text"></div></div>';
    p.querySelector('.uc-rp-text').textContent = text || 'You have a new reply';
    root.insertBefore(p, launcher);
    p.addEventListener('click', function () { hideReplyPreview(); open(); });
    replyPreviewTimer = setTimeout(function () { replyPreviewTimer = null; open(); }, 4200);
  }
  function hideReplyPreview() {
    var p = document.getElementById('uc-reply-preview'); if (p) p.remove();
    if (replyPreviewTimer) { clearTimeout(replyPreviewTimer); replyPreviewTimer = null; }
  }


  function doContinue(btn) {
    if (!cid) return;
    localStorage.setItem(STAGE_KEY, 'chat');
    if (btn) btn.disabled = true;
    showComposer();
    poll();            // keep the existing thread visible while we acknowledge
    typingBubble(true);
    var fd = new FormData(); fd.append('action', 'continue'); fd.append('cid', cid); authFields(fd);
    fetch(api('chat-api.php'), { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (btn) btn.disabled = false; typingBubble(false);
        if (res.ok) { renderMessages(res.messages); seeAll(res.messages); startPolling(); }
        else if (res.gone) { expireAndRestart(); }
        else { startPolling(); }
      })
      .catch(function () { if (btn) btn.disabled = false; typingBubble(false); poll(); startPolling(); });
  }

  // Step 3: follow-up messages.
  composer.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = input.value.trim();
    if (!text || !cid) return;
    bubble('customer', text);
    input.value = '';
    resetIdle();
    var fd = new FormData(); fd.append('action', 'message'); fd.append('cid', cid); fd.append('body', text); authFields(fd);
    fetch(api('chat-api.php'), { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) { if (res.ok) { renderMessages(res.messages); seeAll(res.messages); } else if (res.gone) { expireAndRestart(); } })
      .catch(function () {});
  });
  if (input) input.addEventListener('input', markActivity);

  // Show the proactive teaser shortly after load (only when the widget is closed).
  setTimeout(showTeaser, 1600);

  // If a chat is already in progress (minimized), poll immediately so a stale/expired
  // conversation is detected right away (restart the flow instead of a blank chat),
  // then keep polling in the background for agent replies.
  if (cid && localStorage.getItem(STAGE_KEY) === 'chat') { poll(); startPolling(); }
})();
