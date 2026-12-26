<?php
// Checking and managing user accounts. Used by register.php and by the admin pages.
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/locations.php';
require_once __DIR__ . '/notifications.php';

// Checks the details of an account. $userId is the account being edited, or 0 for a new one.
function userErrors(array $values, int $userId = 0): array
{
    $errors = [];

    if ($values['first_name'] === '' || mb_strlen($values['first_name']) > 60) {
        $errors['first_name'] = 'Enter a first name.';
    }
    if ($values['last_name'] === '' || mb_strlen($values['last_name']) > 60) {
        $errors['last_name'] = 'Enter a last name.';
    }
    if (!preg_match('/^[A-Za-z0-9_.]{3,40}$/D', $values['username'])) {
        $errors['username'] = 'Use at least 3 letters, numbers or dots.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190) {
        $errors['email'] = 'Enter a full email, such as name@example.com.';
    }
    if (normalPhone($values['phone']) === null) {
        $errors['phone'] = 'Enter a phone number, such as +252 61 234 5678.';
    }

    // Usernames and emails can only be used once.
    foreach (['username' => 'That username is taken. Try another one.', 'email' => 'That email already has an account.'] as $column => $message) {
        if (!isset($errors[$column])) {
            $query = db()->prepare("SELECT 1 FROM users WHERE $column = ? AND id <> ?");
            $query->execute([$values[$column], $userId]);
            if ($query->fetch()) {
                $errors[$column] = $message;
            }
        }
    }

    return $errors;
}

// Writes a phone number in one way: 061 234 5678, 612345678 and 00252 61 234 5678 all become +252612345678.
// Numbers of other countries must start with + and their country code. Returns null if it is not a phone number.
function normalPhone(string $phone): ?string
{
    if (!preg_match('/^\+?[\d ()-]{6,30}$/D', $phone)) {
        return null;
    }
    $number = preg_replace(['/[ ()-]/', '/^00/'], ['', '+'], $phone);

    // A Somali number. A mobile number has 9 digits after the country code, and a landline has fewer.
    if (preg_match('/^(?:\+?2520?|0)([1-9]\d{5,8})$/D', $number, $match) || preg_match('/^([679]\d{8})$/D', $number, $match)) {
        return '+252' . $match[1];
    }

    return preg_match('/^\+(?!252)[1-9]\d{7,14}$/D', $number) ? $number : null;
}

// Checks the boxes "password" and "password_again" of a sent form.
function passwordErrors(): array
{
    $errors = [];
    $password = rawPassword();

    if (mb_strlen($password) < 8 || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Use 8 or more characters, with a number.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Use 72 characters or fewer.';
    }
    if ($password === '' || $password !== ($_POST['password_again'] ?? '')) {
        $errors['password_again'] = 'The two passwords do not match.';
    }

    return $errors;
}

// The password exactly as typed. Unlike other fields, spaces are kept.
function rawPassword(): string
{
    $password = $_POST['password'] ?? '';

    return is_string($password) ? $password : '';
}

function findUser(int $userId): ?array
{
    $query = db()->prepare(
        'SELECT u.*, (SELECT COUNT(*) FROM properties p WHERE p.landlord_id = u.id) AS property_count,
                (SELECT COUNT(*) FROM rental_requests r WHERE r.tenant_id = u.id) AS request_count
         FROM users u WHERE u.id = ?'
    );
    $query->execute([$userId]);

    return $query->fetch() ?: null;
}

// Signs a user out of every browser that used "Remember me".
function forgetDevices(int $userId): void
{
    db()->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
}

// The user's open sessions end too, because currentUser() notices that the password changed.
function resetPassword(array $user, string $password): void
{
    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    db()->prepare('DELETE FROM login_attempts WHERE username = ?')->execute([$user['username']]);
    forgetDevices($user['id']);
    db()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);
}

// --- Forgotten passwords ---
// 1. The person asks for help. 2. An admin checks who it is and creates a code. 3. The person uses the
// code to choose a new password. The admin never knows the password, and only a hash of the code is saved.

