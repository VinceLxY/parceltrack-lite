<?php
/**
 * ParcelTrack Lite - shared bootstrap (group responsibility)
 *
 * Loaded at the top of every entry page. Provides:
 *  - configuration loaded OUTSIDE source code (P4)
 *  - PDO database connection with real prepared statements
 *  - safe error handling: generic message to users, details to log only (P4)
 *  - hardened session cookies, idle timeout, disabled accounts logged out at once (P1)
 *  - helpers for output encoding, CSRF, access control and audit logging (P1, P5)
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// 1. Error handling (P4): never show technical details to users
// ---------------------------------------------------------------------
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

define('APP_ROOT', dirname(__DIR__));
define('APP_LOADED', true);

function app_log(string $message): void
{
    $file = APP_ROOT . '/logs/app.log';
    @file_put_contents($file, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}

set_exception_handler(function (Throwable $e) {
    app_log(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<p style="font-family:sans-serif;padding:2rem">Sorry, something went wrong. Please try again later.</p>';
    exit;
});

set_error_handler(function (int $no, string $str, string $file, int $line) {
    if (!(error_reporting() & $no)) {
        return false; // suppressed with @
    }
    throw new ErrorException($str, 0, $no, $file, $line);
});

// ---------------------------------------------------------------------
// 2. Configuration (P4): credentials are NOT written in source code.
//    Order: environment variables PT_*, then config.local.php (git-ignored).
// ---------------------------------------------------------------------
function config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = [];
        $local = APP_ROOT . '/config.local.php';
        if (is_file($local)) {
            // Discard any stray output from the config file (e.g. an invisible UTF-8 BOM
            // added by Notepad), which would otherwise corrupt downloads such as photos.
            ob_start();
            $cfg = require $local;
            ob_end_clean();
        }
    }
    $env = getenv('PT_' . strtoupper($key));
    if ($env !== false && $env !== '') {
        return $env;
    }
    return $cfg[$key] ?? $default;
}

// ---------------------------------------------------------------------
// 3. Database (PDO, exceptions on, emulated prepares OFF)
// ---------------------------------------------------------------------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = config('db_dsn', 'mysql:host=localhost;dbname=parceltrack_db;charset=utf8mb4');
        $pdo = new PDO($dsn, config('db_user', ''), config('db_pass', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ---------------------------------------------------------------------
// 4. Session hardening
// ---------------------------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('PTSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,       // JavaScript cannot read the cookie (limits XSS impact)
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function end_session(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    session_destroy();
}

const SESSION_IDLE_SECONDS = 1800; // 30 minutes
if (isset($_SESSION['user_id'])) {
    if (time() - ($_SESSION['last_seen'] ?? 0) > SESSION_IDLE_SECONDS) {
        end_session();
        header('Location: login.php?timeout=1');
        exit;
    }
    // P1: an account disabled by the Admin (e.g. a rider who left) loses access immediately,
    // even if they are still logged in. The role is also re-read so a stale session cannot keep it.
    $chk = db()->prepare('SELECT role, status, must_change_password FROM users WHERE id = ?');
    $chk->execute([(int)$_SESSION['user_id']]);
    $u = $chk->fetch();
    if (!$u || $u['status'] !== 'active') {
        end_session();
        header('Location: login.php?disabled=1');
        exit;
    }
    $_SESSION['role'] = $u['role'];
    $_SESSION['must_change_password'] = (int)$u['must_change_password'] === 1;
    $_SESSION['last_seen'] = time();
}

// Basic security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// ---------------------------------------------------------------------
// 5. Helpers
// ---------------------------------------------------------------------

/** Output encoding against XSS - use for EVERY value printed into HTML. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

/** P5: audit log. Never pass passwords or full addresses into $detail. */
function audit(string $event, ?int $userId = null, ?string $detail = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO audit_log (user_id, event, detail, ip_address, created_at) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $event, $detail !== null ? substr($detail, 0, 255) : null, client_ip(), now()]);
}

/** CSRF protection for every POST form. */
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

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Invalid request. Please reload the page and try again.');
    }
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/** P1: server-side checks - hiding a menu item is not enough. */
function require_login(): void
{
    if (current_user_id() === null) {
        header('Location: login.php');
        exit;
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(current_role(), $roles, true)) {
        audit('ACCESS_DENIED', current_user_id(), 'page=' . ($_GET['page'] ?? basename($_SERVER['SCRIPT_NAME'])));
        http_response_code(403);
        echo '<div class="alert alert-danger">403 - You are not allowed to access this page.</div>';
        exit;
    }
}

function flash(?string $msg = null, string $type = 'success'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** P2: shared password rule (min. 10 characters, not the same as the e-mail). */
const MIN_PASSWORD_LENGTH = 10;
function password_problem(string $password, string $email = ''): ?string
{
    if (strlen($password) < MIN_PASSWORD_LENGTH) {
        return 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters (policy P2).';
    }
    if (strlen($password) > 72) {
        return 'Password must be at most 72 characters.';           // bcrypt limit
    }
    if ($email !== '' && strcasecmp($password, $email) === 0) {
        return 'Password must not be the same as the email address.';
    }
    return null;
}

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/** Proof-of-delivery photos are stored OUTSIDE the web root (M3). */
function upload_dir(): string
{
    $dir = rtrim((string)config('upload_dir', dirname(APP_ROOT, 2) . '/parceltrack_uploads'), '/\\');
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir;
}

const PARCEL_STATUSES = ['Registered', 'Assigned', 'Out for Delivery', 'Delivered', 'Failed'];

function status_badge(string $status): string
{
    $colors = ['Registered' => 'secondary', 'Assigned' => 'info', 'Out for Delivery' => 'warning',
               'Delivered' => 'success', 'Failed' => 'danger'];
    return '<span class="badge status-badge badge-' . ($colors[$status] ?? 'light') . '">' . e($status) . '</span>';
}
