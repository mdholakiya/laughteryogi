</main>

<footer class="site-footer">
  <div class="shell footer-grid">
    <div>
      <a class="brand" href="./"><img src="images/Logo.png" alt="" width="50" height="50"><span>Laughter Yogi</span></a>
      <p style="margin-top:14px">Helping people build happier, lighter and more connected lives through the practice of laughter.</p>
      <div class="socials">
        <a href="https://www.instagram.com/laughter_yogi" aria-label="Instagram" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg></a>
        <a href="https://youtube.com/@laughter_yogi" aria-label="YouTube" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12 31 31 0 0 0 1 16.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8zM9.8 15.1V8.9l5.6 3.1-5.6 3.1z"/></svg></a>
        <a href="https://www.linkedin.com/in/laughter-yogi-045346280" aria-label="LinkedIn" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.5h4V21H3zM9.5 9.5h3.8v1.6h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.1c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7V21h-4z"/></svg></a>
      </div>
    </div>
    <div>
      <h3>Explore</h3>
      <a href="about">Our story</a><a href="course">Programs</a><a href="blog">Wellness journal</a><a href="contact">Events</a>
    </div>
    <div>
      <h3>Support</h3>
      <a href="contact">Contact us</a><a href="privacy-policy">Privacy policy</a><a href="terms-conditions">Terms of use</a><a href="refund-policy">Refund policy</a>
    </div>
    <div>
      <h3>Stay in the loop</h3>
      <p>Gentle reminders for a happier week, delivered to your inbox.</p>
      <form class="footer-form" action="sendmail" method="post">
        <input type="hidden" name="form_token" value="<?= ly_e($publicFormToken) ?>">
        <input type="hidden" name="subject" value="Newsletter signup">
        <input type="hidden" name="name" value="Newsletter subscriber">
        <label class="visually-hidden" for="newsletterEmail">Email address</label>
        <input id="newsletterEmail" type="email" name="email" placeholder="Your email address" required>
        <button class="btn btn-primary" type="submit">Join</button>
      </form>
      <div class="pay-badges" aria-label="Secure payments"><span>🔒 Razorpay</span><span>UPI</span><span>GPay</span><span>PhonePe</span><span>Cards</span></div>
    </div>
  </div>
  <div class="shell footer-bottom"><span>© <?= date('Y') ?> Laughter Yogi · Surat, Gujarat · Made with joy in India.</span><span>Happiness is a practice.</span></div>
</footer>

<a class="wa-float" href="<?= $whatsapp ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-1 1.2-.4.2-.7.1a8.2 8.2 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.8.9 3.8.8a3.3 3.3 0 0 0 2.1-1.5 2.7 2.7 0 0 0 .2-1.5c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zM12 0a12 12 0 0 0-10.3 18L0 24l6.2-1.6A12 12 0 1 0 12 0z"/></svg></a>

<div class="mobile-bar">
  <button class="btn btn-primary" type="button" data-open-camp>Join free Sunday class</button>
  <a class="btn btn-whatsapp" href="<?= $whatsapp ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 0a12 12 0 0 0-10.3 18L0 24l6.2-1.6A12 12 0 1 0 12 0zm5.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-1 1.2-.4.2-.7.1a8.2 8.2 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7c0 1.6 1.2 3.2 1.3 3.3s2.3 3.6 5.6 5c2 .9 2.8.9 3.8.8a3.3 3.3 0 0 0 2.1-1.5c.3-.7.3-1.3.2-1.5l-.6-.3z"/></svg></a>
</div>

<!-- Free Sunday class registration (posts to free-camp-register.php, same as before) -->
<div class="modal" id="freeCampModal" aria-hidden="true">
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="freeCampTitle">
    <button class="modal-close" type="button" data-close aria-label="Close">×</button>
    <span class="eyebrow" id="freeCampTag">Sunday free class</span>
    <h2 id="freeCampTitle">Reserve your joyful seat.</h2>
    <p class="muted">Fill this short form and we will email your registration confirmation.</p>
    <form class="form" id="freeCampForm" action="free-camp-register" method="post">
      <input type="hidden" name="form_token" value="<?= ly_e($publicFormToken) ?>">
      <input class="trap" type="text" name="website_url" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
      <label>Full name<input name="name" autocomplete="name" minlength="2" maxlength="120" data-name required></label>
      <label>Phone number<input type="tel" name="phone" autocomplete="tel" data-phone required></label>
      <label>Email address<input type="email" name="email" autocomplete="email" maxlength="190" required></label>
      <button class="btn btn-primary btn-block" type="submit" id="freeCampBtn">Register for free class →</button>
      <p class="form-status" id="freeCampStatus" role="status"></p>
    </form>
  </div>
</div>

<?php if (in_array($currentFile, ['index.php', 'about.php', 'blog.php', 'course.php'], true) && !(ly_student_id() && ly_enrolled_course_ids(ly_student_id()))): // not shown to students who already bought a course ?>
<!-- Course offer: was a full-screen popup, now a small card that does not block the page -->
<aside class="offer-toast" id="offerToast" aria-label="Course offer">
  <button class="modal-close" type="button" data-close-offer aria-label="Close">×</button>
  <span class="eyebrow">A joyful offer for you 😊</span>
  <h3>Discover your happier routine.</h3>
  <p class="muted">Explore our guided laughter yoga courses and start learning at your own pace.</p>
  <a class="btn btn-primary" href="course">Explore courses →</a>
</aside>
<?php endif; ?>

<script src="<?= ly_asset('assets/js/joy.js') ?>" defer></script>
<script src="<?= ly_asset('assets/js/forms.js') ?>" defer></script>
</body>
</html>
