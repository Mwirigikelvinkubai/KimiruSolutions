<?php
/**
 * auth.php — login, logout, and "who's signed in?" helpers.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function attempt_login(PDO $db, string $email, string $password): bool {
  $stmt = $db->prepare(
    'SELECT id, password_hash, is_active FROM users WHERE email = :email LIMIT 1'
  );
  $stmt->execute([':email' => $email]);
  $row = $stmt->fetch();
  if (!$row || !$row['is_active']) return false;
  if (!password_verify($password, $row['password_hash'])) return false;

  session_regenerate_id(true);
  $_SESSION['user_id'] = (int)$row['id'];
  return true;
}

function logout(): void {
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
  }
  session_destroy();
}

function current_user(?PDO $db): ?array {
  static $cached = false;
  static $user = null;
  if ($cached) return $user;
  $cached = true;

  if (!$db) { $user = null; return null; }
  $uid = $_SESSION['user_id'] ?? null;
  if (!$uid) { $user = null; return null; }

  $stmt = $db->prepare('SELECT id, email, full_name, role, is_active FROM users WHERE id = :id LIMIT 1');
  $stmt->execute([':id' => $uid]);
  $row = $stmt->fetch();
  if (!$row || !$row['is_active']) {
    logout();
    $user = null;
    return null;
  }
  $user = $row;
  return $user;
}

function require_login(PDO $db): array {
  $u = current_user($db);
  if (!$u) redirect('login.php');
  return $u;
}

function require_role(PDO $db, string $role): array {
  $u = require_login($db);
  if ($u['role'] !== $role) {
    flash_set('error', 'You do not have access to that page.');
    redirect('dashboard.php');
  }
  return $u;
}
