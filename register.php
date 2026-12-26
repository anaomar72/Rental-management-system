<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/location-fields.php';
require __DIR__ . '/includes/users.php';

if ($user = currentUser()) {
    redirect(dashboardPath($user['role']));
}

$values = ['role' => 'tenant', 'first_name' => '', 'last_name' => '', 'sex' => '', 'username' => '', 'email' => '', 'phone' => ''];
$sexOptions = ['' => 'Select', 'female' => 'Female', 'male' => 'Male'];
$place = locationValues();
$errors = [];
$alert = '';

// "List your property" buttons link here with ?role=landlord
if (($_GET['role'] ?? '') === 'landlord') {
    $values['role'] = 'landlord';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($values) as $name) {
        $values[$name] = postText($name);
    }
    foreach (array_keys($place) as $name) {
        $place[$name] = postText($name);
    }
    $picture = $_FILES['avatar'] ?? ['error' => UPLOAD_ERR_NO_FILE];
    $hasPicture = $picture['error'] !== UPLOAD_ERR_NO_FILE;

    // 1. Check every field.
    // Only these two roles are allowed. Nobody can register as an admin.
    if (!in_array($values['role'], ['tenant', 'landlord'], true)) {
        $values['role'] = 'tenant';
        $alert = 'Choose whether you want to rent a home or rent out a property.';
    }
    if (!isset($sexOptions[$values['sex']])) {
        $values['sex'] = '';
    }
    $errors = userErrors($values) + locationErrors($place, 'area') + passwordErrors();
    if ($hasPicture && ($pictureProblem = pictureError($picture)) !== '') {
        $errors['avatar'] = $pictureProblem;
    }

    if (!csrfIsValid()) {
        $alert = 'This page was open for too long, or the photo was too large. Please try again.';
    }

    // 2. Everything is correct: save the account.
    if (!$errors && $alert === '') {
        $avatar = null;
        try {
            $avatar = $hasPicture ? savePicture($picture, 'profiles') : null;
            db()->prepare(
                'INSERT INTO users (role, first_name, last_name, sex, username, email, phone, password_hash, avatar, district_id, area, address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $values['role'],
                $values['first_name'],
                $values['last_name'],
                $values['sex'] === '' ? null : $values['sex'],
                $values['username'],
                $values['email'],
                normalPhone($values['phone']),
                password_hash(rawPassword(), PASSWORD_DEFAULT),
                $avatar,
                ...array_values(locationColumns($place)),
            ]);
            setFlash('success', 'Your account is ready. You can sign in now.');
            redirect('login.php');
        } catch (Exception $error) {
            error_log('Registration failed: ' . $error->getMessage());
            if ($avatar !== null) {
                unlink(BASE_PATH . '/' . $avatar);
            }
            $alert = 'Your account could not be created. Please try again.';
        }
    }
}

