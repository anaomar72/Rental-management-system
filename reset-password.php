<?php
// Step 2 of a forgotten password: use the code from the administrator to choose a new password.
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/form-fields.php';
require __DIR__ . '/includes/users.php';

if ($user = currentUser()) {
    redirect(dashboardPath($user['role']));
}

$username = '';
$errors = [];
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = postText('username');
    $errors = passwordErrors();
    if ($username === '' || mb_strlen($username) > 40) {
        $errors['username'] = 'Enter your username.';
    }
    if (postText('code') === '') {
        $errors['code'] = 'Enter the code from the administrator.';
    }

    if (!csrfIsValid()) {
        $alert = 'This page was open for too long. Please try again.';
    } elseif (!$errors) {
        if (useResetCode($username, postText('code'), rawPassword())) {
            setFlash('success', 'Your password was changed. You can sign in now.');
            redirect('login.php');
        }
        // One message for every problem, so it does not reveal which part was wrong.
        $alert = 'The username or code is not correct, or the code no longer works. After ' . RESET_MAX_ATTEMPTS . ' wrong tries you need a new code.';
    }
}

$pageTitle = 'Choose a New Password';
$usesForms = true;
require __DIR__ . '/includes/head.php';
?>
<div style="display:flex;flex-wrap:wrap;min-height:100vh;background:#FAF9F6"><main style="flex:1 1 440px;min-width:0;padding:36px clamp(20px,4vw,56px);display:flex;flex-direction:column"><a href="<?= url('index.php') ?>" aria-label="EstateFlow home" style="text-decoration:none;align-self:flex-start"><?= logo('#14243A', 32, 20) ?></a>
<div style="margin:auto;width:100%;max-width:410px;padding:48px 0"><h1 style="margin:0;font-family:Manrope,'Segoe UI',sans-serif;font-weight:700;font-size:36px;line-height:1.15;letter-spacing:-.03em;color:#14243A">Choose a new password</h1><p style="margin:10px 0 28px;font-size:16px;line-height:1.55;color:#586374">Use the reset code that the administrator gave you. It works once, for <?= RESET_CODE_MINUTES ?> minutes.</p>
<?= formAlert($alert) ?>
<form method="post" data-check="" style="display:flex;flex-direction:column;gap:12px">
<?= csrfField() ?>
<?= textField('username', 'Username', $username, $errors['username'] ?? '', [
    'flex' => '0 0 auto', 'placeholder' => 'Your username', 'message' => 'Enter your username.',
    'rules' => 'required maxlength="40" autocomplete="username"',
]) ?>
<?= textField('code', 'Reset code', '', $errors['code'] ?? '', [
    'flex' => '0 0 auto', 'placeholder' => 'XXXX-XXXX-XXXX', 'message' => 'Enter the code from the administrator.',
    'rules' => 'required maxlength="20" autocomplete="one-time-code"',
]) ?>
<?= textField('password', 'New password', '', $errors['password'] ?? '', [
    'flex' => '0 0 auto', 'type' => 'password', 'placeholder' => 'At least 8 characters', 'hint' => 'At least 8 characters, with a number',
    'message' => 'Use 8 or more characters, with a number.', 'rules' => 'required maxlength="72" pattern="(?=.*\d).{8,}" autocomplete="new-password"',
]) ?>
<?= textField('password_again', 'Confirm password', '', $errors['password_again'] ?? '', [
    'flex' => '0 0 auto', 'type' => 'password', 'placeholder' => 'Repeat your password', 'message' => 'The two passwords do not match.',
    'rules' => 'required data-same-as="password" autocomplete="new-password"',
]) ?>
<button type="submit" class="bp" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 18px;border-radius:6px;cursor:pointer;text-decoration:none;white-space:nowrap;background:#14243A;color:#FFFFFF;border:1px solid #14243A;min-height:50px;font:600 15px/1 Inter,sans-serif;margin-top:6px;width:100%"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Saving">Change password</span></button>
</form><p style="margin:26px 0 0;font-size:14.5px;color:#586374">No code yet? <a class="ln" href="<?= url('forgot-password.php') ?>" style="font-weight:600;text-decoration:none">Ask for one</a></p></div></main>
<div class="hm" style="flex:1.25 1 520px;min-width:0;padding:16px 16px 16px 0;display:flex"><img src="<?= asset('images/twin-gables-large.jpg') ?>" alt="Two dark timber gabled houses joined by a glazed link, at dusk" style="display:block;width:100%;height:868px;min-height:100%;object-fit:cover;object-position:60% 50%;border-radius:12px"></div></div>
</body>
</html>
