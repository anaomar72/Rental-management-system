<?php
// Opens every page that is shown after login: sidebar, top bar and content area.
//
// A page sets these before including this file:
//   $currentUser    first_name, last_name and role ('admin', 'landlord' or 'tenant')
//   $pageTitle      the heading in the top bar
//   $activePage     which menu item to highlight (see navigation.php)
// Optional:
//   $pageSection    the breadcrumb text, if it is different from $pageTitle
//   $menuCounts     numbers beside menu items, for example ['requests' => 4]
$role = ROLES[$currentUser['role']];
$pageSection ??= $pageTitle;
// The number of requests waiting for an answer: a landlord's own, or everyone's for an admin.
if ($currentUser['role'] !== 'tenant') {
    $onlyLandlord = $currentUser['role'] === 'landlord' ? $currentUser['id'] : null;
    $query = db()->prepare("SELECT COUNT(*) FROM rental_requests r JOIN properties p ON p.id = r.property_id WHERE (? IS NULL OR p.landlord_id = ?) AND r.status = 'pending'");
    $query->execute([$onlyLandlord, $onlyLandlord]);
    $menuCounts['requests'] ??= $query->fetchColumn();
}
$menuCounts ??= [];
$notifications = latestNotifications($currentUser['id']);

require __DIR__ . '/head.php';
?>
<div class="app" data-keep-alive="<?= url('actions/keep-alive.php') ?>" style="display:flex;flex-wrap:wrap;min-height:100vh;background:#FAF9F6">
<?php require __DIR__ . '/sidebar.php'; ?>
<div style="flex:999 1 560px;min-width:0;display:flex;flex-direction:column">
<?php require __DIR__ . '/topbar.php'; ?>
<main class="main" style="padding:36px 36px 48px;display:flex;flex-direction:column;gap:24px">
