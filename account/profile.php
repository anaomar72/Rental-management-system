<?php
// My profile: everyone can change their own details and picture. The role cannot be changed here.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/location-fields.php';
require __DIR__ . '/../includes/users.php';
$currentUser = requireRole('admin', 'landlord', 'tenant');

$account = findUser($currentUser['id']);
$values = array_intersect_key($account, array_flip(['first_name', 'last_name', 'username', 'email', 'phone']));
$place = locationValues($account);
$errors = [];
$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($values) as $name) {
        $values[$name] = postText($name);
    }
    foreach (array_keys($place) as $name) {
        $place[$name] = postText($name);
    }
    $picture = $_FILES['avatar'] ?? ['error' => UPLOAD_ERR_NO_FILE];
    $hasPicture = $picture['error'] !== UPLOAD_ERR_NO_FILE;

    $errors = userErrors($values, $account['id']) + locationErrors($place, 'nothing');
    if ($hasPicture && ($problem = pictureError($picture)) !== '') {
        $errors['avatar'] = $problem;
    }
    if (!csrfIsValid()) {
        $alert = 'This page was open for too long, or the photo was too large. Please try again.';
    }

    if (!$errors && $alert === '') {
        // A new picture replaces the old one. The tick box removes it.
        $avatar = isset($_POST['remove_avatar']) ? null : $account['avatar'];
        $newPicture = null;
        try {
            if ($hasPicture) {
                $avatar = $newPicture = savePicture($picture, 'profiles');
            }
            db()->prepare('UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, phone = ?, avatar = ?, district_id = ?, area = ?, address = ? WHERE id = ?')
                ->execute([...array_values(array_replace($values, ['phone' => normalPhone($values['phone'])])), $avatar, ...array_values(locationColumns($place)), $account['id']]);
            if ($account['avatar'] !== null && $avatar !== $account['avatar']) {
                deletePicture($account['avatar']);
            }
            setFlash('success', 'Your profile was saved');
            redirect('account/profile.php');
        } catch (Exception $error) {
            error_log('Saving a profile failed: ' . $error->getMessage());
            if ($newPicture !== null) {
                deletePicture($newPicture);
            }
            $alert = 'Your profile could not be saved. Please try again.';
        }
    }
}

$pageTitle = 'My Profile';
$activePage = 'profile';
$usesForms = true;
require __DIR__ . '/../includes/app-header.php';
$rowStyle = 'display:flex;flex-wrap:wrap;gap:12px 18px';
?>
<?= pageHeading('My profile', ucfirst($account['role']) . ' account, member since ' . date('F Y', strtotime($account['created_at'])) . '.') ?>
<?php if ($alert !== ''): ?><div style="max-width:820px"><?= formAlert($alert) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" data-check="" style="<?= CARD_STYLE ?>max-width:820px;padding:26px 28px 24px;display:flex;flex-direction:column;gap:14px"><?= csrfField() ?><h2 style="margin:0 0 6px;<?= TITLE_FONT ?>font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A">Your details</h2>
<div style="display:flex;flex-wrap:wrap;gap:20px;align-items:center;padding:4px 0 14px"><span aria-hidden="true" data-picture-circle style="width:72px;height:72px;border-radius:50%;background:#14243A;color:#E3CB9F;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:600"><?php if ($account['avatar']): ?><img src="<?= e(url($account['avatar'])) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else: ?><?= e(initials($account['first_name'], $account['last_name'])) ?><?php endif; ?></span><div><div style="font-size:13.5px;font-weight:600;color:#1C2636">Profile picture <span style="font-weight:400;color:#586374">(optional)</span></div><label class="ln" style="display:inline-flex;align-items:center;gap:8px;min-height:44px;font-size:14px;font-weight:600;color:<?= isset($errors['avatar']) ? '#9C3B34' : '#285F5C' ?>;cursor:pointer"><?= icon('upload', 18) ?><span data-picture-text><?= e($errors['avatar'] ?? 'Upload a JPG or PNG, up to 2 MB') ?></span><input type="file" name="avatar" accept="image/png,image/jpeg" class="sr" data-picture-input></label><?php if ($account['avatar']): ?><label style="display:flex;align-items:center;gap:8px;min-height:32px;font-size:14px;color:#1C2636;cursor:pointer"><input type="checkbox" name="remove_avatar" value="1" style="width:18px;height:18px;accent-color:#347C78">Remove my picture</label><?php endif; ?></div></div>
<div style="<?= $rowStyle ?>">
<?= textField('first_name', 'First name', $values['first_name'], $errors['first_name'] ?? '', ['message' => 'Enter a first name.', 'rules' => 'required maxlength="60" pattern=".*\S.*" autocomplete="given-name"']) ?>
<?= textField('last_name', 'Last name', $values['last_name'], $errors['last_name'] ?? '', ['message' => 'Enter a last name.', 'rules' => 'required maxlength="60" pattern=".*\S.*" autocomplete="family-name"']) ?>
</div><div style="<?= $rowStyle ?>">
<?= textField('username', 'Username', $values['username'], $errors['username'] ?? '', ['hint' => 'You sign in with this name', 'message' => 'Use at least 3 letters, numbers or dots.', 'rules' => 'required maxlength="40" pattern="[A-Za-z0-9_.]{3,40}" autocomplete="username"']) ?>
<?= textField('email', 'Email', $values['email'], $errors['email'] ?? '', ['type' => 'email', 'placeholder' => 'name@example.com', 'message' => 'Enter a full email, such as name@example.com.', 'rules' => 'required maxlength="190" pattern="\S+@\S+\.\S+" autocomplete="email"']) ?>
</div><div style="<?= $rowStyle ?>">
<?= textField('phone', 'Phone', $values['phone'], $errors['phone'] ?? '', ['type' => 'tel', 'placeholder' => '+252 61 234 5678', 'message' => 'Enter a phone number, such as +252 61 234 5678.', 'rules' => 'required maxlength="30" pattern="[+\d][\d \(\)\-]{6,29}" autocomplete="tel"']) ?>
<div style="flex:1 1 240px"></div></div>
<h2 style="margin:6px 0;<?= TITLE_FONT ?>font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A">Your address</h2><p style="margin:0 0 6px;font-size:14px;line-height:1.5;color:#586374">Only you and the administrators can see it.</p>
<?= locationFields($place, $errors, 'nothing') ?>
<div style="border-top:1px solid #E5E3DC;padding-top:22px;display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end"><a class="bs" href="<?= url('account/settings.php') ?>" style="<?= buttonStyle('secondary') ?>">Change password</a><button type="submit" class="bp" style="<?= buttonStyle('primary') ?>min-width:160px"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Saving">Save changes</span></button></div></form>
<?php
require __DIR__ . '/../includes/app-footer.php';
