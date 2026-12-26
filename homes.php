<?php
// Browse Homes, for visitors and for every signed-in user.
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/form-fields.php';
require __DIR__ . '/includes/homes.php';
$currentUser = currentUser();

$filter = readHomeFilter();
$page = max(1, toId($_GET['page'] ?? ''));
$result = findOpenHomes($filter, HOMES_PER_PAGE, $page);

// A page number that is too high shows the last page instead.
$lastPage = max(1, (int) ceil($result['total'] / HOMES_PER_PAGE));
if ($page > $lastPage) {
    $page = $lastPage;
    $result = findOpenHomes($filter, HOMES_PER_PAGE, $page);
}

$pageTitle = 'Browse Homes';
$activePage = 'browse';
require __DIR__ . '/includes/page-header.php';
?>
<div><h1 style="margin:0;<?= TITLE_FONT ?>font-size:32px;line-height:1.2;letter-spacing:-.025em;color:#14243A">Browse homes</h1><p style="margin:8px 0 0;font-size:15.5px;line-height:1.5;color:#586374">Every listing shows the full monthly rent, the exact area and who you are renting from.</p></div>
<form method="get" action="<?= url('homes.php') ?>" aria-label="Property search" data-live-search style="<?= CARD_STYLE ?>padding:24px;display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end">
<?php require __DIR__ . '/includes/home-filters.php'; ?>
</form>
<section data-results aria-live="polite" style="display:flex;flex-direction:column;gap:18px"><div><h2 style="margin:0;<?= TITLE_FONT ?>font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A">Homes you can rent now</h2><p data-count style="margin:4px 0 0;font-size:13.5px;line-height:1.5;color:#586374"><?= $result['total'] . ($result['total'] === 1 ? ' home fits' : ' homes fit') ?> your search</p></div>
<?php // live-search.js fills these boxes again after every change of the search. ?>
<div data-homes<?= $result['homes'] ? '' : ' hidden' ?> style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));gap:22px">
<?php foreach ($result['homes'] as $home): ?>
<?php require __DIR__ . '/includes/home-card.php'; ?>
<?php endforeach; ?>
</div>
<div data-pages><?= pagination($page, HOMES_PER_PAGE, $result['total'], 'homes.php', $filter) ?></div>
<div data-no-homes<?= $result['homes'] ? ' hidden' : '' ?> style="<?= CARD_STYLE ?>padding:56px 24px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:10px"><?= icon('search', 32, '#C5A46D') ?><div style="<?= TITLE_FONT ?>font-size:18px;color:#14243A">No homes match your search</div><p style="margin:0 0 8px;font-size:14.5px;color:#586374">Try a higher price or another district.</p><a class="bs" href="<?= url('homes.php') ?>" style="<?= buttonStyle('secondary') ?>">Clear search</a></div>
</section>
<?php // An empty card and empty page numbers. live-search.js copies them. ?>
<template id="home-card"><?php
$home = ['id' => 0, 'title' => '', 'cover' => '', 'rent' => 0, 'area' => '', 'district' => '', 'bedrooms' => 0, 'bathrooms' => 0, 'floor_area' => 0];
require __DIR__ . '/includes/home-card.php';
?></template>
<template id="pages-template"><?= pagination(1, 1, 2, 'homes.php', []) ?></template>
<script src="<?= asset('js/live-search.js') ?>" defer></script>
<?php
require __DIR__ . '/includes/page-footer.php';
