<?php
/**
 * config/auth.php
 * Shared helpers for the organizer area:
 *   - start_secure_session()  starts a safe session
 *   - require_login()         protects a page (put it at the top of every admin page)
 *   - csrf_token() / csrf_check()  protect forms against forged requests
 *   - h()                     escapes text before printing it
 */

const ADMIN_IDLE_TIMEOUT = 1800; // log out after 30 minutes without activity

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('cybermind_admin');          // separate from the visitors' session
    session_set_cookie_params([
        'lifetime' => 0,                      // cookie dies when the browser closes
        'path'     => '/',
        'httponly' => true,                   // JavaScript cannot read the cookie
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

function require_login(): void
{
    start_secure_session();

    // Never keep admin pages in the browser cache (Back button after logout)
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');

    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }

    if (time() - (int) ($_SESSION['last_activity'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check($token): bool
{
    return isset($_SESSION['csrf'])
        && is_string($token)
        && hash_equals($_SESSION['csrf'], $token);
}

if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
