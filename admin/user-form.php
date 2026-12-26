<?php
// Adds a user, or edits one when the address has ?id= . Editing also shows the "Reset password" form.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/location-fields.php';
require __DIR__ . '/../includes/users.php';
$currentUser = requireRole('admin');

$user = null;
if (isset($_GET['id'])) {
    $user = findUser(toId($_GET['id']));
    if ($user === null) {
        setFlash('error', 'That user was not found.');
        redirect('admin/users.php');
    }
}

$roles = ['tenant' => 'Tenant', 'landlord' => 'Landlord', 'admin' => 'Admin'];
$values = ['role' => 'tenant', 'first_name' => '', 'last_name' => '', 'username' => '', 'email' => '', 'phone' => ''];
if ($user) {
    $values = array_intersect_key($user, $values);
}
$place = locationValues($user);
$errors = [];
$alert = '';
$resetCode = '';
// An admin cannot make a code for their own account, or for a suspended one.
$canGetCode = $user && $user['id'] !== $currentUser['id'] && $user['status'] === 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfIsValid()) {
        $alert = 'This page was open for too long. Please try again.';
    }

    if ($user && postText('form') === 'code') {
        // The "Create reset code" button. The code is only shown on this page, once.
        if ($canGetCode && $alert === '') {
            $resetCode = createResetCode($user['id']);
        }
    } elseif ($user && postText('form') === 'password') {
        // The "Reset password" form.
        $errors = passwordErrors();
        if (!$errors && $alert === '') {
            resetPassword($user, rawPassword());
            if ($user['id'] === $currentUser['id']) {
                logIn($user['id']);   // stay signed in after changing your own password
            }
            setFlash('success', 'Password changed for ' . $user['first_name'] . ' ' . $user['last_name']);
            redirect('admin/users.php');
        }
    } else {
        // The details form. The role is only chosen for a new account.
        foreach (array_keys($values) as $name) {
            if ($name !== 'role' || !$user) {
                $values[$name] = postText($name);
            }
        }
        if (!isset($roles[$values['role']])) {
            $values['role'] = 'tenant';
            $alert = 'Choose a role from the list.';
        }
        foreach (array_keys($place) as $name) {
            $place[$name] = postText($name);
        }
        $errors = userErrors($values, $user['id'] ?? 0) + locationErrors($place, 'nothing') + ($user ? [] : passwordErrors());

        if (!$errors && $alert === '') {
            $columns = [$values['first_name'], $values['last_name'], $values['username'], $values['email'], normalPhone($values['phone']), ...array_values(locationColumns($place))];
            if ($user) {
                db()->prepare('UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, phone = ?, district_id = ?, area = ?, address = ? WHERE id = ?')->execute([...$columns, $user['id']]);
            } else {
                db()->prepare('INSERT INTO users (first_name, last_name, username, email, phone, district_id, area, address, role, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([...$columns, $values['role'], password_hash(rawPassword(), PASSWORD_DEFAULT)]);
            }
            setFlash('success', $user ? 'Your changes were saved' : 'Account created for ' . $values['first_name'] . ' ' . $values['last_name']);
            redirect('admin/users.php');
        }
    }
}

$passwordFields = fn (): string => textField('password', $user ? 'New password' : 'Password', '', $errors['password'] ?? '', [
    'type' => 'password', 'placeholder' => 'At least 8 characters', 'hint' => 'At least 8 characters, with a number',
    'message' => 'Use 8 or more characters, with a number.', 'rules' => 'required maxlength="72" pattern="(?=.*\d).{8,}" autocomplete="new-password"',
]) . textField('password_again', 'Confirm password', '', $errors['password_again'] ?? '', [
    'type' => 'password', 'placeholder' => 'Repeat the password', 'message' => 'The two passwords do not match.',
    'rules' => 'required data-same-as="password" autocomplete="new-password"',
]);

