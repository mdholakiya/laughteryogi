<form class="auth-card" method="post">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
  <span class="eyebrow">Student space</span>
  <h1><?= $checkoutPending ? 'Continue your enrollment' : 'Welcome back.' ?></h1>
  <?php if ($checkoutPending): ?><p>Please log in or create your student account before payment.</p><?php endif; ?>
  <?php if ($paymentVerified): ?><p class="alert success">Payment verified. Log in to activate access.</p><?php endif; ?>
  <?php if (($_GET['reset'] ?? '') === 'success'): ?><p class="alert success">Password changed. Please log in with your new password.</p><?php endif; ?>
  <?php if (isset($_GET['signed_out'])): ?><p class="alert info">Your password was changed, so you were signed out on this device. Please log in again.</p><?php endif; ?>
  <?php if ($message): ?><p class="alert error"><?= htmlspecialchars($message) ?></p><?php endif; ?>
  <label>Email address<input type="email" name="email" autocomplete="username" value="<?= ly_e($oldEmail) ?>" required></label>
  <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
  <button class="btn btn-primary btn-block">Log in →</button>
  <div class="auth-links"><a href="forgot-password">Forgot password?</a><a href="register">Create account</a></div>
</form>
