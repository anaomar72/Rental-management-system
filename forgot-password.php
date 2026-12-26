<?php
// Step 1 of a forgotten password: ask an administrator for a reset code.
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/form-fields.php';
require __DIR__ . '/includes/users.php';

if ($user = currentUser()) {
    redirect(dashboardPath($user['role']));
}

$username = '';
$errors = [];
$alert = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = postText('username');

    if (!csrfIsValid()) {
        $alert = 'This page was open for too long. Please try again.';
    } elseif ($username === '' || mb_strlen($username) > 40) {
        $errors['username'] = 'Enter your username.';
    } else {
        askForPasswordReset($username);
        // The same answer for every username, so nobody can find out who has an account.
        $success = 'If this account exists, an administrator has received your request. They will contact you with the phone number or email of your account, and give you a reset code.';
        $username = '';
    }
}

$pageTitle = 'Forgot Password';
$usesForms = true;
require __DIR__ . '/includes/head.php';
?>
<div style="display:flex;flex-wrap:wrap;min-height:100vh;background:#FAF9F6"><main style="flex:1 1 440px;min-width:0;padding:36px clamp(20px,4vw,56px);display:flex;flex-direction:column"><a href="<?= url('index.php') ?>" aria-label="EstateFlow home" style="text-decoration:none;align-self:flex-start"><?= logo('#14243A', 32, 20) ?></a>
<div style="margin:auto;width:100%;max-width:410px;padding:48px 0"><h1 style="margin:0;font-family:Manrope,'Segoe UI',sans-serif;font-weight:700;font-size:36px;line-height:1.15;letter-spacing:-.03em;color:#14243A">Forgot your password?</h1><p style="margin:10px 0 28px;font-size:16px;line-height:1.55;color:#586374">Enter your username. An administrator will check who you are and give you a reset code.</p>
<?= formSuccess($success) ?>
<?= formAlert($alert) ?>
<form method="post" data-check="" style="display:flex;flex-direction:column;gap:12px">
<?= csrfField() ?>
<?= textField('username', 'Username', $username, $errors['username'] ?? '', [
    'flex' => '0 0 auto', 'placeholder' => 'Your username', 'message' => 'Enter your username.',
    'rules' => 'required maxlength="40" autocomplete="username"',
]) ?>
<button type="submit" class="bp" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 18px;border-radius:6px;cursor:pointer;text-decoration:none;white-space:nowrap;background:#14243A;color:#FFFFFF;border:1px solid #14243A;min-height:50px;font:600 15px/1 Inter,sans-serif;margin-top:6px;width:100%"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Sending">Ask for a reset code</span></button>
</form><p style="margin:26px 0 0;font-size:14.5px;line-height:1.7;color:#586374">Already have a code? <a class="ln" href="<?= url('reset-password.php') ?>" style="font-weight:600;text-decoration:none">Choose a new password</a><br>Remembered it? <a class="ln" href="<?= url('login.php') ?>" style="font-weight:600;text-decoration:none">Sign in</a></p></div></main>
<div class="hm" style="flex:1.25 1 520px;min-width:0;padding:16px 16px 16px 0;display:flex"><img src="<?= asset('images/twin-gables-large.jpg') ?>" alt="Two dark timber gabled houses joined by a glazed link, at dusk" style="display:block;width:100%;height:868px;min-height:100%;object-fit:cover;object-position:60% 50%;border-radius:12px"></div></div>
</body>
</html>
