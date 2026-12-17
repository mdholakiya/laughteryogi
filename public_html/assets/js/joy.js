// Laughter Yogi — public site behaviour. Plain JS, no libraries.
(function () {
  'use strict';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  document.documentElement.classList.add('js');
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;


  // ---------- Laugh-burst: "ha", "ho", smiles and marigolds fly out of an element (home page only) ----------
  var BURST = ['ha', 'ho', 'he', 'ha ha', '😄', '🌼', '😂', 'HA!', '🌼'];
  function laughBurst(el, count) {
    if (reduceMotion || !el || !document.body.classList.contains('page-index')) return;
    var r = el.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height / 2;
    for (var i = 0; i < (count || 14); i++) {
      var s = document.createElement('span'), angle = Math.random() * Math.PI * 2, dist = 70 + Math.random() * 110;
      s.className = 'burst';
      s.textContent = BURST[Math.floor(Math.random() * BURST.length)];
      s.style.left = cx + 'px';
      s.style.top = cy + 'px';
      s.style.fontSize = (1 + Math.random() * .9) + 'rem';
      s.style.setProperty('--dx', Math.cos(angle) * dist + 'px');
      s.style.setProperty('--dy', Math.sin(angle) * dist - 40 + 'px');
      s.style.setProperty('--r', (Math.random() * 60 - 30) + 'deg');
      s.style.animationDelay = (i * 18) + 'ms';
      document.body.appendChild(s);
      setTimeout(function (n) { return function () { n.remove(); }; }(s), 1500);
    }
  }

  // ---------- Header: mobile menu + border on scroll ----------
  var toggle = $('.menu-toggle'), links = $('#navLinks'), header = $('#siteHeader');
  if (toggle && links) toggle.addEventListener('click', function () {
    var open = links.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  if (header) window.addEventListener('scroll', function () { header.classList.toggle('scrolled', window.scrollY > 8); }, { passive: true });

  // ---------- Free class modal (form posts to free-camp-register.php) ----------
  var modal = $('#freeCampModal'), form = $('#freeCampForm'), status = $('#freeCampStatus');
  function openCamp(eventName) {
    if (!modal) return;
    var field = form.querySelector('[name=event_name]');
    if (eventName) {
      if (!field) { field = document.createElement('input'); field.type = 'hidden'; field.name = 'event_name'; form.appendChild(field); }
      field.value = eventName;
    } else if (field) {
      field.remove();
    }
    var tag = $('#freeCampTag'), btn = $('#freeCampBtn');
    if (tag) { if (!tag.dataset.def) tag.dataset.def = tag.textContent; tag.textContent = eventName ? 'Book your spot' : tag.dataset.def; }
    if (btn) { if (!btn.dataset.def) btn.dataset.def = btn.textContent; btn.textContent = eventName ? 'Register \u2192' : btn.dataset.def; }
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    setTimeout(function () { form.querySelector('input').focus(); }, 60);
  }
  function closeCamp() {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }
  $$('[data-open-camp]').forEach(function (btn) {
    btn.addEventListener('click', function () { openCamp(btn.getAttribute('data-event-name') || ''); });
  });
  if (modal) {
    $$('[data-close]', modal).forEach(function (b) { b.addEventListener('click', closeCamp); });
    modal.addEventListener('click', function (e) { if (e.target === modal) closeCamp(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('open')) closeCamp(); });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var button = form.querySelector('button[type=submit]');
      button.disabled = true;
      status.className = 'form-status';
      status.textContent = 'Registering…';
      fetch(form.action, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form) })
        .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
        .then(function (res) {
          if (!res.ok || !res.data.ok) throw new Error(res.data.message || 'Registration could not be completed.');
          status.className = 'form-status success';
          status.textContent = res.data.message;
          laughBurst(button, 18);
          form.reset();
          // Close the popup a moment after success, so the visitor can read the message.
          setTimeout(function () {
            if (modal.classList.contains('open')) closeCamp();
            status.className = 'form-status';
            status.textContent = '';
          }, 2800);
        })
        .catch(function (err) {
          status.className = 'form-status error';
          status.textContent = err.message || 'Please try again.';
        })
        .then(function () { button.disabled = false; });
    });
  }

  // ---------- Contact + newsletter forms (sendmail.php, AJAX with thank-you toast) ----------
  $$('form[action="sendmail"]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = f.querySelector('button[type=submit]');
      if (btn) btn.disabled = true;
      fetch(f.action, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(f) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (data) { return { ok: r.ok, data: data }; }); })
        .then(function (res) {
          if (!res.ok || !res.data.ok) throw new Error(res.data.message || 'Message could not be sent. Please try again.');
          var note = document.createElement('div');
          note.className = 'thank-you-toast';
          note.textContent = res.data.message || 'Thank you — we at Laughter Yogi will connect with you soon.';
          document.body.appendChild(note);
          laughBurst(btn, 12);
          f.reset();
          setTimeout(function () { note.remove(); }, 4500);
        })
        .catch(function (err) { alert(err.message || 'Please try again.'); })
        .then(function () { if (btn) btn.disabled = false; });
    });
  });

  // ---------- Course offer card (non-blocking) ----------
  // Opens after 8 seconds or when the visitor scrolls halfway, whichever comes first.
  // Keeps showing on each page of this visit until the visitor taps x or "Explore courses";
  // a new visit (new tab / browser reopened) shows it again.
  var offer = $('#offerToast');
  if (offer) {
    var dismissed = false;
    try { dismissed = sessionStorage.getItem('lyOfferClosed') === '1'; } catch (e) {}
    var dismiss = function () { offer.classList.remove('open'); try { sessionStorage.setItem('lyOfferClosed', '1'); } catch (e) {} };
    var shown = false;
    var showOffer = function () {
      if (shown) return;
      // Wait while another popup (free class, bundle offer) is open.
      if ($('.modal.open, .free-camp-modal.open, .bundle-offer-modal.open')) { setTimeout(showOffer, 1500); return; }
      shown = true;
      window.removeEventListener('scroll', onHalf);
      offer.classList.add('open');
    };
    var onHalf = function () {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      if (max > 0 && window.scrollY / max >= 0.5) showOffer();
    };
    if (!dismissed) {
      setTimeout(showOffer, 8000);
      window.addEventListener('scroll', onHalf, { passive: true });
    }
    var closeOffer = $('[data-close-offer]', offer);
    if (closeOffer) closeOffer.addEventListener('click', dismiss);
    var goOffer = $('a', offer);
    if (goOffer) goOffer.addEventListener('click', dismiss);
    // The whole card is clickable (except the x): opens the courses page.
    offer.addEventListener('click', function (e) {
      if (!goOffer || e.target.closest('[data-close-offer]') || e.target.closest('a')) return;
      dismiss();
      window.location.href = goOffer.href;
    });
  }

  // ---------- Video full screen on phones: turn to landscape for wide videos ----------
  document.addEventListener('fullscreenchange', function () {
    var el = document.fullscreenElement, o = screen.orientation;
    if (!o || !o.lock || window.innerWidth > 900) return;
    if (el && el.tagName === 'VIDEO' && el.videoWidth > el.videoHeight) o.lock('landscape').catch(function () {});
    else if (!el && o.unlock) { try { o.unlock(); } catch (e) {} }
  });

  // ---------- Numbers count up when they come into view ----------
  function countUp(el) {
    var end = parseFloat(el.getAttribute('data-count')), decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
    var suffix = el.getAttribute('data-suffix') || '', startTime = null, duration = 1400;
    function step(now) {
      if (!startTime) startTime = now;
      var p = Math.min((now - startTime) / duration, 1), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = (end * eased).toLocaleString('en-IN', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  // ---------- Gentle reveal on scroll (cards in a row appear one after another) ----------
  var reveals = $$('.reveal'), counters = $$('[data-count]');
  reveals.forEach(function (el) {
    var siblings = $$(':scope > .reveal', el.parentNode);
    var index = siblings.indexOf(el);
    if (index > 0) el.style.transitionDelay = Math.min(index, 6) * 90 + 'ms';
  });
  if ('IntersectionObserver' in window && !reduceMotion) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var el = en.target;
        if (el.hasAttribute('data-count')) countUp(el); else el.classList.add('in');
        io.unobserve(el);
        // Once revealed, hand hover effects back to the element's own transitions.
        if (!el.classList.contains('doodle-draw') && !el.hasAttribute('data-count')) setTimeout(function () {
          el.classList.remove('reveal', 'in');
          el.style.transitionDelay = '';
        }, 1400);
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    reveals.forEach(function (el) { io.observe(el); });
    counters.forEach(function (el) { io.observe(el); });
    // Safety net: anything on screen that the observer missed is shown anyway.
    var sweep = function () {
      $$('.reveal:not(.in)').forEach(function (el) {
        var r = el.getBoundingClientRect();
        if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('in');
      });
    };
    window.addEventListener('load', function () { setTimeout(sweep, 400); });
    setTimeout(sweep, 2500);
    var swept = false;
    window.addEventListener('scroll', function () { if (swept) return; swept = true; requestAnimationFrame(function () { sweep(); swept = false; }); }, { passive: true });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }
})();

// Programs page intro video: play with sound once the visitor presses play (kept from the old script.js).
(function () {
  var video = document.getElementById('mainProgramVideo');
  if (!video || video.closest('.marketing-video')) return;
  video.volume = 1;
  video.addEventListener('play', function () { video.muted = false; video.volume = 1; });
})();