// Says nothing about the result, because the page must not reveal which usernames exist.
function askForPasswordReset(string $username): void
{
    $query = db()->prepare("SELECT id, first_name, last_name, username FROM users WHERE username = ? AND status = 'active'");
    $query->execute([$username]);
    $user = $query->fetch();
    if (!$user) {
        return;
    }

    // One open request for each account. An old code that no longer works makes room for a new request.
    db()->prepare('DELETE FROM password_resets WHERE user_id = ? AND (code_expires_at < NOW() OR failed_attempts >= ?)')
        ->execute([$user['id'], RESET_MAX_ATTEMPTS]);
    $insert = db()->prepare('INSERT INTO password_resets (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id');
    $insert->execute([$user['id']]);
    if ($insert->rowCount() === 1) {
        notifyAdmins('Password reset requested', $user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['username'] . ') forgot the password', 'admin/user-form.php?id=' . $user['id']);
    }
}

// Creates a code such as K7QM-2XRD-9HTB and returns it. It is shown once and cannot be looked up later.
function createResetCode(int $userId): string
{
    $letters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';   // without I, L, O, 0 and 1, which look alike
    $code = '';
    for ($i = 0; $i < 12; $i++) {
        $code .= $letters[random_int(0, strlen($letters) - 1)];
    }

    db()->prepare(
        'INSERT INTO password_resets (user_id, code_hash, code_expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)
         ON DUPLICATE KEY UPDATE code_hash = VALUES(code_hash), code_expires_at = VALUES(code_expires_at), failed_attempts = 0'
    )->execute([$userId, password_hash($code, PASSWORD_DEFAULT), RESET_CODE_MINUTES]);

    return implode('-', str_split($code, 4));
}

// Changes the password if the code is right. Returns false if it is wrong, too old or already used.
function useResetCode(string $username, string $code, string $newPassword): bool
{
    $code = preg_replace('/[^A-Z0-9]/', '', strtoupper($code));

    db()->beginTransaction();
    try {
        // Locked, so two tries at the same moment are both counted and a code works only once.
        $query = db()->prepare(
            "SELECT u.id, u.username, r.code_hash FROM password_resets r JOIN users u ON u.id = r.user_id
             WHERE u.username = ? AND u.status = 'active' AND r.code_expires_at > NOW() AND r.failed_attempts < ? FOR UPDATE"
        );
        $query->execute([$username, RESET_MAX_ATTEMPTS]);
        $user = $query->fetch();

        // Without a code we check a fake one, so both cases take the same time.
        $fakeHash = '$2y$10$Ubfk66DrQZzflhv/1mGvOeeEcfu9iatWHeo.naSLCf1Cj39A04xMS';
        $isRight = password_verify($code, $user['code_hash'] ?? $fakeHash) && $user;

        if ($isRight) {
            resetPassword($user, $newPassword);   // also signs out every browser and deletes the code
            notify($user['id'], 'Password changed', 'Your password was changed with a reset code', 'account/settings.php');
        } elseif ($user) {
            db()->prepare('UPDATE password_resets SET failed_attempts = failed_attempts + 1 WHERE user_id = ?')->execute([$user['id']]);
        }
        db()->commit();

        return $isRight;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

// Suspends or reactivates an account. Returns a message if it is not allowed, or ''.
function setUserStatus(int $userId, string $status, int $adminId): string
{
    if ($userId === $adminId) {
        return 'You cannot suspend your own account.';
    }
    if (findUser($userId) === null) {
        return 'That user was not found.';
    }

    db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $userId]);
    if ($status === 'suspended') {
        forgetDevices($userId);
    }

    return '';
}

// Deletes an account that was never used for a property or a request. Others can only be suspended,
// because the rental records must stay complete.
function deleteUser(int $userId, int $adminId): string
{
    $user = findUser($userId);
    $problem = match (true) {
        $userId === $adminId   => 'You cannot delete your own account.',
        $user === null         => 'That user was not found.',
        $user['property_count'] > 0 || $user['request_count'] > 0
                               => $user['first_name'] . ' ' . $user['last_name'] . ' has rental records, so the account can only be suspended.',
        default                => '',
    };
    if ($problem !== '') {
        return $problem;
    }

    // The checks are repeated inside DELETE, in case the user added something a moment ago.
    $delete = db()->prepare(
        'DELETE FROM users WHERE id = ? AND NOT EXISTS (SELECT 1 FROM properties WHERE landlord_id = ?)
         AND NOT EXISTS (SELECT 1 FROM rental_requests WHERE tenant_id = ?)'
    );
    $delete->execute([$userId, $userId, $userId]);
    if ($delete->rowCount() === 0) {
        return 'That account is in use, so it can only be suspended.';
    }
    if ($user['avatar'] !== null) {
        deletePicture($user['avatar']);
    }

    return '';
}