$pageTitle = $user ? 'Edit User' : 'Add User';
$pageSection = 'Users';
$activePage = 'users';
$usesForms = true;
require __DIR__ . '/../includes/app-header.php';
$rowStyle = 'display:flex;flex-wrap:wrap;gap:12px 18px';
$formStyle = CARD_STYLE . 'max-width:820px;padding:26px 28px 24px;display:flex;flex-direction:column;gap:14px';
$headingStyle = 'margin:0 0 6px;' . TITLE_FONT . 'font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A';
$buttons = fn (string $text, string $busyText): string => '<div style="border-top:1px solid #E5E3DC;padding-top:22px;display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end"><a class="bs" href="' . url('admin/users.php') . '" style="' . buttonStyle('secondary') . '">Cancel</a><button type="submit" class="bp" style="' . buttonStyle('primary') . 'min-width:160px"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="' . $busyText . '">' . $text . '</span></button></div>';
?>
<?= pageHeading($user ? 'Edit ' . $user['first_name'] . ' ' . $user['last_name'] : 'Add a user', $user ? 'Correct the details, or set a new password.' : 'Create the account, then give the username and password to the person.') ?>
<?php if ($alert !== ''): ?><div style="max-width:820px"><?= formAlert($alert) ?></div><?php endif; ?>
<form method="post" data-check="" style="<?= $formStyle ?>"><?= csrfField() ?><input type="hidden" name="form" value="details"><h2 style="<?= $headingStyle ?>">Account details</h2>
<div style="max-width:380px;display:flex;flex-direction:column;gap:7px;padding-bottom:12px"><label for="field-role" style="<?= LABEL_STYLE ?>">Role</label><span style="position:relative;display:block"><select id="field-role" name="role" class="fld"<?= $user ? ' disabled' : '' ?> style="<?= FIELD_STYLE ?>appearance:none;padding-right:38px">
<?php foreach ($roles as $role => $text): ?>
<option value="<?= $role ?>"<?= $values['role'] === $role ? ' selected' : '' ?>><?= $text ?></option>
<?php endforeach; ?>
</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374"><?= icon('chevron', 18) ?></span></span><?php if ($user): ?><span style="font-size:13px;color:#586374">The role cannot change after the account is created.</span><?php endif; ?></div>
<div style="<?= $rowStyle ?>">
<?= textField('first_name', 'First name', $values['first_name'], $errors['first_name'] ?? '', ['message' => 'Enter a first name.', 'rules' => 'required maxlength="60" pattern=".*\S.*"']) ?>
<?= textField('last_name', 'Last name', $values['last_name'], $errors['last_name'] ?? '', ['message' => 'Enter a last name.', 'rules' => 'required maxlength="60" pattern=".*\S.*"']) ?>
</div><div style="<?= $rowStyle ?>">
<?= textField('username', 'Username', $values['username'], $errors['username'] ?? '', ['hint' => 'Letters, numbers and dots', 'message' => 'Use at least 3 letters, numbers or dots.', 'rules' => 'required maxlength="40" pattern="[A-Za-z0-9_.]{3,40}" autocomplete="off"']) ?>
<?= textField('email', 'Email', $values['email'], $errors['email'] ?? '', ['type' => 'email', 'placeholder' => 'name@example.com', 'message' => 'Enter a full email, such as name@example.com.', 'rules' => 'required maxlength="190" pattern="\S+@\S+\.\S+" autocomplete="off"']) ?>
</div><div style="<?= $rowStyle ?>">
<?= textField('phone', 'Phone', $values['phone'], $errors['phone'] ?? '', ['type' => 'tel', 'placeholder' => '+252 61 234 5678', 'message' => 'Enter a phone number, such as +252 61 234 5678.', 'rules' => 'required maxlength="30" pattern="[+\d][\d \(\)\-]{6,29}" autocomplete="off"']) ?>
<div style="flex:1 1 240px"></div></div>
<?= locationFields($place, $errors, 'nothing') ?>
<?php if (!$user): ?>
<div style="<?= $rowStyle ?>"><?= $passwordFields() ?></div>
<?php endif; ?>
<?= $buttons($user ? 'Save changes' : 'Create account', 'Saving') ?></form>
<?php if ($canGetCode): ?>
<form id="reset-code" method="post" action="#reset-code" style="<?= $formStyle ?>"><?= csrfField() ?><input type="hidden" name="form" value="code"><h2 style="<?= $headingStyle ?>">Forgotten password</h2>
<?php if ($resetCode !== ''): ?>
<div role="status" style="padding:18px 20px;border-radius:8px;background:#E5EFEE;color:#285F5C;font-size:14px;line-height:1.55"><div style="font:600 26px/1.3 Consolas,monospace;letter-spacing:.06em;color:#14243A;overflow-wrap:anywhere" data-reset-code><?= $resetCode ?></div>Give this code to <?= e($user['first_name']) ?> now. It is shown only once and works once, for <?= RESET_CODE_MINUTES ?> minutes.</div>
<?php endif; ?>
<p style="margin:0 0 6px;font-size:14px;line-height:1.5;color:#586374">First check that you are really talking to <?= e($user['first_name']) ?>, for example by calling <?= e($user['phone']) ?>. Then create a code. <?= e($user['first_name']) ?> uses it on the "Forgot password?" page to choose a new password, which you never see.</p>
<div style="border-top:1px solid #E5E3DC;padding-top:22px;display:flex;justify-content:flex-end"><button type="submit" class="bt" style="<?= buttonStyle('teal') ?>min-width:160px"><?= $resetCode === '' ? 'Create reset code' : 'Create another code' ?></button></div></form>
<?php endif; ?>
<?php if ($user): ?>
<form method="post" data-check="" style="<?= $formStyle ?>"><?= csrfField() ?><input type="hidden" name="form" value="password"><h2 style="<?= $headingStyle ?>">Reset password</h2><p style="margin:0 0 6px;font-size:14px;line-height:1.5;color:#586374">Choose a new password and tell it to <?= e($user['first_name']) ?>. All of the account's open sessions are signed out.</p>
<div style="<?= $rowStyle ?>"><?= $passwordFields() ?></div>
<?= $buttons('Reset password', 'Saving') ?></form>
<?php endif; ?>
<?php
require __DIR__ . '/../includes/app-footer.php';
