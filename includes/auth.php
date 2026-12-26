<?php
// Who is logged in, and what they are allowed to open.

const REMEMBER_COOKIE = 'estateflow_remember';

// --- Page protection ---

// Returns the logged-in user as an array, or null for a visitor.
// The user is read from the database on every page, so a suspended account stops working at once.
function currentUser(): ?array
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    if (!isset($_SESSION['user_id'])) {
        logInFromRememberCookie();
    }
    if (!isset($_SESSION['user_id'])) {
        return $user = null;
    }

    $query = db()->prepare(
        "SELECT id, role, first_name, last_name, username, email, phone, avatar, password_hash
         FROM users WHERE id = ? AND status = 'active'"
    );
    $query->execute([$_SESSION['user_id']]);
    $user = $query->fetch() ?: null;

    // After a password change, every browser that signed in with the old password is signed out.
    if ($user !== null && passwordMark($user['password_hash']) !== ($_SESSION['password_mark'] ?? '')) {
        $user = null;
    }
    if ($user === null) {
        unset($_SESSION['user_id']);
    } else {
        unset($user['password_hash']);
    }

    return $user;
}

// First line of every private page: $currentUser = requireRole('landlord');
// Visitors go to the sign in page. Users with another role go to their own dashboard.
function requireRole(string ...$allowedRoles): array
{
    $user = currentUser();

    if ($user === null) {
        if (!isset($_SESSION['flash'])) {
            setFlash('error', 'Please sign in to open that page.');
        }
        redirect('login.php');
    }

    if (!in_array($user['role'], $allowedRoles, true)) {
        setFlash('error', 'You do not have access to that page.');
        redirect(dashboardPath($user['role']));
    }

    return $user;
}

function dashboardPath(string $role): string
{
    return $role . '/dashboard.php';
}

// --- Logging in and out ---

// A short fingerprint of the saved password, kept in the session to notice when it changes.
function passwordMark(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

function logIn(int $userId): void
{
    $query = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $query->execute([$userId]);

    // A new session ID stops an attacker from reusing an ID they already know.
    session_regenerate_id(true);
    unset($_SESSION['csrf_token'], $_SESSION['flash']);
    $_SESSION['user_id'] = $userId;
    $_SESSION['password_mark'] = passwordMark($query->fetchColumn());
    $_SESSION['last_activity'] = time();
}

// Ends the session and makes this browser's "Remember me" token useless, even if someone copied the cookie.
function logOut(): void
{
    $parts = rememberCookieParts();
    if ($parts !== null) {
        db()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$parts['selector']]);
    }
    setRememberCookie('', time() - 3600);

    $_SESSION = [];
    session_destroy();
    session_start();   // a new, empty session, only for the message "You are signed out."
}

// --- Limit on wrong passwords ---

function tooManyAttempts(string $username, string $ipAddress): bool
{
    $query = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE username = ? AND ip_address = ? AND attempted_at > NOW() - INTERVAL ? MINUTE'
    );
    $query->execute([$username, $ipAddress, LOGIN_LOCK_MINUTES]);

    return $query->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function recordFailedAttempt(string $username, string $ipAddress): void
{
    db()->prepare('INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)')->execute([$username, $ipAddress]);
    db()->exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
}

function clearFailedAttempts(string $username, string $ipAddress): void
{
    db()->prepare('DELETE FROM login_attempts WHERE username = ? AND ip_address = ?')->execute([$username, $ipAddress]);
}

// --- Remember me ---
// The cookie holds "selector:token". The database holds the selector and only a hash of the token,
// so a stolen copy of the database cannot be used to log in.

function rememberUser(int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $token = bin2hex(random_bytes(32));
    $expires = time() + REMEMBER_DAYS * 86400;

    db()->exec('DELETE FROM remember_tokens WHERE expires_at < NOW()');
    db()->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $selector, hash('sha256', $token), date('Y-m-d H:i:s', $expires)]);

    setRememberCookie($selector . ':' . $token, $expires);
}

function logInFromRememberCookie(): void
{
    $parts = rememberCookieParts();
    if ($parts === null) {
        return;
    }

    $query = db()->prepare(
        "SELECT t.user_id, t.token_hash
         FROM remember_tokens t
         JOIN users u ON u.id = t.user_id AND u.status = 'active'
         WHERE t.selector = ? AND t.expires_at > NOW()"
    );
    $query->execute([$parts['selector']]);
    $row = $query->fetch();

    if ($row && hash_equals($row['token_hash'], hash('sha256', $parts['token']))) {
        // Pages that were already open in this browser keep working after the automatic sign in.
        $csrfToken = csrfToken();
        logIn($row['user_id']);
        $_SESSION['csrf_token'] = $csrfToken;
    }
}

function rememberCookieParts(): ?array
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($cookie) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/D', $cookie, $match)) {
        return null;
    }

    return ['selector' => $match[1], 'token' => $match[2]];
}

function setRememberCookie(string $value, int $expires): void
{
    setcookie(REMEMBER_COOKIE, $value, [
        'expires'  => $expires,
        'path'     => BASE_URL . '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
