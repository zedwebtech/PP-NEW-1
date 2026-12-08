<?php
// Embeddable loader. Any external site adds ONE line:
//   <script src="https://ADMIN_DOMAIN/embed.php?key=YOUR_API_KEY" defer></script>
// It pulls live config from the admin, binds [data-uc-bind] elements, and mounts the chat widget.
header('Content-Type: application/javascript; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/includes/widget-markup.php';
$markup = json_encode(uc_widget_markup('Hi, How can I help?'));
?>
(function () {
  var cs = document.currentScript || (function () { var s = document.getElementsByTagName('script'); return s[s.length - 1]; })();
  var src = cs.src;
  var key = (function () { try { return new URL(src).searchParams.get('key'); } catch (e) { return null; } })();
  var base = src.substring(0, src.indexOf('/embed.php'));
  if (!key || !base) { return; }

  fetch(base + '/connect.php?action=config&key=' + encodeURIComponent(key))
    .then(function (r) { return r.json(); })
    .then(function (cfg) {
      if (!cfg || !cfg.ok) { console.warn('[UCode] connection failed'); return; }
      var S = cfg.settings || {};

      // 1) Live content binding — no code changes needed on the site, just data attributes.
      document.querySelectorAll('[data-uc-bind]').forEach(function (el) {
        var k = el.getAttribute('data-uc-bind');
        if (S[k] != null) el.textContent = S[k];
      });

      // 2) Mount the chat widget, wired back to the admin over the API.
      window.UC_CHAT_BASE = base + '/';
      window.UC_CHAT_KEY = key;

      var css = document.createElement('link');
      css.rel = 'stylesheet'; css.href = base + '/assets/chat.css';
      document.head.appendChild(css);

      var wrap = document.createElement('div');
      wrap.id = 'uc-chat';
      wrap.setAttribute('data-prompt', S.chat_prompt || 'Hi, How can I help?');
      wrap.setAttribute('data-welcome', S.welcome_message || '');
      wrap.setAttribute('data-company', S.company_name || 'Assistant');
      wrap.setAttribute('data-teaser', '');
      wrap.setAttribute('data-quick', S.quick_replies || '');
      wrap.innerHTML = <?= $markup ?>;
      document.body.appendChild(wrap);

      var lt = wrap.querySelector('#uc-launcher-text');
      if (lt) lt.textContent = S.chat_prompt || 'Hi, How can I help?';

      var js = document.createElement('script');
      js.src = base + '/assets/chat.js';
      document.body.appendChild(js);
    })
    .catch(function () { console.warn('[UCode] connection error'); });
})();
