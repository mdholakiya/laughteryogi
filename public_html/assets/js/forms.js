// Laughter Yogi — small helpers for login, register, reset and profile forms. Plain JS, no libraries.
// The server still checks everything; this only gives quicker, friendlier feedback.
(function () {
  'use strict';
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // ---------- Show / hide password ----------
  $$('input[type=password]').forEach(function (input) {
    var wrap = document.createElement('span');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle';
    btn.textContent = 'Show';
    btn.setAttribute('aria-label', 'Show password');
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
    wrap.appendChild(btn);
  });

  // ---------- Password rule checklist (same rule as the server) ----------
  $$('input[data-rules]').forEach(function (input) {
    var rules = [
      ['8+ characters', function (v) { return v.length >= 8 && v.length <= 72; }],
      ['a letter', function (v) { return /[A-Za-z]/.test(v); }],
      ['a number', function (v) { return /\d/.test(v); }]
    ];
    var list = document.createElement('ul');
    list.className = 'pw-rules';
    var items = rules.map(function (rule) {
      var li = document.createElement('li');
      li.textContent = rule[0];
      list.appendChild(li);
      return li;
    });
    var label = input.closest('label') || input.parentNode;
    label.parentNode.insertBefore(list, label.nextSibling);
    function check() {
      var v = input.value, ok = true;
      rules.forEach(function (rule, i) { var pass = rule[1](v); items[i].classList.toggle('ok', pass); ok = ok && pass; });
      input.setCustomValidity(ok || v === '' ? '' : 'Use 8–72 characters with at least one letter and one number.');
    }
    input.addEventListener('input', check);
    check();
  });

  // ---------- "Confirm password" must match ----------
  $$('input[data-match]').forEach(function (input) {
    var other = input.form && input.form.querySelector('[name="' + input.getAttribute('data-match') + '"]');
    if (!other) return;
    function check() { input.setCustomValidity(input.value && input.value !== other.value ? 'Passwords do not match.' : ''); }
    input.addEventListener('input', check);
    other.addEventListener('input', check);
  });

  // ---------- Phone: numbers only, exactly 10 digits (a pasted +91 / leading 0 is removed) ----------
  $$('input[data-phone]').forEach(function (input) {
    input.setAttribute('inputmode', 'numeric');
    input.setAttribute('maxlength', '14');
    function check() {
      var digits = input.value.replace(/\D/g, '');
      if (digits.length === 12 && digits.indexOf('91') === 0) digits = digits.slice(2);
      else if (digits.length === 11 && digits.charAt(0) === '0') digits = digits.slice(1);
      digits = digits.slice(0, 10);
      if (digits !== input.value) input.value = digits;
      input.setCustomValidity(digits === '' || digits.length === 10 ? '' : 'Please enter a valid phone number (10 digits).');
    }
    input.addEventListener('input', check);
    check();
  });

  // ---------- Names: letters, spaces, dot, apostrophe and hyphen only ----------
  $$('input[data-name]').forEach(function (input) {
    input.addEventListener('input', function () {
      var cleaned = input.value.replace(/[^\p{L}\p{M} .'-]/gu, '');
      if (cleaned !== input.value) input.value = cleaned;
    });
  });

  // ---------- OTP: numbers only ----------
  $$('input.otp').forEach(function (input) {
    input.addEventListener('input', function () {
      var digits = input.value.replace(/\D/g, '').slice(0, 6);
      if (digits !== input.value) input.value = digits;
    });
  });

  // ---------- Stop double submits: "Please wait…" ----------
  $$('form[method=post]').forEach(function (form) {
    if (form.hasAttribute('data-ajax')) return;
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return; // AJAX forms (joy.js, marketing page) handle their own button
      var button = e.submitter || form.querySelector('button:not([type=button])');
      if (!button || form.getAttribute('data-sending') === '1') { if (form.getAttribute('data-sending') === '1') e.preventDefault(); return; }
      form.setAttribute('data-sending', '1');
      button.setAttribute('data-label', button.innerHTML);
      // Disable after the browser has read the form, so the button's name is still sent.
      setTimeout(function () { button.disabled = true; button.textContent = 'Please wait…'; }, 0);
    });
  });
  // Back button (page restored from cache): make buttons usable again.
  window.addEventListener('pageshow', function () {
    $$('form[data-sending]').forEach(function (form) {
      form.removeAttribute('data-sending');
      $$('button[data-label]', form).forEach(function (b) { b.disabled = false; b.innerHTML = b.getAttribute('data-label'); });
    });
  });
})();

// Phones: the swipeable menu (student and admin) starts scrolled to the current page.
(function () {
  var current = document.querySelector('.portal-side > a.selected, .sidebar nav a.active');
  if (!current || window.innerWidth > 860) return;
  var bar = current.parentNode;
  var r = current.getBoundingClientRect(), b = bar.getBoundingClientRect();
  if (r.right > b.right) bar.scrollLeft += r.right - b.right + 40;
})();
