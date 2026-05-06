<?php
/**
 * index.php — entry point.
 * If the database isn't installed yet, redirect to install.php.
 * Otherwise route to dashboard / login.
 */
require_once __DIR__ . '/includes/auth.php';

// db.php redirects to install.php when DB is missing. If we got here, the DB exists.
// Now check whether the schema is set up by looking for the users table.
try {
  $db->query('SELECT 1 FROM users LIMIT 1');
} catch (PDOException $e) {
  if (str_contains($e->getMessage(), 'users')) {
    header('Location: ' . APP_BASE . '/install.php');
    exit;
  }
  throw $e;
}

$u = current_user($db);
redirect($u ? 'dashboard.php' : 'login.php');
