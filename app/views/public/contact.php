<section class="page-hero">
  <span class="eyebrow">Let’s connect</span>
  <h1>Your next joyful moment is one message away.</h1>
  <p>Join a workshop, invite us to your workplace, or simply ask a question.</p>
</section>

<section class="section" style="padding-top:0">
  <div class="shell contact-grid">
    <aside class="info-card">
      <h2>We would love to hear from you.</h2>
      <div class="info-item"><span aria-hidden="true">💬</span><div><b>WhatsApp</b><a href="https://wa.me/919909925133" target="_blank" rel="noopener">+91 99099 25133</a></div></div>
      <div class="info-item"><span aria-hidden="true">✉️</span><div><b>Email</b><a href="mailto:info@laughteryogi.in">info@laughteryogi.in</a></div></div>
      <div class="info-item"><span aria-hidden="true">📍</span><div><b>Based in</b>Surat, Gujarat · Sessions worldwide</div></div>
      <div class="info-item"><span aria-hidden="true">🏢</span><div><b>For companies &amp; schools</b>Choose “Corporate wellness” in the form and we will plan a session for your team.</div></div>
      <a class="btn btn-whatsapp btn-block" style="margin-top:18px;color:#fff" href="https://wa.me/919909925133" target="_blank" rel="noopener">Chat on WhatsApp</a>
    </aside>

    <form class="form form-card" action="sendmail.php" method="post">
      <input type="hidden" name="form_token" value="<?= htmlspecialchars($publicFormToken) ?>">
      <input class="trap" type="text" name="website_url" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
      <h2 style="margin:0">Send us a message</h2>
      <div class="form-row">
        <label for="name">Your name<input id="name" type="text" name="name" autocomplete="name" required></label>
        <label for="email">Email address<input id="email" type="email" name="email" autocomplete="email" required></label>
      </div>
      <div class="form-row">
        <label for="phone">Phone<input id="phone" type="tel" name="phone" autocomplete="tel" inputmode="tel"></label>
        <label for="subject">I’m interested in
          <select id="subject" name="subject">
            <option value="Free workshop">Free workshop</option>
            <option value="Course guidance">Course guidance</option>
            <option value="Corporate wellness">Corporate wellness</option>
          </select>
        </label>
      </div>
      <label for="message">Your message<textarea id="message" name="message" placeholder="Tell us a little more..."></textarea></label>
      <button class="btn btn-primary" type="submit">Send message →</button>
    </form>
  </div>
</section>
