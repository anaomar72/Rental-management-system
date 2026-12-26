<?php
// Settings: change your own password, and forget the browsers that used "Remember me".
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/form-fields.php';
require __DIR__ . '/../includes/users.php';
require __DIR__ . '/../includes/stats.php';
$currentUser = requireRole('admin', 'landlord', 'tenant');

$account = findUser($currentUser['id']);
$errors = [];
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $current = is_string($current) ? $current : '';
    $ipAddress = $_SERVER['REMOTE_ADDR'];

    if (!csrfIsValid()) {
        $alert = 'This page was open for too long. Please try again.';
    } elseif (postText('form') === 'forget') {
        forgetDevices($currentUser['id']);
        setFlash('success', 'No browser remembers you any more');
        redirect('account/settings.php');
    } else {
        $errors = passwordErrors();
        // Wrong guesses count in the same way as on the login page, so nobody can keep guessing here.
        if (tooManyAttempts($currentUser['username'], $ipAddress)) {
            $alert = 'Too many wrong attempts. Please wait ' . LOGIN_LOCK_MINUTES . ' minutes and try again.';
        } elseif (!password_verify($current, $account['password_hash'])) {
            if ($current !== '') {
                recordFailedAttempt($currentUser['username'], $ipAddress);
            }
            $errors['current_password'] = 'This is not your current password.';
        }

        if (!$errors && $alert === '') {
            resetPassword($account, rawPassword());
            logIn($currentUser['id']);   // stay signed in here; other browsers must sign in again
            setFlash('success', 'Your password was changed');
            redirect('account/settings.php');
        }
    }
}

$remembered = countRows('SELECT COUNT(*) FROM remember_tokens WHERE user_id = ? AND expires_at > NOW()', [$currentUser['id']]);

$pageTitle = 'Settings';
$activePage = 'settings';
$usesForms = true;
require __DIR__ . '/../includes/app-header.php';
$cardStyle = CARD_STYLE . 'max-width:820px;padding:26px 28px 24px;display:flex;flex-direction:column;gap:14px';
$headingStyle = 'margin:0;' . TITLE_FONT . 'font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A';
$textStyle = 'margin:0 0 6px;font-size:14px;line-height:1.5;color:#586374';
$footerStyle = 'border-top:1px solid #E5E3DC;padding-top:22px;display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end';
?>
<?= pageHeading('Settings', 'Keep your account safe.') ?>
<?php if ($alert !== ''): ?><div style="max-width:820px"><?= formAlert($alert) ?></div><?php endif; ?>
<form method="post" data-check="" style="<?= $cardStyle ?>"><?= csrfField() ?><input type="hidden" name="form" value="password"><input type="text" name="username" value="<?= e($currentUser['username']) ?>" autocomplete="username" hidden><h2 style="<?= $headingStyle ?>">Change password</h2><p style="<?= $textStyle ?>">You stay signed in here. Every other browser must sign in again with the new password.</p>
<div style="display:flex;flex-wrap:wrap;gap:12px 18px"><?= textField('current_password', 'Current password', '', $errors['current_password'] ?? '', ['type' => 'password', 'message' => 'Enter your current password.', 'rules' => 'required autocomplete="current-password"']) ?><div style="flex:1 1 240px"></div></div>
<div style="display:flex;flex-wrap:wrap;gap:12px 18px">
<?= textField('password', 'New password', '', $errors['password'] ?? '', ['type' => 'password', 'placeholder' => 'At least 8 characters', 'hint' => 'At least 8 characters, with a number', 'message' => 'Use 8 or more characters, with a number.', 'rules' => 'required maxlength="72" pattern="(?=.*\d).{8,}" autocomplete="new-password"']) ?>
<?= textField('password_again', 'Confirm password', '', $errors['password_again'] ?? '', ['type' => 'password', 'placeholder' => 'Repeat the password', 'message' => 'The two passwords do not match.', 'rules' => 'required data-same-as="password" autocomplete="new-password"']) ?>
</div>
<div style="<?= $footerStyle ?>"><button type="submit" class="bp" style="<?= buttonStyle('primary') ?>min-width:160px"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Saving">Change password</span></button></div></form>

<form method="post" style="<?= $cardStyle ?>"><?= csrfField() ?><input type="hidden" name="form" value="forget"><h2 style="<?= $headingStyle ?>">Remembered browsers</h2><p style="<?= $textStyle ?>"><?= $remembered === 0 ? 'No browser remembers you. Tick "Remember me" when you sign in to stay signed in for ' . REMEMBER_DAYS . ' days.' : countText($remembered, 'browser') . ($remembered === 1 ? ' remembers' : ' remember') . ' you and can sign in without your password.' ?></p>
<?php if ($remembered): ?>
<div style="<?= $footerStyle ?>"><button type="submit" class="bs" style="<?= buttonStyle('secondary') ?>">Forget <?= $remembered === 1 ? 'that browser' : 'all browsers' ?></button></div>
<?php endif; ?>
</form>

<section style="<?= $cardStyle ?>"><h2 style="<?= $headingStyle ?>">Your details</h2><p style="<?= $textStyle ?>">Your name, picture, email and phone are on your profile.</p><div style="<?= $footerStyle ?>"><a class="bs" href="<?= url('account/profile.php') ?>" style="<?= buttonStyle('secondary') ?>">Open my profile</a></div></section>
<?php
require __DIR__ . '/../includes/app-footer.php';
