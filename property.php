<?php
// Property Details, for visitors and for every signed-in user.
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/form-fields.php';
require __DIR__ . '/includes/requests.php';
$currentUser = currentUser();

$home = findVisibleHome(toId($_GET['id'] ?? ''), $currentUser);
if ($home === null) {
    setFlash('error', 'That home is not available.');
    redirect('homes.php');
}

// The tenant pressed "Send request".
$requestValues = ['move_in_date' => '', 'term_months' => '12', 'message' => ''];
$requestErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $thisPage = 'property.php?id=' . $home['id'];
    if ($currentUser === null) {
        redirect('login.php?home=' . $home['id']);   // the session ended while the form was open
    }
    requireForm($thisPage);
    requireRole('tenant');

    $requestValues = ['move_in_date' => postText('move_in_date'), 'term_months' => postText('term_months'), 'message' => postText('message')];
    $requestErrors = requestErrors($requestValues, $home);
    if (!$requestErrors) {
        $problem = sendRequest($home['id'], $currentUser, $requestValues);
        setFlash($problem === '' ? 'success' : 'error', $problem === '' ? 'Request sent to ' . $home['first_name'] : $problem);
        redirect($thisPage);
    }
}
$openRequest = $currentUser && $currentUser['role'] === 'tenant' ? findOpenRequest($home['id'], $currentUser['id']) : null;

$photos = propertyPhotos($home['id']);
$query = db()->prepare('SELECT a.name FROM amenities a JOIN property_amenities pa ON pa.amenity_id = a.id WHERE pa.property_id = ? ORDER BY a.id');
$query->execute([$home['id']]);
$amenities = $query->fetchAll(PDO::FETCH_COLUMN);

$isOwner = $currentUser && $currentUser['id'] === $home['landlord_id'];
$isStaff = $isOwner || ($currentUser && $currentUser['role'] === 'admin');
$address = $isStaff ? fullPlace($home) : publicPlace($home);   // house details are private
$availableFrom = $home['available_from'] !== null && $home['available_from'] > date('Y-m-d')
    ? date('j F Y', strtotime($home['available_from']))
    : 'Now';
$facts = [
    ['bed', 'Bedrooms', $home['bedrooms']],
    ['bath', 'Bathrooms', $home['bathrooms']],
    ['size', 'Floor area', $home['floor_area'] . ' m²'],
    ['calendar', 'Available from', $availableFrom],
];

