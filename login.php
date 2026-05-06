<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user($db)) redirect('dashboard.php');

$email = '';
$error = null;

if (is_post()) {
  csrf_verify();
  $email = post_str('email') ?? '';
  $password = $_POST['password'] ?? '';
  if ($email === '' || $password === '') {
    $error = 'Please enter your email and password.';
  } elseif (attempt_login($db, $email, $password)) {
    redirect('dashboard.php');
  } else {
    $error = 'Email or password is incorrect.';
  }
}

$page_title = 'Sign in';
include __DIR__ . '/includes/layout_header.php';
?>

<div class="login-page">
  <div class="card">
    <h1>Sign in</h1>
    <?php if ($error): ?><div class="flash flash--error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('login.php')) ?>" class="stack">
      <?= csrf_field() ?>
      <div>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" required>
      </div>
      <div>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn--block">Sign in</button>
    </form>
  </div>
  <p class="small muted right">
    Don't have an account? Ask your administrator to create one.
  </p>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
