<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/requests.php';
$currentUser = requireRole('tenant');

$requests = findRequests(['r.tenant_id' => $currentUser['id']]);
$counts = array_count_values(array_column($requests, 'status'));
$waiting = $counts['pending'] ?? 0;
$approved = $counts['approved'] ?? 0;

$showWithdraw = true;

$pageTitle = 'My Requests';
$activePage = 'requests';
require __DIR__ . '/../includes/app-header.php';
?>
<?= pageHeading('My requests', $waiting . ' waiting for an answer, ' . $approved . ' approved') ?>
<section style="<?= CARD_STYLE ?>padding:8px 24px 12px">
<?php if (!$requests): ?>
<?= emptyState('requests', 'No requests yet', 'Find a home you like, then ask to rent it.', '<a class="bs" href="' . url('homes.php') . '" style="' . buttonStyle('secondary') . '">Browse homes</a>') ?>
<?php endif; ?>
<?php foreach ($requests as $index => $request): ?>
<?php require __DIR__ . '/../includes/request-row.php'; ?>
<?php endforeach; ?>
</section>
<?php
require __DIR__ . '/../includes/withdraw-dialog.php';
require __DIR__ . '/../includes/app-footer.php';
