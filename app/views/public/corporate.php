<?php
$whatsapp = 'https://wa.me/919909925133';
$formats = [
    ['⚡', 'Laugh Break', '15–20 minutes', 'A quick energiser for team meetings, town halls or a mid-day reset. Online or in your office.', 'free'],
    ['🎯', 'Team Workshop', '45–60 minutes', 'Laughter exercises, breathwork and playful team games that leave people lighter and more connected.', ''],
    ['📅', 'Monthly Joy Program', 'Weekly or monthly sessions', 'A regular laughter habit for your teams, with short guided sessions they can repeat on their own.', 'team'],
    ['🏫', 'Schools & Colleges', 'Assemblies & workshops', 'Joyful sessions for students and teachers to ease exam stress and build confidence.', ''],
];
$benefits = [
    ['Less stress, more calm', 'A few minutes of laughter and deep breathing helps people reset during busy days.'],
    ['Stronger team bonds', 'Laughing together breaks the ice across teams, levels and languages.'],
    ['Brighter energy', 'A playful break that wakes up a tired room — no slides, no jargon.'],
    ['Easy for everyone', 'No yoga experience, no special clothes, no fitness level needed. Works on Zoom too.'],
];
?>
<section class="page-hero">
  <span class="eyebrow">For teams, schools &amp; events</span>
  <h1>Bring the power of <span class="scribble">laughter</span> to your workplace.</h1>
  <p>Joyful laughter yoga sessions that reduce stress and bring your people closer — online or at your office.</p>
  <p style="margin-top:26px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
    <a class="btn btn-primary" href="#enquire">Plan a session →</a>
    <a class="btn btn-whatsapp" href="<?= $whatsapp ?>?text=<?= rawurlencode('Hi Laughter Yogi! I would like a quote for a corporate laughter session.') ?>" target="_blank" rel="noopener">Get a quote on WhatsApp</a>
  </p>
</section>

<section class="section" style="padding-top:10px">
  <div class="shell">
    <div class="trust" style="margin-top:0">
      <div><strong data-count="100" data-suffix="+">100+</strong><span>live workshops</span></div>
      <div><strong data-count="10" data-suffix="+ yrs">10+ yrs</strong><span>of practice</span></div>
      <div><strong>Online</strong><span>&amp; on-site sessions</span></div>
      <div><strong>हिं · ગુ · EN</strong><span>sessions in Hindi, Gujarati &amp; English</span></div>
    </div>
  </div>
</section>

<section class="section" style="background:var(--paper)">
  <div class="shell">
    <div class="section-head"><span class="eyebrow">Session formats</span><h2>Pick what fits your team.</h2><p class="muted">Every session is planned around your team size, timing and goals.</p></div>
    <div class="grid-2">
      <?php foreach ($formats as [$icon, $title, $time, $text, $tone]): ?>
      <article class="benefit reveal" style="padding:26px">
        <span class="icon" style="font-size:1.6rem"><?= $icon ?></span>
        <span class="pill <?= $tone ?>"><?= ly_e($time) ?></span>
        <h3 style="margin-top:12px"><?= ly_e($title) ?></h3>
        <p><?= ly_e($text) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="shell about">
    <div class="about-photo reveal">
      <img src="images/d1.gif" alt="A corporate laughter yoga session" loading="lazy">
      <span class="stamp">Ha<small>ha ha!</small></span>
    </div>
    <div>
      <span class="eyebrow">Why teams love it</span>
      <h2>Simple, joyful and good for people.</h2>
      <ul class="checks" style="grid-template-columns:1fr">
        <?php foreach ($benefits as [$title, $text]): ?><li><span><b><?= ly_e($title) ?></b><br><span class="muted" style="font-weight:400"><?= ly_e($text) ?></span></span></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<!-- Planner + enquiry form (posts to sendmail.php as a "Corporate wellness" lead) -->
<section class="section" id="enquire" style="background:var(--paper)">
  <div class="shell contact-grid">
    <aside class="info-card">
      <h2>Plan your team session</h2>
      <p>Tell us your team size and we will suggest a format.</p>
      <div class="planner">
        <label for="teamSize">Team size: <b id="teamSizeOut">25</b> people</label>
        <input type="range" id="teamSize" min="5" max="500" step="5" value="25">
        <div class="planner-modes" role="group" aria-label="Where">
          <button type="button" class="is-on" data-mode="online">💻 Online</button>
          <button type="button" data-mode="onsite">🏢 At our office</button>
        </div>
        <p class="planner-tip" id="plannerTip" role="status"></p>
      </div>
      <div class="info-item"><span aria-hidden="true">💬</span><div><b>Prefer to talk?</b><a href="<?= $whatsapp ?>" target="_blank" rel="noopener">+91 99099 25133</a></div></div>
    </aside>

    <form class="form form-card" action="sendmail.php" method="post" id="corporateForm">
      <input type="hidden" name="form_token" value="<?= ly_e($publicFormToken) ?>">
      <input type="hidden" name="subject" value="Corporate wellness">
      <input class="trap" type="text" name="website_url" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
      <h2 style="margin:0">Request a proposal</h2>
      <div class="form-row">
        <label>Your name<input name="name" autocomplete="name" required></label>
        <label>Work email<input type="email" name="email" autocomplete="email" required></label>
      </div>
      <div class="form-row">
        <label>Phone<input type="tel" name="phone" autocomplete="tel" inputmode="tel"></label>
        <label>Company / school<input name="company" autocomplete="organization" maxlength="120"></label>
      </div>
      <input type="hidden" name="team_size" id="teamSizeField" value="25">
      <input type="hidden" name="session_mode" id="sessionModeField" value="Online">
      <label>Anything we should know?<textarea name="message" placeholder="Preferred date, occasion, language, goals…"></textarea></label>
      <button class="btn btn-primary" type="submit">Send enquiry →</button>
      <p class="muted" style="margin:0;font-size:var(--text-xs)">We reply within one working day.</p>
    </form>
  </div>
</section>
