<?php
// The search box in the admin top bar: looks in properties, users and requests at once.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/requests.php';
require __DIR__ . '/../includes/list-parts.php';
$currentUser = requireRole('admin');

const RESULTS_PER_GROUP = 5;
$search = readSearch();
$like = '%' . addcslashes($search, '%_\\') . '%';
$groups = [];

if ($search !== '') {
    $query = db()->prepare(
        "SELECT p.id, p.title, CONCAT_WS(', ', p.area, d.name, CONCAT(u.first_name, ' ', u.last_name)) AS text, COUNT(*) OVER () AS total
         FROM properties p JOIN users u ON u.id = p.landlord_id " . LOCATION_JOIN . "
         WHERE p.status <> 'archived' AND (p.title LIKE ? OR p.area LIKE ? OR d.name LIKE ? OR p.address LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)
         ORDER BY p.title LIMIT " . RESULTS_PER_GROUP
    );
    $query->execute([$like, $like, $like, $like, $like]);
    $groups['Properties'] = ['properties', 'property.php?id=', 'admin/properties.php', $query->fetchAll()];

    $query = db()->prepare(
        "SELECT id, CONCAT(first_name, ' ', last_name) AS title, CONCAT(UPPER(LEFT(role, 1)), SUBSTRING(role, 2), ', ', email) AS text, COUNT(*) OVER () AS total
         FROM users WHERE CONCAT(first_name, ' ', last_name) LIKE ? OR username LIKE ? OR email LIKE ?
         ORDER BY first_name, last_name LIMIT " . RESULTS_PER_GROUP
    );
    $query->execute([$like, $like, $like]);
    $groups['Users'] = ['users', 'admin/user-form.php?id=', 'admin/users.php', $query->fetchAll()];

    $requestTotal = countRequests(null, $search)['all'];
    $groups['Rental requests'] = ['requests', 'admin/requests.php?q=' . urlencode($search) . '&id=', 'admin/requests.php', array_map(fn (array $request): array => [
        'id'    => $request['id'],
        'title' => $request['tenant_first'] . ' ' . $request['tenant_last'],
        'text'  => $request['title'] . ', ' . $request['status'],
        'total' => $requestTotal,
    ], findRequests([], $search, RESULTS_PER_GROUP))];
}

$pageTitle = 'Search';
$activePage = '';
require __DIR__ . '/../includes/app-header.php';
?>
<?= pageHeading('Search', $search === '' ? 'Type a name in the box at the top.' : 'Results for "' . $search . '"') ?>
<div style="display:flex;flex-wrap:wrap;gap:20px;align-items:flex-start">
<?php foreach ($groups as $title => [$iconName, $itemLink, $listLink, $items]): ?>
<?php $total = $items[0]['total'] ?? 0; ?>
<section style="<?= CARD_STYLE ?>flex:1 1 300px;min-width:0;padding:22px 24px 14px"><h2 style="margin:0 0 12px;<?= TITLE_FONT ?>font-size:18px;color:#14243A;display:flex;align-items:center;gap:10px"><?= icon($iconName, 20, '#347C78') . $title ?><span style="font:500 14px Inter,sans-serif;color:#586374"><?= $total ?></span></h2>
<?php foreach ($items as $item): ?>
<a class="hc" href="<?= e(url($itemLink . $item['id'])) ?>" style="display:block;padding:12px 0;border-top:1px solid #E5E3DC;text-decoration:none;overflow-wrap:anywhere"><span style="display:block;font-size:14.5px;font-weight:600;color:#14243A"><?= e($item['title']) ?></span><span style="display:block;margin-top:3px;font-size:13px;color:#586374"><?= e($item['text']) ?></span></a>
<?php endforeach; ?>
<?php if ($total === 0): ?>
<p style="margin:0;padding:12px 0;border-top:1px solid #E5E3DC;font-size:14px;color:#586374">Nothing found</p>
<?php elseif ($total > count($items)): ?>
<a class="ln" href="<?= e(url($listLink . '?q=' . urlencode($search))) ?>" style="display:flex;align-items:center;min-height:44px;border-top:1px solid #E5E3DC;font-size:14px;font-weight:600;text-decoration:none">See all <?= $total ?></a>
<?php endif; ?>
</section>
<?php endforeach; ?>
</div>
<?php
require __DIR__ . '/../includes/app-footer.php';
