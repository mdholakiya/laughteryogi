<form class="auth-card" method="post">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
  <input class="trap" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true">
  <span class="eyebrow">Start your journey</span>
  <h1>Create account.</h1>
  <?php if ($message): ?><p class="alert error"><?= htmlspecialchars($message) ?></p><?php endif; ?>
  <?php if (!empty($checkoutPending)): ?><p class="alert info">Continue your enrollment: create an account, or <a href="login">log in</a> if you already have one. You will go straight to payment after that.</p><?php endif; ?>
  <label>Full name<input name="full_name" autocomplete="name" minlength="2" maxlength="120" data-name value="<?= ly_e($old['full_name']) ?>" required></label>
  <label>Email address<input type="email" name="email" autocomplete="email" maxlength="190" value="<?= ly_e($old['email']) ?>" required></label>
  <label>Phone number<input type="tel" name="phone" autocomplete="tel" value="<?= ly_e($old['phone']) ?>" data-phone required></label>
  <label>Create password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" data-rules required></label>
  <button class="btn btn-primary btn-block">Create account &amp; verify email →</button>
  <div class="auth-links"><a href="login">Already have an account? Log in</a></div>
</form>
