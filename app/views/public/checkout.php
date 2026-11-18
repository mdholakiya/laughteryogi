<section class="section">
  <div class="shell">
    <div class="countdown-card" style="grid-template-columns:.9fr 1.1fr">
      <img src="course-image.php?file=<?= urlencode((string)($course['thumbnail'] ?? '')) ?>" onerror="this.onerror=null;this.src='images/dip.jpeg'" alt="<?= htmlspecialchars($course['title']) ?>" style="width:100%;border-radius:var(--radius);aspect-ratio:4/3;object-fit:cover">
      <div>
        <span class="pill">Online course</span>
        <h1 style="font-size:clamp(2rem,4vw,2.8rem);margin-top:14px"><?= htmlspecialchars($course['title']) ?></h1>
        <p style="font:800 2.2rem/1 var(--font-display);color:var(--coral-dark)">₹<?= number_format((float)$price) ?></p>
        <p class="muted"><?= nl2br(htmlspecialchars($course['description'] ?? '')) ?></p>
        <a class="btn btn-primary" href="payment.php?course_id=<?= $id ?>">Enroll now · Pay securely →</a>
        <p class="muted" style="margin-top:14px;font-size:var(--text-sm)">🔒 Secured by Razorpay · UPI, cards &amp; net banking. After payment, your student account and course access will be activated.</p>
      </div>
    </div>
  </div>
</section>
