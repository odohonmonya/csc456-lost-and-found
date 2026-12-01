<section class="wrap page narrow">
  <h1>Sign in</h1>
  <?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="stack form-card" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label for="email">AUN email</label>
    <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button type="submit" class="button button-red">Sign in</button>
  </form>
  <p>New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</section>
