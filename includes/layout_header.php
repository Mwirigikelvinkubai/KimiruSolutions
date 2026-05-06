<?php
$page_title = $page_title ?? SITE_NAME;
$current_nav = $current_nav ?? '';
$user_for_nav = $user_for_nav ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> · <?= e(SITE_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(url('style.css')) ?>">
</head>
<body>
<header class="topbar">
  <div class="topbar__brand"><a href="<?= e(url('dashboard.php')) ?>"><?= e(SITE_NAME) ?></a></div>
  <?php if ($user_for_nav): ?>
  <nav class="topbar__nav">
    <a href="<?= e(url('dashboard.php')) ?>" class="<?= $current_nav==='dashboard'?'active':'' ?>">Dashboard</a>
    <a href="<?= e(url('log.php')) ?>"       class="<?= $current_nav==='log'?'active':'' ?>">Log work</a>
    <a href="<?= e(url('logs.php')) ?>"      class="<?= $current_nav==='logs'?'active':'' ?>">Logs</a>
    <?php if ($user_for_nav['role'] === 'admin'): ?>
      <a href="<?= e(url('clients.php')) ?>"  class="<?= $current_nav==='clients'?'active':'' ?>">Clients</a>
      <a href="<?= e(url('services.php')) ?>" class="<?= $current_nav==='services'?'active':'' ?>">Services</a>
    <?php endif; ?>
    <span class="topbar__user"><?= e($user_for_nav['full_name']) ?> · <a href="<?= e(url('logout.php')) ?>">Sign out</a></span>
  </nav>
  <?php endif; ?>
</header>
<main class="container">
<?php foreach (flash_get() as $f): ?>
  <div class="flash flash--<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
