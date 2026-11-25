<section class="page-hero">
  <span class="eyebrow">The wellness journal</span>
  <h1>Gentle ideas for a happier, healthier life.</h1>
  <p>Thoughtful reads on laughter, breathwork, mindfulness and living well.</p>
</section>

<section class="section" style="padding-top:0">
  <?php if (!$articles): ?>
  <p class="shell" style="text-align:center;color:var(--muted,#666)">New articles coming soon.</p>
  <?php else: ?>
  <div class="shell grid-3">
    <?php foreach ($articles as $i => $article): ?>
    <a class="post reveal" href="blog-details?id=<?= $i + 1 ?>">
      <img src="images/<?= $article[0] ?>" alt="<?= htmlspecialchars($article[1]) ?>" loading="lazy">
      <div class="post-body">
        <span class="pill">Wellness</span>
        <h2><?= htmlspecialchars($article[1]) ?></h2>
        <p><?= htmlspecialchars($article[2]) ?></p>
        <span class="more">Read article →</span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
