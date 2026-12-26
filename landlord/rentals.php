<?php
require __DIR__ . '/../includes/init.php';
$currentUser = requireRole('landlord');

$rentals = findRentals(['p.landlord_id' => $currentUser['id']]);
$current = array_filter($rentals, fn (array $rental): bool => $rental['status'] === 'active');
$past = array_filter($rentals, fn (array $rental): bool => $rental['status'] === 'completed');

$pageTitle = 'Active Rentals';
$activePage = 'rentals';
require __DIR__ . '/../includes/app-header.php';
$titleStyle = 'margin:0;padding:24px 24px 18px;' . TITLE_FONT . 'font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A';
?>
<?= pageHeading('Active rentals', 'Who is renting your homes, and until when.') ?>
<section style="<?= CARD_STYLE ?>overflow:hidden"><h2 style="<?= $titleStyle ?>">Current tenants</h2><?= $current ? rentalTable($current, ['tenant']) : emptyState('key', 'No active rentals', 'When a tenant accepts a lease, it appears here.') ?></section>
<?php if ($past): ?>
<section style="<?= CARD_STYLE ?>overflow:hidden"><h2 style="<?= $titleStyle ?>">Past rentals</h2><?= rentalTable($past, ['tenant']) ?></section>
<?php endif; ?>
<?php
require __DIR__ . '/../includes/app-footer.php';
