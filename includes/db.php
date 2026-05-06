<?php
/**
 * db.php — opens a single PDO connection to MySQL.
 * Other files do `require_once __DIR__ . '/includes/db.php';` and use $db.
 */
require_once __DIR__ . '/../config.php';

try {
  $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
  $db = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ]);
} catch (PDOException $e) {
  // First run: the database doesn't exist yet — send the user to the installer.
  if (str_contains($e->getMessage(), 'Unknown database') ||
      str_contains($e->getMessage(), '1049')) {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
      header('Location: ' . APP_BASE . '/install.php');
      exit;
    }
    $db = null;  // install.php handles a null $db gracefully
  } else {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database error: ' . htmlspecialchars($e->getMessage()));
  }
}
