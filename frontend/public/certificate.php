<section class="page-hero">
  <span class="eyebrow">Certificates</span>
  <h1>Verify a certificate.</h1>
  <p>Enter the certificate ID printed at the bottom of a Laughter Yogi certificate, for example LY-1A2B3C4D.</p>
  <form method="get" action="certificate" style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:24px">
    <input type="text" name="id" value="<?= ly_e($code) ?>" placeholder="LY-XXXXXXXX" maxlength="11" required aria-label="Certificate ID" style="padding:13px 16px;border:1px solid #e1e4cf;border-radius:10px;font-size:1rem;min-width:220px;text-transform:uppercase">
    <button class="btn btn-primary" type="submit">Check →</button>
  </form>
  <?php if ($code !== ''): ?>
    <?php if ($cert): ?>
      <div style="max-width:560px;margin:28px auto 0;padding:22px 24px;border-radius:16px;background:#dcefdc;text-align:left">
        <p style="margin:0 0 8px;font-weight:800;color:#1f5e23">✓ This certificate is genuine.</p>
        <p style="margin:0"><strong><?= ly_e($cert['full_name']) ?></strong> completed <strong><?= ly_e($cert['title']) ?></strong> on <?= ly_e(date('d F Y', strtotime((string)$cert['issued_at']))) ?>.</p>
        <p style="margin:8px 0 0;font-size:.9rem">Certificate ID: <?= ly_e($cert['certificate_code']) ?></p>
      </div>
    <?php else: ?>
      <div style="max-width:560px;margin:28px auto 0;padding:22px 24px;border-radius:16px;background:#fbe6e3;text-align:left">
        <p style="margin:0;font-weight:800;color:#a8322a">No certificate found with ID <?= ly_e($code) ?>.</p>
        <p style="margin:8px 0 0">Please check the ID and try again. It looks like LY- followed by 8 letters or numbers.</p>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
