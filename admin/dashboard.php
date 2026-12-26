<?php
// The admin's overview: totals, charts, the latest events and the newest properties.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/list-parts.php';
require __DIR__ . '/../includes/requests.php';
require __DIR__ . '/../includes/stats.php';
$currentUser = requireRole('admin');

// 1. The four cards at the top.
$monthStart = date('Y-m-01');
$properties = propertyCounts();
$propertyTotal = array_sum($properties);
$users = db()->query('SELECT role, COUNT(*) FROM users GROUP BY role')->fetchAll(PDO::FETCH_KEY_PAIR);
$userParts = [];
foreach (['tenant', 'landlord', 'admin'] as $role) {
    $userParts[] = countText($users[$role] ?? 0, $role);
}
$openHomes = countRows('SELECT COUNT(*) FROM properties p JOIN users u ON u.id = p.landlord_id WHERE ' . OPEN_HOME);
$leasesEnding = countRows("SELECT COUNT(*) FROM rentals WHERE status = 'active' AND start_date <= CURDATE() AND end_date <= CURDATE() + INTERVAL 30 DAY");
$oldRequests = countRows("SELECT COUNT(*) FROM rental_requests WHERE status = 'pending' AND created_at < NOW() - INTERVAL 48 HOUR");
$oldestRequest = countRows("SELECT id FROM rental_requests WHERE status = 'pending' ORDER BY created_at, id LIMIT 1");
$pending = countRows("SELECT COUNT(*) FROM rental_requests WHERE status = 'pending'");

$cards = [
    ['Total Properties', 'properties', $propertyTotal,
        '+' . countRows("SELECT COUNT(*) FROM properties WHERE status <> 'archived' AND created_at >= ?", [$monthStart]) . ' this month',
        $openHomes . ' open to requests today'],
    ['Registered Users', 'users', array_sum($users),
        '+' . countRows('SELECT COUNT(*) FROM users WHERE created_at >= ?', [$monthStart]) . ' this month',
        implode(', ', $userParts)],
    ['Active Rentals', 'key', countRows("SELECT COUNT(*) FROM rentals WHERE status = 'active' AND start_date <= CURDATE()"),
        '+' . countRows('SELECT COUNT(*) FROM rentals WHERE start_date >= ? AND start_date <= CURDATE()', [$monthStart]) . ' this month',
        countText($leasesEnding, 'lease') . ($leasesEnding === 1 ? ' ends' : ' end') . ' within 30 days'],
    ['Pending Requests', 'requests', $pending, $oldRequests . ' over 48 hours', null],
];

// 2. The charts. The line chart always shows the last twelve months.
$months = monthlyNumbers(firstOfLastTwelveMonths());

$query = db()->prepare('SELECT status, COUNT(*) FROM rental_requests WHERE created_at >= ? GROUP BY status');
$query->execute([$monthStart]);
$received = $query->fetchAll(PDO::FETCH_KEY_PAIR);
$receivedTotal = array_sum($received);
$requestColors = ['pending' => '#C5A46D', 'approved' => '#14243A', 'rejected' => '#B4625B', 'completed' => '#98A1AD'];
if (isset($received['withdrawn'])) {
    $requestColors['withdrawn'] = '#D5D8DC';
}

$stripes = 'repeating-linear-gradient(135deg,#8791A0 0 2px,#E4E7EB 2px 4px)';
$propertyColors = ['occupied' => '#14243A', 'available' => '#C5A46D', 'maintenance' => $stripes];

// 3. The latest events.
$eventNames = ['requested' => 'Requested to rent', 'approved' => 'Request approved', 'rejected' => 'Request declined',
    'withdrawn' => 'Request withdrawn', 'accepted' => 'Lease accepted', 'started' => 'Lease started', 'ended' => 'Rental ended'];
$events = recentActivity(null, 6);

