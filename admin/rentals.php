<?php
// Every rental, current and past.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/list-parts.php';
$currentUser = requireRole('admin');

const RENTALS_PER_PAGE = 10;
$tabs = ['active' => 'Active', 'completed' => 'Completed', 'all' => 'All'];
$filter = ['status' => readChoice('status', $tabs), 'q' => readSearch()];

$counts = countRentals($filter['q']);
$total = $counts[$filter['status']] ?? 0;
$page = min(max(1, toId($_GET['page'] ?? '')), max(1, (int) ceil($total / RENTALS_PER_PAGE)));
$rentals = findRentals($filter['status'] === 'all' ? [] : ['l.status' => $filter['status']], $filter['q'], RENTALS_PER_PAGE, $page);

$pageTitle = 'Active Rentals';
$activePage = 'rentals';
require __DIR__ . '/../includes/app-header.php';
?>
<?= pageHeading('Rentals', 'Who rents which home, and until when. A lease closes by itself after its last day.') ?>
<section style="<?= CARD_STYLE ?>min-width:0;overflow:hidden"><?= tabRow($tabs, $counts, 'status', $filter, 'admin/rentals.php') ?>
<form method="get" style="padding:18px 24px;display:flex;flex-wrap:wrap;gap:12px"><input type="hidden" name="status" value="<?= $filter['status'] ?>"><?= searchBox('Search by property, tenant or landlord', $filter['q']) ?></form>
<?= $rentals ? rentalTable($rentals, ['tenant', 'landlord']) : emptyState('key', 'No rentals here', $filter['q'] === '' ? 'When a tenant accepts a lease, it appears here.' : 'Nothing matches your search. Try another name.') ?>
<?= listFooter($page, RENTALS_PER_PAGE, $total, 'admin/rentals.php', $filter, 'rental', 'rentals') ?></section>
<?php
require __DIR__ . '/../includes/app-footer.php';
