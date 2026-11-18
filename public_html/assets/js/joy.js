// Laughter Yogi — public site behaviour. Plain JS, no libraries.
(function () {
  'use strict';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  document.documentElement.classList.add('js');
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- Laugh-burst: "ha", "ho", smiles and marigolds fly out of an element ----------
  var BURST = ['ha', 'ho', 'he', 'ha ha', '😄', '🌼', '😂', 'HA!', '🌼'];
  function laughBurst(el, count) {
    if (reduceMotion || !el) return;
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
        })
        .catch(function (err) {
          status.className = 'form-status error';
          status.textContent = err.message || 'Please try again.';
        })
        .then(function () { button.disabled = false; });
    });
  }

  // ---------- Contact + newsletter forms (sendmail.php, AJAX with thank-you toast) ----------
  $$('form[action="sendmail.php"]').forEach(function (f) {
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

  // ---------- Course offer card (non-blocking, once per visit) ----------
  var offer = $('#offerToast');
  if (offer) {
    var seen = false;
    try { seen = sessionStorage.getItem('lyOfferSeen') === '1'; } catch (e) {}
    if (!seen) setTimeout(function () {
      if (modal && modal.classList.contains('open')) return;
      offer.classList.add('open');
      try { sessionStorage.setItem('lyOfferSeen', '1'); } catch (e) {}
    }, 12000);
    var closeOffer = $('[data-close-offer]', offer);
    if (closeOffer) closeOffer.addEventListener('click', function () { offer.classList.remove('open'); });
  }

  // ---------- Hold to laugh ----------
  var hold = $('#holdButton');
  if (hold) {
    var HOLD_MS = 10000;
    var label = $('#holdLabel'), hint = $('#holdHint'), result = $('#laughResult'), haLayer = $('#laughHa');
    var words = ['ha', 'ha ha', 'ho ho', 'he he', 'HA!', 'hahaha', 'ho!'];
    var start = 0, raf = 0, lastHa = 0, done = false, audio = null;

    // Optional real recording: put a short group-laugh clip at assets/audio/group-laugh.mp3.
    function getAudio() {
      if (audio === null) {
        audio = new Audio('assets/audio/group-laugh.mp3');
        audio.loop = true;
        audio.addEventListener('error', function () { audio = false; });
      }
      return audio || null;
    }
    function spawnHa(progress) {
      if (reduceMotion || !haLayer) return;
      var s = document.createElement('span');
      s.textContent = words[Math.floor(Math.random() * words.length)];
      s.style.left = (10 + Math.random() * 80) + '%';
      s.style.bottom = (5 + Math.random() * 30) + '%';
      s.style.fontSize = (1.2 + progress * 2.2) + 'rem';
      s.style.setProperty('--r', (Math.random() * 30 - 15) + 'deg');
      haLayer.appendChild(s);
      setTimeout(function () { s.remove(); }, 1700);
    }
    function frame() {
      var now = performance.now();
      var p = Math.min((now - start) / HOLD_MS, 1);
      hold.style.setProperty('--p', p.toFixed(3));
      var secs = Math.ceil((HOLD_MS - (now - start)) / 1000);
      hint.textContent = secs > 0 ? secs + ' sec… keep going' : '';
      if (now - lastHa > 700 - p * 450) { spawnHa(p); lastHa = now; }
      var a = getAudio();
      if (a) a.volume = Math.min(1, .25 + p * .75);
      if (p >= 1) return finish();
      raf = requestAnimationFrame(frame);
    }
    function begin(e) {
      if (done) return;
      e.preventDefault();
      if (e.pointerId !== undefined && hold.setPointerCapture) hold.setPointerCapture(e.pointerId);
      start = performance.now();
      lastHa = 0;
      hold.classList.add('is-holding');
      label.textContent = 'Ha ha ha';
      var a = getAudio();
      if (a) { a.currentTime = 0; a.play().catch(function () {}); }
      if (navigator.vibrate) navigator.vibrate([60, 120, 60, 120, 60]);
      raf = requestAnimationFrame(frame);
    }
    function stop() {
      if (done || !hold.classList.contains('is-holding')) return;
      cancelAnimationFrame(raf);
      hold.classList.remove('is-holding');
      hold.style.setProperty('--p', 0);
      label.textContent = 'Hold me';
      hint.textContent = 'a little longer!';
      var a = getAudio();
      if (a) a.pause();
      if (navigator.vibrate) navigator.vibrate(0);
    }
    function finish() {
      done = true;
      hold.classList.remove('is-holding');
      hold.classList.add('is-done');
      label.textContent = 'Yay!';
      hint.textContent = 'You did it';
      var a = getAudio();
      if (a) setTimeout(function () { a.pause(); }, 800);
      if (navigator.vibrate) navigator.vibrate([200]);
      for (var i = 0; i < 8; i++) setTimeout(function () { spawnHa(1); }, i * 90);
      laughBurst(hold, 22);
      result.classList.add('show');
      if (moodBefore) $('#moodAfter').hidden = false; else sendLaugh('hold');
    }

    // Mood check: optional "before", then "after" once the laugh is done.
    var moodBefore = 0;
    function pickMood(group, onPick) {
      $$('[data-mood]', group).forEach(function (b) {
        b.addEventListener('click', function () {
          $$('[data-mood]', group).forEach(function (x) { x.classList.remove('picked'); });
          b.classList.add('picked');
          onPick(parseInt(b.getAttribute('data-mood'), 10));
        });
      });
    }
    if ($('#moodBefore')) pickMood($('#moodBefore'), function (v) { moodBefore = v; });
    if ($('#moodAfter')) pickMood($('#moodAfter'), function (after) {
      var lift = after - moodBefore, out = $('#moodLift');
      out.textContent = lift > 0 ? '🌼 You feel +' + lift + ' happier than 10 seconds ago!'
        : lift === 0 ? 'Same as before — that is okay. Laughter works best with a group. Try it with us on Sunday!'
        : 'Thank you for being honest. A full group session usually lifts the mood much more.';
      out.hidden = false;
      $('#moodAfter').hidden = true;
      sendLaugh('hold', moodBefore, after);
    });

    hold.addEventListener('pointerdown', begin);
    ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (ev) { hold.addEventListener(ev, stop); });
    hold.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    // Keyboard: hold Space / Enter.
    hold.addEventListener('keydown', function (e) { if ((e.key === ' ' || e.key === 'Enter') && !e.repeat) begin(e); });
    hold.addEventListener('keyup', function (e) { if (e.key === ' ' || e.key === 'Enter') stop(); });
  }

  // ---------- Honest laughs counter (laugh-event.php counts once per visitor) ----------
  var laughBox = $('#laughBox');
  function sendLaugh(kind, before, after) {
    if (!laughBox) return;
    var body = new FormData();
    body.append('form_token', laughBox.getAttribute('data-token') || '');
    body.append('kind', kind);
    if (before && after) { body.append('mood_before', before); body.append('mood_after', after); }
    fetch('laugh-event.php', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: body })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var num = $('#laughCountNum');
        if (data.ok && num) num.textContent = Number(data.laughs).toLocaleString('en-IN');
      })
      .catch(function () {});
  }

  // ---------- 21-day joy challenge (saved on this phone only) ----------
  var garden = $('#garden');
  if (garden) {
    var KEY = 'lyJoyStreak', streakBtn = $('#streakButton'), statusEl = $('#streakStatus'), milestone = $('#streakMilestone');
    var today = new Date(), todayKey = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
    var days = [];
    try { days = JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { days = []; }
    if (!Array.isArray(days)) days = [];

    function render(justAdded) {
      var count = Math.min(days.length, 21), done = days.indexOf(todayKey) !== -1;
      $$('.bud', garden).forEach(function (bud, i) {
        bud.classList.toggle('bloom', i < count);
        bud.classList.toggle('new', justAdded && i === count - 1);
        bud.classList.toggle('today', !done && i === count && count < 21);
      });
      statusEl.textContent = count >= 21 ? '🎉 21 of 21 — your joy garden is in full bloom!'
        : count === 0 ? 'Day 0 of 21 — your first marigold is waiting.'
        : 'Day ' + count + ' of 21' + (done ? ' — lovely! Come back tomorrow for the next marigold.' : ' — keep going!');
      streakBtn.disabled = done || count >= 21;
      streakBtn.textContent = done ? '✓ Done for today' : '😄 I laughed today';
      if (count >= 21) {
        milestone.innerHTML = '<p><b>You did it — 21 days of joy!</b> Share the happiness and keep the practice going with Dip.</p><a class="btn btn-primary" href="course.php">Continue with a course →</a>';
        milestone.hidden = false;
      } else if (count >= 7) {
        milestone.innerHTML = '<p><b>One week of daily laughter! 🌼</b> Ready to go deeper? The 21-Day Laughter Reset guides you every day.</p><a class="btn btn-primary" href="course.php">See the 21-Day Reset →</a>';
        milestone.hidden = false;
      }
    }
    streakBtn.addEventListener('click', function () {
      if (days.indexOf(todayKey) !== -1) return;
      days.push(todayKey);
      try { localStorage.setItem(KEY, JSON.stringify(days)); } catch (e) {}
      render(true);
      laughBurst(streakBtn, 14);
      sendLaugh('streak');
    });
    render(false);
  }

  // ---------- Sunday 8:00 AM IST countdown ----------
  var cd = $('#countdown');
  if (cd) {
    var IST = 5.5 * 3600 * 1000, CLASS_MS = 45 * 60 * 1000;
    // Next Sunday 08:00 IST as a UTC timestamp (or the current class if it is running).
    function nextClass(nowMs) {
      var ist = new Date(nowMs + IST);                       // read UTC fields as IST wall clock
      var target = Date.UTC(ist.getUTCFullYear(), ist.getUTCMonth(), ist.getUTCDate() + ((7 - ist.getUTCDay()) % 7), 8, 0, 0) - IST;
      if (target + CLASS_MS <= nowMs) target += 7 * 864e5;
      return target;
    }
    var target = nextClass(Date.now());
    var local = $('#localTime');
    try {
      var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
      var when = new Date(target).toLocaleString(undefined, { weekday: 'long', day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
      local.textContent = tz === 'Asia/Kolkata' || tz === 'Asia/Calcutta'
        ? 'Next class: ' + when + ' IST'
        : 'Next class: ' + when + ' your time (8:00 AM IST)';
    } catch (e) {}
    var pad = function (n) { return String(n).padStart(2, '0'); };
    var els = { d: $('#cdDays'), h: $('#cdHours'), m: $('#cdMins'), s: $('#cdSecs') };
    // Changed digits flip like a clock.
    function setDigit(el, value) {
      value = String(value);
      if (el.textContent === value) return;
      el.textContent = value;
      el.classList.remove('tick');
      void el.offsetWidth;
      el.classList.add('tick');
    }
    function tick() {
      var now = Date.now();
      if (now >= target + CLASS_MS) target = nextClass(now);
      var live = now >= target && now < target + CLASS_MS;
      cd.classList.toggle('is-live', live);
      var left = Math.max(0, target - now) / 1000;
      setDigit(els.d, Math.floor(left / 86400));
      setDigit(els.h, pad(Math.floor(left % 86400 / 3600)));
      setDigit(els.m, pad(Math.floor(left % 3600 / 60)));
      setDigit(els.s, pad(Math.floor(left % 60)));
    }
    tick();
    setInterval(tick, 1000);

    // Weekly calendar event (.ics), generated in the browser.
    var cal = $('#addCalendar');
    if (cal) cal.addEventListener('click', function () {
      var fmt = function (ms) { return new Date(ms).toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, ''); };
      var ics = [
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Laughter Yogi//Sunday Joy Circle//EN', 'BEGIN:VEVENT',
        'UID:sunday-joy-circle@laughteryogi.in', 'DTSTAMP:' + fmt(Date.now()),
        'DTSTART:' + fmt(target), 'DTEND:' + fmt(target + CLASS_MS), 'RRULE:FREQ=WEEKLY;BYDAY=SU',
        'SUMMARY:Sunday Joy Circle — free laughter class', 'DESCRIPTION:Free live laughter yoga with Laughter Yogi. Joining link is sent after registration at https://laughteryogi.in',
        'URL:https://laughteryogi.in', 'BEGIN:VALARM', 'TRIGGER:-PT15M', 'ACTION:DISPLAY', 'DESCRIPTION:Laughter class in 15 minutes', 'END:VALARM',
        'END:VEVENT', 'END:VCALENDAR'
      ].join('\r\n');
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([ics], { type: 'text/calendar' }));
      a.download = 'laughter-yogi-sunday-class.ics';
      document.body.appendChild(a);
      a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    });
  }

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

// Corporate page: suggest a session format from team size and place.
(function () {
  var range = document.getElementById('teamSize');
  if (!range) return;
  var out = document.getElementById('teamSizeOut'), tip = document.getElementById('plannerTip');
  var sizeField = document.getElementById('teamSizeField'), modeField = document.getElementById('sessionModeField');
  var mode = 'online';
  function suggest() {
    var n = parseInt(range.value, 10), text;
    out.textContent = n;
    sizeField.value = n;
    modeField.value = mode === 'online' ? 'Online' : 'At our office';
    if (n <= 30) text = '<b>Team Workshop (45–60 min)</b> — perfect size for everyone to laugh together and join in the games.';
    else if (n <= 120) text = '<b>Team Workshop</b> or a <b>Laugh Break</b> before a big meeting — Dip keeps the energy high for the whole room.';
    else text = '<b>Laugh Break (15–20 min)</b> at a town hall or event, or a <b>Monthly Joy Program</b> run team by team.';
    tip.innerHTML = text + (mode === 'online' ? ' Works smoothly on Zoom or Google Meet.' : ' We come to your office in Surat or travel for larger events.');
  }
  range.addEventListener('input', suggest);
  Array.prototype.forEach.call(document.querySelectorAll('[data-mode]'), function (b) {
    b.addEventListener('click', function () {
      mode = b.getAttribute('data-mode');
      Array.prototype.forEach.call(document.querySelectorAll('[data-mode]'), function (x) { x.classList.toggle('is-on', x === b); });
      suggest();
    });
  });
  suggest();
})();
