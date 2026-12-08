function togglePassword() {
  var input = document.getElementById('password');
  var icon = document.getElementById('eye-icon');
  if (!input) return;
  if (input.type === 'password') {
    input.type = 'text';
    icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>';
  } else {
    input.type = 'password';
    icon.innerHTML = '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>';
  }
}

// Toggle masked visibility, flipping the "Show" / "Hide" text link (PayPal style).
function toggleSecretText(inputId, btn) {
  var input = document.getElementById(inputId);
  if (!input) return;
  var revealed = input.classList.toggle('reveal');
  if (btn) btn.textContent = revealed ? 'Hide' : 'Show';
}

// --- Smart identifier detection (email vs mobile) on the login page ---
function classifyIdentifier(v) {
  var s = v.trim();
  if (s === '') return 'empty';
  if (/[a-zA-Z@]/.test(s)) return 'email';                 // has a letter or @  -> email (e.g. 123@markhopes.com)
  if (/[0-9]/.test(s) && /^[+0-9()\-\s]+$/.test(s)) return 'phone';
  return 'email';
}

function isValidEmail(v) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim());
}

function initSmartInput() {
  var input = document.getElementById('identifier');
  var adorn = document.getElementById('id-adorn');
  var check = document.getElementById('id-check');
  var status = document.getElementById('id-status');
  if (!input || !adorn) return;

  var EMAIL_ICON = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#8a9099" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>';
  var CHECK_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

  function evalState() {
    var v = input.value;
    var kind = classifyIdentifier(v);
    var valid = false;
    if (kind === 'phone') valid = v.replace(/\D/g, '').length === 10;
    else if (kind === 'email') valid = isValidEmail(v);
    return { v: v, kind: kind, valid: valid };
  }

  function paintAdorn(kind) {
    if (kind === 'phone') {
      adorn.innerHTML = '<img class="flag-img" src="https://flagcdn.com/20x15/us.png" srcset="https://flagcdn.com/40x30/us.png 2x" width="20" height="15" alt="US"><span class="dial">+1</span><span class="divider-v"></span>';
      adorn.classList.add('show');
      requestAnimationFrame(function () {
        input.style.paddingLeft = (adorn.getBoundingClientRect().width + 24) + 'px';
      });
      return;
    }
    // Email / empty: no icon inside the box — matches the reference exactly.
    adorn.classList.remove('show');
    adorn.innerHTML = '';
    input.style.paddingLeft = '16px';
  }

  function clearError() {
    status.className = 'input-status above';
    status.textContent = '';
  }

  // While typing: update flag/icon + green check when valid, but NEVER show an error yet.
  function onInput() {
    var s = evalState();
    paintAdorn(s.kind);
    clearError();
    if (s.kind !== 'empty' && s.valid) {
      check.innerHTML = CHECK_ICON;
      check.classList.add('show');
    } else {
      check.classList.remove('show');
    }
  }

  // Show the error only once the user leaves the field.
  function onBlur() {
    var s = evalState();
    if (s.kind !== 'empty' && !s.valid) {
      status.className = 'input-status above show';
      status.textContent = s.kind === 'phone' ? 'Enter a valid mobile number' : 'Enter a valid email address';
    } else {
      clearError();
    }
  }

  input.addEventListener('input', onInput);
  input.addEventListener('blur', onBlur);
  input.addEventListener('focus', onInput);
  onInput();
}

document.addEventListener('DOMContentLoaded', initSmartInput);
