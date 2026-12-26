<?php
// Starts the session: PHP's way of remembering a visitor from page to page.

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', '3600');   // when PHP may clean up old session files; expiry itself is below

session_name('estateflow_session');
session_set_cookie_params([
    'lifetime' => 0,                 // ends when the browser closes
    'path'     => BASE_URL . '/',    // only sent to this project
    'secure'   => $isHttps,
    'httponly' => true,              // JavaScript cannot read it
    'samesite' => 'Lax',             // other websites cannot send forms with it
]);
session_start();

// Automatic expiry: forget the user after SESSION_MINUTES without activity.
if (isset($_SESSION['user_id'])) {
    $idleSeconds = time() - ($_SESSION['last_activity'] ?? 0);

    if ($idleSeconds > SESSION_MINUTES * 60) {
        // The security code of open pages is kept, so someone with "Remember me" can still use them.
        $_SESSION = array_intersect_key($_SESSION, ['csrf_token' => true]);
        session_regenerate_id(true);
        setFlash('error', 'You were signed out because you were inactive. Please sign in again.');
    } else {
        $_SESSION['last_activity'] = time();
    }
}

// --- One-time messages, shown on the next page and then removed ---

// $type is 'success' or 'error'.
function setFlash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function takeFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

// --- CSRF protection: proves a form was sent from our own pages ---

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

// Put this inside every form that uses method="post".
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function csrfIsValid(): bool
{
    // A form sends it as a field. Our jQuery requests send it as a header.
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    return is_string($sent) && hash_equals(csrfToken(), $sent);
}

// The browser itself writes the "Origin" of a form, and another website cannot change it.
// Only Logout uses this, because it must also work from a page that was open for a long time.
function sentFromOurSite(): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    return in_array($origin, ['http://' . $_SERVER['HTTP_HOST'], 'https://' . $_SERVER['HTTP_HOST']], true);
}
