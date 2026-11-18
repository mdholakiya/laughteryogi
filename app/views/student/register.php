<form class="auth-card" method="post">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
  <input class="trap" name="website_url" tabindex="-1" autocomplete="off" aria-hidden="true">
  <span class="eyebrow">Start your journey</span>
  <h1>Create account.</h1>
  <?php if ($message): ?><p class="alert error"><?= htmlspecialchars($message) ?></p><?php endif; ?>
  <label>Full name<input name="full_name" autocomplete="name" maxlength="120" required></label>
  <label>Email address<input type="email" name="email" autocomplete="email" maxlength="190" required></label>
  <label>Phone number<input name="phone" autocomplete="tel" inputmode="tel" maxlength="20" placeholder="98765 43210" required></label>
  <label>Create password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
  <p style="font-size:var(--text-xs)">Use 8–72 characters with at least one letter and one number.</p>
  <button class="btn btn-primary btn-block">Create account &amp; verify email →</button>
  <div class="auth-links"><a href="login.php">Already have an account? Log in</a></div>
</form>
