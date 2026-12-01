<?php
$err = fn(string $k) => isset($errors[$k]) ? '<p class="field-error" id="' . e($k) . '-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn(string $k) => isset($errors[$k]) ? 'aria-invalid="true" aria-describedby="' . e($k) . '-error"' : '';
?>
<section class="wrap page narrow">
  <h1>Create an account</h1>
  <form method="post" class="stack form-card" novalidate>
    <?= csrf_field() ?>
    <label for="full_name">Full name</label>
    <input id="full_name" name="full_name" autocomplete="name" required maxlength="100" value="<?= e($values['full_name']) ?>" <?= $inv('full_name') ?>>
    <?= $err('full_name') ?>
    <label for="email">AUN email</label>
    <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($values['email']) ?>" <?= $inv('email') ?>>
    <?= $err('email') ?>
    <label for="password">Password</label>
    <p class="hint">At least 8 characters with letters and numbers.</p>
    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" <?= $inv('password') ?>>
    <?= $err('password') ?>
    <label for="password_confirm">Confirm password</label>
    <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required <?= $inv('password_confirm') ?>>
    <?= $err('password_confirm') ?>
    <button type="submit" class="button button-red">Create account</button>
  </form>
  <p>Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
</section>
