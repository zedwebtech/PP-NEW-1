(function () {
  var C = window.COUNTRIES || [];
  var btn = document.getElementById('country-btn');
  var menu = document.getElementById('country-menu');
  var flagEl = document.getElementById('country-flag');
  var dialEl = document.getElementById('country-dial');
  var hidden = document.getElementById('country-code');
  var input = document.getElementById('phone');
  var group = document.getElementById('phone-group');
  var status = document.getElementById('phone-status');
  var form = document.getElementById('security-form');
  if (!btn || !input) return;

  var initCC = (window.UC_INIT_COUNTRY || 'US');
  var current = C.filter(function (c) { return c.code === initCC; })[0]
             || C.filter(function (c) { return c.code === 'US'; })[0]
             || C[0];

  function flagImg(code) {
    var c = code.toLowerCase();
    return '<img class="flag-img" src="https://flagcdn.com/20x15/' + c + '.png" srcset="https://flagcdn.com/40x30/' + c + '.png 2x" width="20" height="15" alt="' + code + '">';
  }

  function setCountry(c) {
    current = c;
    flagEl.innerHTML = flagImg(c.code);
    dialEl.textContent = c.dial;
    hidden.value = c.code;
    clearError();
  }

  C.forEach(function (c) {
    var li = document.createElement('li');
    li.setAttribute('data-testid', 'country-option-' + c.code);
    li.innerHTML = '<span class="cm-flag">' + flagImg(c.code) + '</span><span class="cm-name">' + c.name + '</span><span class="dial">' + c.dial + '</span>';
    li.addEventListener('click', function () { setCountry(c); closeMenu(); input.focus(); });
    menu.appendChild(li);
  });

  function closeMenu() { menu.classList.remove('open'); }
  btn.addEventListener('click', function (e) { e.stopPropagation(); menu.classList.toggle('open'); });
  document.addEventListener('click', function (e) {
    if (!menu.contains(e.target) && !btn.contains(e.target)) closeMenu();
  });

  function isValid() {
    var digits = (input.value || '').replace(/\D/g, '');
    return digits.length >= current.min && digits.length <= current.max;
  }

  function clearError() {
    status.className = 'input-status';
    status.textContent = '';
    group.classList.remove('invalid');
  }

  // Show error only when the user leaves the field (or submits) with an invalid number.
  function showError() {
    var digits = (input.value || '').replace(/\D/g, '');
    if (digits.length === 0 || isValid()) { clearError(); return; }
    var need = current.min === current.max ? current.min + ' digits' : current.min + '\u2013' + current.max + ' digits';
    status.className = 'input-status err';
    status.textContent = 'Enter a valid ' + current.name + ' number (' + need + ')';
    group.classList.add('invalid');
  }

  input.addEventListener('focus', function () { group.classList.add('focus'); });
  input.addEventListener('blur', function () { group.classList.remove('focus'); showError(); });
  input.addEventListener('input', function () {
    // Stop accepting more digits once the country's max length is reached.
    var digits = (input.value || '').replace(/\D/g, '');
    if (digits.length > current.max) {
      input.value = digits.slice(0, current.max);
    }
    clearError();   // typing clears any prior error
  });

  form.addEventListener('submit', function (e) {
    if (!isValid()) { e.preventDefault(); showError(); input.focus(); }
  });

  setCountry(current);
})();
