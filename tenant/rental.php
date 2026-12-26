<?php
require __DIR__ . '/../includes/init.php';
$currentUser = requireRole('tenant');

// Normally one lease, or two when the next one is already accepted. The one that runs now comes first.
$rentals = array_reverse(array_filter(
    findRentals(['l.tenant_id' => $currentUser['id']]),
    fn (array $rental): bool => $rental['status'] === 'active'
));

$isSmall = false;

$pageTitle = 'Current Rental';
$activePage = 'rental';
require __DIR__ . '/../includes/app-header.php';
?>
<?= pageHeading('Current rental', 'Your lease, your rent and how to reach your landlord.') ?>
<?php if (!$rentals): ?>
<section style="<?= CARD_STYLE ?>"><?= emptyState('key', 'You are not renting a home yet', 'After you accept a lease, it appears here.', '<a class="bs" href="' . url('homes.php') . '" style="' . buttonStyle('secondary') . '">Browse homes</a>') ?></section>
<?php endif; ?>
<div style="display:flex;flex-wrap:wrap;gap:20px">
<?php foreach ($rentals as $rental): ?>
<?php require __DIR__ . '/../includes/rental-card.php'; ?>
<?php endforeach; ?>
</div>
<?php
require __DIR__ . '/../includes/app-footer.php';