$pageTitle = 'Create Account';
$usesForms = true;
$rowStyle = 'display:flex;flex-wrap:wrap;gap:6px 18px';
$cardStyle = 'flex:1 1 220px;display:flex;gap:14px;align-items:flex-start;padding:16px 18px;border-radius:8px;cursor:pointer';
$roleCards = [
    'tenant'   => ['Rent a home', 'Search listings and send requests'],
    'landlord' => ['Rent out my property', 'List homes and answer tenants'],
];
require __DIR__ . '/includes/head.php';
?>
<div style="display:flex;flex-wrap:wrap;min-height:100vh;background:#FAF9F6"><aside class="hm" style="flex:1 1 380px;min-width:0;max-width:500px;background:#14243A;display:flex;flex-direction:column"><div style="padding:40px 44px 0"><a href="<?= url('index.php') ?>" aria-label="EstateFlow home" style="text-decoration:none"><?= logo('#fff', 32, 20) ?></a><h2 style="margin:72px 0 0;font-family:Manrope,'Segoe UI',sans-serif;font-weight:700;font-size:38px;line-height:1.15;letter-spacing:-.03em;color:#fff;text-wrap:balance">One account for every home you rent or own.</h2><p style="margin:18px 0 44px;font-size:16px;line-height:1.6;color:#BAC4D1">Request a home, answer a tenant, or check when a lease ends. It all starts here.</p></div><img src="<?= asset('images/arched-villa-large.jpg') ?>" alt="White coastal villa with an arcade, a pool and palm trees" style="display:block;width:100%;height:300px;flex:1;object-fit:cover;object-position:45% 50%"></aside>
<main style="flex:2 1 520px;min-width:0;padding:44px clamp(20px,5vw,72px) 56px"><div style="max-width:760px;margin:0 auto"><h1 style="margin:0;font-family:Manrope,'Segoe UI',sans-serif;font-weight:700;font-size:36px;line-height:1.15;letter-spacing:-.03em;color:#14243A">Create your account</h1><p style="margin:10px 0 28px;font-size:15.5px;color:#586374">Already registered? <a class="ln" href="<?= url('login.php') ?>" style="font-weight:600;text-decoration:none">Sign in</a></p>
<?= formAlert($alert) ?>
<form method="post" action="<?= url('register.php') ?>" enctype="multipart/form-data" data-check style="display:flex;flex-direction:column;gap:10px">
<?= csrfField() ?>
<fieldset style="border:0;margin:0 0 12px;padding:0;min-width:0"><legend style="font-size:13.5px;font-weight:600;color:#1C2636;padding:0;margin-bottom:9px">I want to</legend><div style="display:flex;flex-wrap:wrap;gap:14px">
<?php foreach ($roleCards as $role => [$title, $text]): ?>
<label class="role-card" style="<?= $cardStyle ?>"><input type="radio" name="role" value="<?= $role ?>"<?= $values['role'] === $role ? ' checked' : '' ?> style="width:19px;height:19px;margin:1px 0 0;accent-color:#347C78"><span><span style="display:block;font-size:15px;font-weight:600;color:#14243A"><?= e($title) ?></span><span style="display:block;margin-top:4px;font-size:13.5px;line-height:1.45;color:#586374"><?= e($text) ?></span></span></label>
<?php endforeach; ?>
</div></fieldset>
<div style="display:flex;flex-wrap:wrap;gap:20px;align-items:center;padding:4px 0 14px"><span aria-hidden="true" data-picture-circle style="width:72px;height:72px;border-radius:50%;background:#E8ECF2;color:#14243A;display:flex;align-items:center;justify-content:center"><?= icon('users', 30) ?></span><div><div style="font-size:13.5px;font-weight:600;color:#1C2636">Profile picture <span style="font-weight:400;color:#586374">(optional)</span></div><label class="ln" style="display:inline-flex;align-items:center;gap:8px;min-height:44px;font-size:14px;font-weight:600;color:<?= isset($errors['avatar']) ? '#9C3B34' : '#285F5C' ?>;cursor:pointer"><?= icon('upload', 18) ?><span data-picture-text><?= e($errors['avatar'] ?? 'Upload a JPG or PNG, up to 2 MB') ?></span><input type="file" name="avatar" accept="image/png,image/jpeg" class="sr" data-picture-input></label></div></div>
<div style="<?= $rowStyle ?>">
<?= textField('first_name', 'First name', $values['first_name'], $errors['first_name'] ?? '', [
    'message' => 'Enter your first name.', 'rules' => 'required maxlength="60" autocomplete="given-name"',
]) ?>
<?= textField('last_name', 'Last name', $values['last_name'], $errors['last_name'] ?? '', [
    'message' => 'Enter your last name.', 'rules' => 'required maxlength="60" autocomplete="family-name"',
]) ?>
</div><div style="<?= $rowStyle ?>">
<div style="flex:1 1 240px;min-width:0;display:flex;flex-direction:column;gap:7px;padding-bottom:25px"><label for="field-sex" style="<?= LABEL_STYLE ?>">Sex</label><span style="position:relative;display:block"><select id="field-sex" name="sex" class="fld" style="<?= FIELD_STYLE ?>appearance:none;padding-right:38px">
<?php foreach ($sexOptions as $value => $text): ?>
<option value="<?= $value ?>"<?= $values['sex'] === $value ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach; ?>
</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374"><?= icon('chevron', 18) ?></span></span></div>
<?= textField('username', 'Username', $values['username'], $errors['username'] ?? '', [
    'hint' => 'Letters, numbers and dots', 'message' => 'Use at least 3 letters, numbers or dots.',
    'rules' => 'required maxlength="40" pattern="[A-Za-z0-9_.]{3,40}" autocomplete="username"',
]) ?>
</div><div style="<?= $rowStyle ?>">
<?= textField('email', 'Email', $values['email'], $errors['email'] ?? '', [
    'type' => 'email', 'placeholder' => 'name@example.com', 'message' => 'Enter a full email, such as name@example.com.',
    'rules' => 'required maxlength="190" pattern="\S+@\S+\.\S+" autocomplete="email"',
]) ?>
<?= textField('phone', 'Phone', $values['phone'], $errors['phone'] ?? '', [
    'type' => 'tel', 'placeholder' => '+252 61 234 5678', 'message' => 'Enter your phone number.',
    'rules' => 'required maxlength="30" pattern="[+\d][\d \(\)\-]{6,29}" autocomplete="tel"',
]) ?>
</div>
<?= locationFields($place, $errors, 'area') ?>
<div style="<?= $rowStyle ?>">
<?= textField('password', 'Password', '', $errors['password'] ?? '', [
    'type' => 'password', 'placeholder' => 'At least 8 characters', 'hint' => 'At least 8 characters, with a number',
    'message' => 'Use 8 or more characters, with a number.',
    'rules' => 'required maxlength="72" pattern="(?=.*\d).{8,}" autocomplete="new-password"',
]) ?>
<?= textField('password_again', 'Confirm password', '', $errors['password_again'] ?? '', [
    'type' => 'password', 'placeholder' => 'Repeat your password', 'message' => 'The two passwords do not match.',
    'rules' => 'required data-same-as="password" autocomplete="new-password"',
]) ?>
</div>
<div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:6px"><button type="submit" class="bp" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 18px;border-radius:6px;cursor:pointer;text-decoration:none;white-space:nowrap;background:#14243A;color:#FFFFFF;border:1px solid #14243A;min-height:50px;font:600 15px/1 Inter,sans-serif;min-width:220px"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Creating account">Create account</span></button><button type="reset" class="bs" style="<?= buttonStyle('secondary') ?>min-height:50px;font-size:15px;min-width:120px">Reset</button></div>
</form></div></main></div>
</body>
</html>
