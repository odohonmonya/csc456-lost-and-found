<?php
$nav = $nav ?? '';
$flash = flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | AUN Lost &amp; Found</title>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="app-base" content="<?= e(BASE_URL) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600&family=Libre+Franklin:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="wrap header-row">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <span class="brand-mark" aria-hidden="true">AUN</span>
      <span class="brand-name">Lost &amp; Found</span>
    </a>
    <nav class="site-nav" aria-label="Main">
      <a href="<?= e(url('index.php')) ?>" <?= $nav === 'browse' ? 'aria-current="page"' : '' ?>>Browse</a>
      <a href="<?= e(url('history.php')) ?>" <?= $nav === 'history' ? 'aria-current="page"' : '' ?>>Returned</a>
      <a href="<?= e(url('report.php')) ?>" <?= $nav === 'report' ? 'aria-current="page"' : '' ?>>Report an item</a>
      <?php if ($user): ?>
        <a href="<?= e(url('my.php')) ?>" <?= $nav === 'my' ? 'aria-current="page"' : '' ?>>My activity</a>
        <?php if (is_admin($user)): ?>
          <a href="<?= e(url('admin.php')) ?>" <?= $nav === 'admin' ? 'aria-current="page"' : '' ?>>Review claims</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('logout.php')) ?>" class="nav-form">
          <?= csrf_field() ?>
          <button type="submit" class="nav-button">Sign out</button>
        </form>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>" class="nav-cta" <?= $nav === 'login' ? 'aria-current="page"' : '' ?>>Sign in</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if ($flash): ?>
  <div class="wrap"><p class="flash flash-<?= e($flash['kind']) ?>" role="status"><?= e($flash['message']) ?></p></div>
<?php endif; ?>
<main id="main">