$pageTitle = 'Dashboard';
$activePage = 'overview';
require __DIR__ . '/../includes/app-header.php';
$cell = TABLE_CELL_STYLE;
?>
<div style="display:flex;flex-wrap:wrap;gap:18px;justify-content:space-between;align-items:flex-end"><?= pageHeading(greeting() . ', ' . $currentUser['first_name'], "Here's what's happening across your rental platform.") ?><div style="display:flex;flex-wrap:wrap;gap:12px 22px;align-items:center"><span style="display:flex;align-items:center;gap:9px;font-size:14px;font-weight:500;color:#1C2636"><?= icon('calendar', 18, '#347C78') ?><?= date('l, j F Y') ?></span><a class="bp" href="<?= url('admin/property-form.php') ?>" style="<?= buttonStyle('primary') ?>"><?= icon('plus', 18) ?>Add property</a></div></div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(200px,100%),1fr));gap:20px">
<?php foreach ($cards as $index => [$name, $cardIcon, $number, $change, $note]): ?>
<?php
    // The first card is dark blue, the others are white.
    [$cardStyle, $grey, $iconColor, $numberColor, $changeColor, $lineColor] = $index === 0
        ? ['background:#14243A;border:1px solid #14243A;border-radius:10px;box-shadow:0 18px 36px -22px rgba(20,36,58,.7);', '#BAC4D1', '#C5A46D', '#FFFFFF', '#E3CB9F', 'rgba(255,255,255,.14)']
        : [CARD_STYLE, '#586374', '#347C78', '#14243A', '#285F5C', '#E5E3DC'];
?>
<section style="<?= $cardStyle ?>padding:22px 22px 20px;display:flex;flex-direction:column;gap:16px"><div style="display:flex;align-items:center;justify-content:space-between"><span style="font-size:14px;font-weight:500;color:<?= $grey ?>"><?= $name ?></span><?= icon($cardIcon, 22, $iconColor) ?></div><div style="display:flex;align-items:baseline;gap:12px;flex-wrap:wrap"><span style="<?= TITLE_FONT ?>font-size:42px;line-height:1;letter-spacing:-.03em;color:<?= $numberColor ?>"><?= $number ?></span><span style="font-size:13px;font-weight:600;color:<?= $changeColor ?>"><?= $change ?></span></div><div style="padding-top:14px;border-top:1px solid <?= $lineColor ?>;font-size:13px;line-height:1.4;color:<?= $grey ?>"><?php if ($note !== null): ?><?= $note ?><?php elseif ($oldestRequest): ?><a class="ln" href="<?= url('admin/requests.php?status=pending&amp;id=' . $oldestRequest) ?>" style="font-weight:600;text-decoration:none">Review the oldest request</a><?php else: ?>Nothing is waiting for an answer<?php endif; ?></div></section>
<?php endforeach; ?>
</div>

<div style="display:flex;flex-wrap:wrap;gap:20px">
<section style="<?= CARD_STYLE ?>flex:2 1 520px;min-width:0;padding:24px;display:flex;flex-direction:column;gap:20px"><div style="<?= CARD_TOP_STYLE ?>"><?= cardHeading('Rental activity', 'Requests received and rentals started, by month ' . periodText($months)) . activityLegend() ?></div><?= activityChart($months) ?></section>
<section style="<?= CARD_STYLE ?>flex:1 1 300px;min-width:0;padding:24px;display:flex;flex-direction:column;gap:22px"><?= cardHeading('Request status', countText($receivedTotal, 'request') . ' received in ' . date('F')) ?>
<div role="img" aria-label="<?= $receivedTotal ? implode(', ', array_map(fn (string $status): string => ($received[$status] ?? 0) . ' ' . $status, array_keys($requestColors))) : 'No requests yet' ?>" style="display:flex;gap:2px;height:14px">
<?php foreach ($requestColors as $status => $color): ?>
<?php if (isset($received[$status])): ?><span title="<?= ucfirst($status) . ': ' . $received[$status] ?>" style="flex:<?= $received[$status] ?> 0 0;background:<?= $color ?>;border-radius:3px"></span><?php endif; ?>
<?php endforeach; ?>
<?php if ($receivedTotal === 0): ?><span style="flex:1;background:#ECEAE4;border-radius:3px"></span><?php endif; ?>
</div>
<div style="display:flex;flex-direction:column">
<?php foreach ($requestColors as $status => $color): ?>
<?= legendRow(ucfirst($status), $color, $received[$status] ?? 0, $receivedTotal, 'padding:13px 0;border-top:1px solid #E5E3DC;', 'height:10px;border-radius:2px;') ?>
<?php endforeach; ?>
</div>
<div style="margin-top:auto"><a class="bs" href="<?= url('admin/requests.php?status=pending') ?>" style="<?= buttonStyle('secondary') ?>width:100%">Review pending</a></div></section></div>

