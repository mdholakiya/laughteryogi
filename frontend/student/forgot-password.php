<div class="auth-card">
  <span class="eyebrow">Password help</span>
  <h1>Reset password.</h1>
  <?php if ($message): ?><p class="alert <?= $success ? 'success' : 'error' ?>"><?= htmlspecialchars($message) ?></p><?php endif; ?>
  <?php if (!$showReset): ?>
  <form method="post" style="display:grid;gap:14px">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    <label>Registered email<input type="email" name="email" autocomplete="email" maxlength="190" required></label>
    <button class="btn btn-primary btn-block" name="send_otp">Send OTP →</button>
  </form>
  <?php else: ?>
  <?php if ($maskedEmail): ?><p>We sent a 6-digit code to <strong><?= htmlspecialchars($maskedEmail) ?></strong>. It is valid for 10 minutes.</p><?php endif; ?>
  <form method="post" style="display:grid;gap:14px">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    <label>6-digit OTP<input class="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
    <label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" data-rules required></label>
    <button class="btn btn-primary btn-block" name="reset_password">Change password →</button>
  </form>
  <form method="post" class="auth-links" style="align-items:center">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
    <button class="link-button" name="resend_otp" value="1" id="resendOtp" data-wait="<?= (int)$resendWait ?>"<?= $resendWait > 0 ? ' disabled' : '' ?>>Resend OTP<?= $resendWait > 0 ? ' in '.(int)$resendWait.'s' : '' ?></button>
    <button class="link-button" name="change_email" value="1" formnovalidate>Use a different email</button>
  </form>
  <script>(function(){var b=document.getElementById('resendOtp'),w=+b.getAttribute('data-wait');if(w<=0)return;var t=setInterval(function(){w--;if(w<=0){clearInterval(t);b.disabled=false;b.textContent='Resend OTP';}else b.textContent='Resend OTP in '+w+'s';},1000);})();</script>
  <?php endif; ?>
  <div class="auth-links"><a href="login">Back to login</a></div>
</div>
