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

// Admin lists: the search box hides table rows that do not contain the typed text.
(function () {
  var box = document.querySelector('[data-table-search]');
  if (!box) return;
  var rows = Array.prototype.slice.call(document.querySelectorAll('.table-box tbody tr')).filter(function (r) { return !r.querySelector('td[colspan]'); });
  var none = document.createElement('p');
  none.className = 'search-empty'; none.textContent = 'No matches found.'; none.hidden = true;
  box.parentNode.insertBefore(none, box.nextSibling);
  box.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  box.addEventListener('input', function () {
    var q = box.value.trim().toLowerCase(), shown = 0;
    rows.forEach(function (r) { var ok = !q || r.textContent.toLowerCase().indexOf(q) > -1; r.hidden = !ok; if (ok) shown++; });
    none.hidden = !q || shown > 0;
  });
})();

// Admin marketing forms: "+ Add benefit" adds another benefit card, "Remove" deletes one. No limit on cards.
(function () {
  var list = document.querySelector('[data-benefits]'), tpl = document.getElementById('benefitTemplate'), add = document.querySelector('[data-add-benefit]');
  if (!list || !tpl || !add) return;
  var next = parseInt(list.getAttribute('data-next'), 10) || list.children.length + 1;
  function renumber() {
    Array.prototype.forEach.call(list.children, function (card, k) {
      var h = card.querySelector('[data-card-title]'); if (h) h.textContent = 'Benefit card ' + (k + 1);
    });
  }
  add.addEventListener('click', function () {
    list.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/\{N\}/g, String(next++)));
    renumber();
    list.lastElementChild.querySelector('input').focus();
  });
  list.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-remove-benefit]');
    if (!btn) return;
    btn.closest('.benefit-card').remove();
    renumber();
  });
})();

// Common popup for admin pages (instead of the browser's confirm/alert box at the top).
//   <form data-confirm="Delete this lesson?" data-confirm-title="Delete lesson?" data-confirm-ok="Yes, delete">  -> asks before submit
//   lyConfirm(message, {title, ok, danger}).then(function (yes) { ... });   lyAlert(message, {title});
(function () {
  var modal, titleEl, textEl, okBtn, cancelBtn, done = null, lastFocus = null;
  function build() {
    if (modal) return;
    modal = document.createElement('div');
    modal.className = 'ly-modal'; modal.hidden = true;
    modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true'); modal.setAttribute('aria-labelledby', 'lyModalTitle');
    modal.innerHTML = '<div class="ly-modal-card"><h3 id="lyModalTitle"></h3><p></p><div class="ly-modal-actions"><button type="button" class="btn btn-ghost" data-ly-cancel>Cancel</button><button type="button" class="btn" data-ly-ok>OK</button></div></div>';
    document.body.appendChild(modal);
    titleEl = modal.querySelector('h3'); textEl = modal.querySelector('p');
    okBtn = modal.querySelector('[data-ly-ok]'); cancelBtn = modal.querySelector('[data-ly-cancel]');
    okBtn.addEventListener('click', function () { close(true); });
    cancelBtn.addEventListener('click', function () { close(false); });
    modal.addEventListener('click', function (e) { if (e.target === modal) close(false); });
    document.addEventListener('keydown', function (e) { if (!modal.hidden && e.key === 'Escape') close(false); });
  }
  function close(result) {
    modal.hidden = true;
    var cb = done; done = null;
    if (lastFocus && lastFocus.focus) lastFocus.focus();
    if (cb) cb(result);
  }
  function open(message, opts, alertOnly) {
    build(); opts = opts || {};
    return new Promise(function (resolve) {
      if (done) done(false);
      done = resolve; lastFocus = document.activeElement;
      titleEl.textContent = opts.title || (alertOnly ? 'Please check' : 'Are you sure?');
      textEl.textContent = message || '';
      okBtn.textContent = opts.ok || (alertOnly ? 'OK' : 'Yes, continue');
      okBtn.className = 'btn ' + (opts.danger === false || alertOnly ? 'btn-primary' : 'btn-danger');
      cancelBtn.hidden = !!alertOnly;
      modal.hidden = false; okBtn.focus();
    });
  }
  window.lyConfirm = function (message, opts) { return open(message, opts, false); };
  window.lyAlert = function (message, opts) { return open(message, opts, true); };

  // Links with data-confirm (e.g. Log out): ask in the popup, open the link only after "Yes".
  // data-confirm-danger="0" shows a green button instead of a red one.
  document.addEventListener('click', function (e) {
    var link = e.target.closest && e.target.closest('a[data-confirm]');
    if (!link || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    window.lyConfirm(link.getAttribute('data-confirm'), { title: link.getAttribute('data-confirm-title'), ok: link.getAttribute('data-confirm-ok'), danger: link.getAttribute('data-confirm-danger') !== '0' }).then(function (yes) {
      if (yes) window.location.href = link.href;
    });
  });

  // Forms with data-confirm: ask in the popup, submit only after "Yes".
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.hasAttribute || !form.hasAttribute('data-confirm') || form.__lyConfirmed) return;
    e.preventDefault();
    window.lyConfirm(form.getAttribute('data-confirm'), { title: form.getAttribute('data-confirm-title'), ok: form.getAttribute('data-confirm-ok') }).then(function (yes) {
      if (!yes) return;
      form.__lyConfirmed = true;
      HTMLFormElement.prototype.submit.call(form);
    });
  }, true);
})();

// Edit / settings forms with data-save-when-changed: the Save button stays disabled until something changes
// (and turns off again if the change is undone), so admins can see when there is nothing new to save.
(function () {
  function snapshot(form) {
    var parts = [];
    new FormData(form).forEach(function (value, name) {
      if (name === 'csrf_token' || name === 'form_token') return;
      parts.push(name + '=' + (typeof value === 'string' ? value : (value.name + ':' + value.size)));
    });
    return parts.join('&');
  }
  Array.prototype.forEach.call(document.querySelectorAll('form[data-save-when-changed]'), function (form) {
    var start = snapshot(form);
    var buttons = Array.prototype.filter.call(form.querySelectorAll('button[type=submit], button:not([type])'), function (b) {
      return b.form === form && !b.hasAttribute('data-always-on');
    });
    function check() {
      if (form.getAttribute('data-sending') === '1') return;
      var changed = snapshot(form) !== start;
      buttons.forEach(function (b) { b.disabled = !changed; b.title = changed ? '' : 'Nothing changed yet'; });
    }
    form.addEventListener('input', check);
    form.addEventListener('change', check);
    form.addEventListener('click', function () { setTimeout(check, 0); }); // add/remove buttons inside the form
    if (window.MutationObserver) new MutationObserver(function () { setTimeout(check, 0); }).observe(form, { childList: true, subtree: true });
    window.addEventListener('pageshow', function () { setTimeout(check, 0); });
    check();
  });
})();
