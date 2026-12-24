<?php
require_once __DIR__ . '/autoload.php';

$__cfg   = require __DIR__ . '/../config/config.php';
$__debug = !empty($__cfg['debug']);
error_reporting(E_ALL);
ini_set('display_errors', $__debug ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e) use ($__debug): void {
    error_log('Uncaught: ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo $__debug
        ? '<pre>' . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>'
        : 'Something went wrong. Please try again later.';
});

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}


$_GET  = array_filter($_GET,  'is_string');
$_POST = array_filter($_POST, 'is_string');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
        http_response_code(403);
        exit('Invalid request.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $msgs = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $msgs;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

const FILTER_KEYS = ['q', 'priority', 'category', 'status', 'tag', 'date_from', 'date_to', 'overdue', 'sort', 'dir'];

function current_filters(): array
{
    if (isset($_GET['reset'])) {
        unset($_SESSION['filters']);
        redirect(strtok($_SERVER['REQUEST_URI'], '?'));
    }
    $fromGet = array_intersect_key($_GET, array_flip(FILTER_KEYS));
    if (!empty($_GET)) {
        $_SESSION['filters'] = $fromGet;     
        return $fromGet;
    }
    return $_SESSION['filters'] ?? [];      
}

function fmt_date(?string $date): string
{
    if (!$date) return '';
    $d = new DateTime($date);
    return $d->format('d.m.Y');
}
