<?php
/**
 * config.php — Kimiru Solutions configuration.
 *
 * The defaults below are the standard XAMPP MySQL setup:
 *   - host: localhost
 *   - user: root
 *   - password: (empty)
 *
 * If you change your XAMPP root password, update DB_PASS below.
 */

// ---- Database --------------------------------------------------------------
define('DB_HOST',  '127.0.0.1');
define('DB_NAME',  'kimiru');     // the installer will create this if missing
define('DB_USER',  'root');
define('DB_PASS',  '');           // XAMPP default: empty
define('DB_CHARSET', 'utf8mb4');

// ---- App -------------------------------------------------------------------
define('SITE_NAME',     'Kimiru Solutions');
define('APP_TIMEZONE',  'Africa/Nairobi');
define('APP_CURRENCY',  'KES');

// Random string used to protect cookies/sessions. Change this in production.
define('APP_SECRET', 'replace-with-a-long-random-string-in-production-please');

// Where the app lives, relative to the web root. Used by includes that build
// links. With a folder name of "KimiruSolution" inside htdocs, this stays as is.
define('APP_BASE',   '/KimiruSolution');

// ---- Boilerplate -----------------------------------------------------------
date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');

// While you're developing locally, flip this to 1 to see PHP errors in the browser.
ini_set('display_errors', '1');
ini_set('log_errors', '1');
error_reporting(E_ALL);

session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',
  'secure'   => isset($_SERVER['HTTPS']),
  'httponly' => true,
  'samesite' => 'Lax',
]);
session_name('kimiru_session');
session_start();
