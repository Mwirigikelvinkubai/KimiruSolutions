<?php
/**
 * helpers.php — small utilities used across pages.
 */

/** Escape a string for safe HTML output. */
function e($s): string {
  return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirect to a path under APP_BASE (absolute paths are passed through). */
function redirect(string $path): void {
  $abs = str_starts_with($path, '/') ? $path : APP_BASE . '/' . $path;
  header('Location: ' . $abs);
  exit;
}

/** Format a money amount using the configured currency. */
function money($n): string {
  return APP_CURRENCY . ' ' . number_format((float)$n, 2);
}

/** CSRF helpers. */
function csrf_token(): string {
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf'];
}
function csrf_field(): string {
  return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
function csrf_verify(): void {
  $sent = $_POST['_csrf'] ?? '';
  if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
    http_response_code(403);
    exit('Bad CSRF token. Please go back and try again.');
  }
}

/** Flash messages. */
function flash_set(string $type, string $message): void {
  $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
function flash_get(): array {
  $msgs = $_SESSION['flash'] ?? [];
  $_SESSION['flash'] = [];
  return $msgs;
}

function is_post(): bool {
  return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_str(string $key, ?string $default = null): ?string {
  $v = $_POST[$key] ?? $default;
  if ($v === null) return null;
  $v = trim((string)$v);
  return $v === '' ? null : $v;
}
function post_int(string $key): ?int {
  $v = $_POST[$key] ?? null;
  if ($v === null || $v === '') return null;
  return (int)$v;
}

/** Build a URL relative to APP_BASE. */
function url(string $path): string {
  return APP_BASE . '/' . ltrim($path, '/');
}