<div style="display:flex;flex-wrap:wrap;gap:20px">
<section style="<?= CARD_STYLE ?>flex:1 1 290px;min-width:0;padding:24px;display:flex;flex-direction:column;gap:20px"><?= cardHeading('Property availability', 'Each window is one of ' . countText($propertyTotal, 'property', 'properties') . '. Gold windows have no tenant yet.') ?>
<div role="img" aria-label="<?= $properties['occupied'] ?> occupied, <?= $properties['available'] ?> available, <?= $properties['maintenance'] ?> under maintenance" style="padding:0 14px;background:#F1F3F5;border-radius:3px 3px 0 0;border-bottom:3px solid #14243A"><div style="margin:0 -20px 14px;height:7px;background:#14243A;border-radius:2px"></div>
<div style="display:grid;grid-template-columns:repeat(<?= windowColumns($propertyTotal) ?>,minmax(0,1fr));gap:6px 5px;padding-bottom:16px">
<?php foreach ($propertyColors as $status => $color): ?>
<?= str_repeat('<span title="' . ucfirst($status) . '" style="aspect-ratio:3 / 4;border-radius:1px;background:' . $color . '"></span>', $properties[$status]) ?>
<?php endforeach; ?>
</div></div>
<div style="display:flex;flex-direction:column">
<?php foreach (array_keys($propertyColors) as $index => $status): ?>
<?= legendRow(ucfirst($status), $propertyColors[$status], $properties[$status], $propertyTotal, 'padding:11px 0;border-top:' . ($index === 0 ? '0' : '1px solid #E5E3DC') . ';', 'height:13px;border-radius:1px;') ?>
<?php endforeach; ?>
</div></section>
<section style="<?= CARD_STYLE ?>flex:4 1 520px;min-width:0;overflow:hidden;display:flex;flex-direction:column"><div style="padding:24px 24px 18px"><?= cardHeading('Recent activity', 'The latest events from tenants and landlords') ?></div>
<?php if ($events): ?>
<div style="overflow-x:auto;flex:1;display:flex" class="scr"><table class="t" style="width:100%;min-width:700px;height:100%"><?= tableHead(['User' => '25%', 'Activity' => '27%', 'Property' => '19%', 'Date' => '15%', 'Status' => '14%']) ?><tbody>
<?php foreach ($events as $event): ?>
<tr class="rw"><th scope="row" style="<?= $cell ?>"><div style="display:flex;align-items:center;gap:11px;font-weight:600;color:#14243A"><span aria-hidden="true" style="width:34px;height:34px;flex:none;border-radius:50%;background:#E8ECF2;color:#14243A;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:600"><?= e(initials($event['first_name'], $event['last_name'])) ?></span><?= e($event['first_name'] . ' ' . $event['last_name']) ?></div></th><td style="<?= $cell ?>"><?= $eventNames[$event['event']] ?></td><td style="<?= $cell ?>"><?= e($event['title']) ?></td><td style="<?= $cell ?>color:#586374;font-variant-numeric:tabular-nums"><?= eventTime($event['happened_at']) ?></td><td style="<?= $cell ?>"><?= statusBadge($event['status']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?>
<?= emptyState('history', 'Nothing has happened yet', 'Requests and leases appear here.') ?>
<?php endif; ?>
</section></div>
<?php
$perPage = 5;
$onDashboard = true;
require __DIR__ . '/../includes/property-table.php';
require __DIR__ . '/../includes/app-footer.php';