$pageTitle = $currentUser ? 'Property details' : $home['title'];
$pageSection = $isOwner ? 'My Properties' : ($isStaff ? 'Properties' : 'Browse Homes');
$usesForms = true;
$activePage = $isStaff ? 'properties' : 'browse';
require __DIR__ . '/includes/page-header.php';
?>
<div style="display:flex;flex-wrap:wrap;gap:16px;justify-content:space-between;align-items:flex-end"><div><a class="ln" href="<?= url($isStaff ? $currentUser['role'] . '/properties.php' : 'homes.php') ?>" style="display:inline-flex;align-items:center;gap:6px;min-height:36px;font-size:14px;font-weight:600;text-decoration:none"><?= icon('left', 16) ?><?= $isOwner ? 'Back to my properties' : ($isStaff ? 'Back to properties' : 'Back to homes') ?></a><h1 style="margin:6px 0 0;<?= TITLE_FONT ?>font-size:36px;line-height:1.15;letter-spacing:-.03em;color:#14243A;overflow-wrap:anywhere"><?= e($home['title']) ?></h1><span style="display:flex;align-items:center;gap:7px;margin-top:10px;font-size:15px;color:#586374"><?= icon('location', 18) ?><?= e($address) ?></span></div><?= propertyBadge($home['status']) ?></div>
<div style="display:flex;flex-wrap:wrap;gap:28px;align-items:flex-start"><div style="flex:2 1 520px;min-width:0;display:flex;flex-direction:column;gap:28px">
<?php if ($photos): ?>
<div data-gallery style="display:flex;flex-direction:column;gap:12px"><img data-gallery-main src="<?= e(url($photos[0]['file_path'])) ?>" alt="<?= e($photos[0]['caption'] ?? $home['title']) ?>" style="display:block;width:100%;aspect-ratio:3 / 2;max-height:520px;object-fit:cover;border-radius:12px">
<?php if (count($photos) > 1): ?>
<div style="display:flex;flex-wrap:wrap;gap:12px">
<?php foreach ($photos as $index => $photo): ?>
<?php $caption = $photo['caption'] ?? 'Photo ' . ($index + 1); ?>
<button type="button" class="thumbnail" data-gallery-photo="<?= e(url($photo['file_path'])) ?>" data-caption="<?= e($caption) ?>" aria-label="Show photo: <?= e($caption) ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>" style="flex:1 1 90px;min-width:0;padding:0;border-radius:8px;background:none;cursor:pointer;overflow:hidden"><img src="<?= e(url($photo['file_path'])) ?>" alt="" style="display:block;width:100%;height:108px;object-fit:cover"></button>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php endif; ?>
<section style="<?= CARD_STYLE ?>padding:26px 28px;display:flex;flex-wrap:wrap;gap:22px">
<?php foreach ($facts as [$iconName, $label, $value]): ?>
<div style="flex:1 1 130px;display:flex;flex-direction:column;gap:8px"><?= icon($iconName, 22, '#347C78') ?><span style="font-size:13px;color:#586374"><?= $label ?></span><span style="font-size:15.5px;font-weight:600;color:#14243A"><?= e($value) ?></span></div>
<?php endforeach; ?>
</section>
<?php if ($home['description'] !== null): ?>
<section><h2 style="margin:0 0 12px;<?= TITLE_FONT ?>font-size:21px;color:#14243A">About this home</h2><p style="margin:0;max-width:68ch;font-size:16px;line-height:1.7;white-space:pre-line;overflow-wrap:anywhere"><?= e($home['description']) ?></p></section>
<?php endif; ?>
<?php if ($amenities): ?>
<section><h2 style="margin:0 0 16px;<?= TITLE_FONT ?>font-size:21px;color:#14243A">What it has</h2><ul style="list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(200px,100%),1fr));gap:14px 24px">
<?php foreach ($amenities as $amenity): ?>
<li style="display:flex;gap:10px;align-items:center;font-size:15px"><?= icon('check', 18, '#347C78', '2') ?><?= e($amenity) ?></li>
<?php endforeach; ?>
</ul></section>
<?php endif; ?>
</div>
<aside style="<?= CARD_STYLE ?>flex:1 1 340px;min-width:0;padding:28px"><div style="display:flex;align-items:baseline;gap:8px"><span style="<?= TITLE_FONT ?>font-size:36px;letter-spacing:-.03em;color:#14243A"><?= money($home['rent']) ?></span><span style="font-size:15px;color:#586374">per month</span></div>
<div style="display:flex;align-items:center;gap:12px;margin:18px 0 22px;padding:16px 0;border-top:1px solid #E5E3DC;border-bottom:1px solid #E5E3DC"><?php if ($home['avatar']): ?><img src="<?= e(url($home['avatar'])) ?>" alt="" style="width:42px;height:42px;flex:none;border-radius:50%;object-fit:cover"><?php else: ?><span aria-hidden="true" style="width:42px;height:42px;flex:none;border-radius:50%;background:#14243A;color:#E3CB9F;display:inline-flex;align-items:center;justify-content:center;font-size:15px;font-weight:600"><?= e(initials($home['first_name'], $home['last_name'])) ?></span><?php endif; ?><div><div style="font-size:14.5px;font-weight:600;color:#14243A"><?= e($home['first_name'] . ' ' . $home['last_name']) ?></div><div style="margin-top:2px;font-size:13.5px;color:#586374">Landlord, <?= $home['landlord_homes'] . ($home['landlord_homes'] === 1 ? ' property' : ' properties') ?></div></div></div>
<?php require __DIR__ . '/includes/request-panel.php'; ?>
</aside></div>
<?php
if ($openRequest) {
    require __DIR__ . '/includes/withdraw-dialog.php';
}
require __DIR__ . '/includes/page-footer.php';
