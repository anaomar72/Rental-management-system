<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/form-fields.php';

if ($user = currentUser()) {
    redirect(dashboardPath($user['role']));
}

// "Sign in to request" on a home links here with ?home=5, so we can return to it after login.
if (isset($_GET['home'])) {
    $_SESSION['return_to_home'] = toId($_GET['home']);
}

$username = '';
$errors = [];
$alert = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = postText('username');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';
    $ipAddress = $_SERVER['REMOTE_ADDR'];

    if ($username === '') {
        $errors['username'] = 'Enter your username.';
    }
    if ($password === '') {
        $errors['password'] = 'Enter your password.';
    }

    if (!csrfIsValid()) {
        $alert = 'This page was open for too long. Please try again.';
    } elseif ($errors) {
        $alert = 'Enter your username and password to sign in.';
    } elseif (mb_strlen($username) > 40) {
        $alert = 'The username or password is not correct.';
    } elseif (tooManyAttempts($username, $ipAddress)) {
        $alert = 'Too many wrong attempts. Please wait ' . LOGIN_LOCK_MINUTES . ' minutes and try again.';
    } else {
        $query = db()->prepare('SELECT id, role, password_hash, status FROM users WHERE username = ?');
        $query->execute([$username]);
        $user = $query->fetch();

        // For an unknown username we still check a password against a fake hash. Both cases then
        // take the same time, so nobody can find out which usernames exist.
        $fakeHash = '$2y$10$Ubfk66DrQZzflhv/1mGvOeeEcfu9iatWHeo.naSLCf1Cj39A04xMS';
        $passwordIsCorrect = password_verify($password, $user['password_hash'] ?? $fakeHash);

        if (!$user || !$passwordIsCorrect) {
            recordFailedAttempt($username, $ipAddress);
            $alert = 'The username or password is not correct.';
        } elseif ($user['status'] !== 'active') {
            $alert = 'This account is suspended. Please contact an administrator.';
        } else {
            clearFailedAttempts($username, $ipAddress);
            logIn($user['id']);
            if (isset($_POST['remember'])) {
                rememberUser($user['id']);
            }

            $homeId = $_SESSION['return_to_home'] ?? 0;
            unset($_SESSION['return_to_home']);
            if ($homeId > 0 && $user['role'] === 'tenant') {
                redirect('property.php?id=' . $homeId);
            }
            redirect(dashboardPath($user['role']));
        }
    }
} elseif ($flash = takeFlash()) {
    $flash['type'] === 'success' ? $success = $flash['text'] : $alert = $flash['text'];
}

$pageTitle = 'Sign In';
$usesForms = true;
require __DIR__ . '/includes/head.php';
?>
<div style="display:flex;flex-wrap:wrap;min-height:100vh;background:#FAF9F6"><main style="flex:1 1 440px;min-width:0;padding:36px clamp(20px,4vw,56px);display:flex;flex-direction:column"><a href="<?= url('index.php') ?>" aria-label="EstateFlow home" style="text-decoration:none;align-self:flex-start"><?= logo('#14243A', 32, 20) ?></a>
<div style="margin:auto;width:100%;max-width:410px;padding:48px 0"><h1 style="margin:0;font-family:Manrope,'Segoe UI',sans-serif;font-weight:700;font-size:36px;line-height:1.15;letter-spacing:-.03em;color:#14243A">Welcome back</h1><p style="margin:10px 0 28px;font-size:16px;line-height:1.55;color:#586374">Sign in to see your homes, requests and rentals.</p>
<?= formSuccess($success) ?>
<?= formAlert($alert) ?>
<form method="post" action="<?= url('login.php') ?>" data-check="Enter your username and password to sign in." style="display:flex;flex-direction:column;gap:12px">
<?= csrfField() ?>
<?= textField('username', 'Username', $username, $errors['username'] ?? '', [
    'flex' => '0 0 auto', 'placeholder' => 'Your username', 'message' => 'Enter your username.',
    'rules' => 'required autocomplete="username"',
]) ?>
<?= textField('password', 'Password', '', $errors['password'] ?? '', [
    'flex' => '0 0 auto', 'type' => 'password', 'placeholder' => 'Your password', 'message' => 'Enter your password.',
    'rules' => 'required autocomplete="current-password"',
]) ?>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px"><label style="display:flex;align-items:center;gap:10px;min-height:44px;font-size:14.5px;cursor:pointer"><input type="checkbox" name="remember" value="1"<?= isset($_POST['remember']) ? ' checked' : '' ?> style="width:19px;height:19px;margin:0;accent-color:#347C78">Remember me</label><a class="ln" href="<?= url('forgot-password.php') ?>" style="font-size:14.5px;font-weight:600;text-decoration:none;padding:12px 0">Forgot password?</a></div>
<button type="submit" class="bp" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 18px;border-radius:6px;cursor:pointer;text-decoration:none;white-space:nowrap;background:#14243A;color:#FFFFFF;border:1px solid #14243A;min-height:50px;font:600 15px/1 Inter,sans-serif;margin-top:6px;width:100%"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Signing in">Sign in</span></button>
</form><p style="margin:26px 0 0;font-size:14.5px;color:#586374">New to EstateFlow? <a class="ln" href="<?= url('register.php') ?>" style="font-weight:600;text-decoration:none">Create account</a></p></div></main>
<div class="hm" style="flex:1.25 1 520px;min-width:0;padding:16px 16px 16px 0;display:flex"><img src="<?= asset('images/twin-gables-large.jpg') ?>" alt="Two dark timber gabled houses joined by a glazed link, at dusk" style="display:block;width:100%;height:868px;min-height:100%;object-fit:cover;object-position:60% 50%;border-radius:12px"></div></div>
</body>
</html>
