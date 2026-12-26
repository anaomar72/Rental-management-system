<?php
require __DIR__ . '/../includes/init.php';
$currentUser = requireRole('tenant');

$rentals = findRentals(['l.tenant_id' => $currentUser['id']]);

$pageTitle = 'Rental History';
$activePage = 'history';
require __DIR__ . '/../includes/app-header.php';
?>
<?= pageHeading('Rental history', 'Every home you have rented through EstateFlow.') ?>
<section style="<?= CARD_STYLE ?>overflow:hidden"><?= $rentals ? rentalTable($rentals, ['landlord']) : emptyState('history', 'No rentals yet', 'After you accept a lease, it appears here.', '<a class="bs" href="' . url('homes.php') . '" style="' . buttonStyle('secondary') . '">Browse homes</a>') ?></section>
<?php
require __DIR__ . '/../includes/app-footer.php';
