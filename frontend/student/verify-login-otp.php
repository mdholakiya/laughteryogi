<div class="auth-card" style="text-align:center">
  <span class="eyebrow" style="justify-content:center">Secure first login</span>
  <h1>Check your email.</h1>
  <p>We sent a 6-digit OTP to <strong><?= htmlspecialchars($masked) ?></strong>. Valid for 10 minutes.</p>
  <?php if ($message): ?><p class="alert error"><?= htmlspecialchars($message) ?></p><?php endif; ?>
  <?php if ($success): ?><p class="alert success"><?= htmlspecialchars($success) ?></p><?php endif; ?>
  <form method="post" style="display:grid;gap:14px">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    <label class="visually-hidden" for="otp">6-digit OTP</label>
    <input class="otp" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
    <button class="btn btn-primary btn-block">Verify &amp; continue →</button>
  </form>
  <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>"><button class="link-button" name="resend" value="1">Resend OTP</button></form>
  <p class="auth-links" style="justify-content:center;gap:18px;flex-wrap:wrap"><a href="verify-login-otp?restart=1&amp;t=<?= urlencode($csrf) ?>">Wrong email? Start again</a><a href="login">Back to login</a></p>
</div>
