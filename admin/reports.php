<?php
// Reports for the admin: activity by month, and occupancy and rent by landlord. Made to be printed or saved as PDF.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/list-parts.php';
require __DIR__ . '/../includes/stats.php';
$currentUser = requireRole('admin');

// The period: the last twelve months, or a full year in the past.
$firstYear = countRows('SELECT LEAST(COALESCE(YEAR(MIN(r.created_at)), YEAR(CURDATE())), (SELECT YEAR(MIN(created_at)) FROM users)) FROM rental_requests r');
$periods = ['recent' => 'Last 12 months'];
for ($year = (int) date('Y') - 1; $year >= $firstYear; $year--) {
    $periods[$year] = (string) $year;
}
$period = readChoice('period', $periods);
$firstMonth = $period === 'recent' ? firstOfLastTwelveMonths() : $period . '-01-01';
$months = monthlyNumbers($firstMonth);
$sum = fn (string $name): int => array_sum(array_column($months, $name));

// How the requests of this period ended.
$query = db()->prepare('SELECT status, COUNT(*) FROM rental_requests WHERE created_at >= ? AND created_at < ? GROUP BY status');
$query->execute([$firstMonth, addMonths($firstMonth, 12)]);
$requests = $query->fetchAll(PDO::FETCH_KEY_PAIR);
$accepted = ($requests['approved'] ?? 0) + ($requests['completed'] ?? 0);
$answered = $accepted + ($requests['rejected'] ?? 0);

// The situation today, for each landlord.
$landlords = db()->query(
    "SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) AS name,
            COUNT(p.id) AS homes, COALESCE(SUM(p.status = 'occupied'), 0) AS occupied,
            COALESCE(SUM((SELECT SUM(l.monthly_rent) FROM rentals l WHERE l.property_id = p.id AND l.status = 'active' AND l.start_date <= CURDATE())), 0) AS rent
     FROM users u LEFT JOIN properties p ON p.landlord_id = u.id AND p.status <> 'archived'
     WHERE u.role = 'landlord' GROUP BY u.id ORDER BY rent DESC, name"
)->fetchAll();
$homes = (int) array_sum(array_column($landlords, 'homes'));
$occupied = (int) array_sum(array_column($landlords, 'occupied'));
$rent = array_sum(array_column($landlords, 'rent'));
$leases = countRows("SELECT COUNT(*) FROM rentals WHERE status = 'active' AND start_date <= CURDATE()");

$tiles = [
    ['Occupancy today', 'home', percent($occupied, $homes) . '%', $occupied . ' of ' . countText($homes, 'home') . ' occupied'],
    ['Monthly rent today', 'key', money($rent), 'From ' . countText($leases, 'active lease')],
    ['Average rent', 'properties', $leases ? money(round($rent / $leases)) : '-', 'For each active lease'],
    ['Requests approved', 'check', $answered ? percent($accepted, $answered) . '%' : '-', $accepted . ' of ' . $answered . ' answered in this period'],
];

$pageTitle = 'Reports';
$activePage = 'reports';
require __DIR__ . '/../includes/app-header.php';
$cell = TABLE_CELL_STYLE;
$number = $cell . 'text-align:right;font-variant-numeric:tabular-nums;';
$totalStyle = 'font-weight:600;color:#14243A;background:#FAF9F6;';
$columns = ['requests' => 'Requests', 'rentals' => 'Rentals started', 'users' => 'New users', 'properties' => 'New properties'];
$right = '%;text-align:right';
?>
<div style="display:flex;flex-wrap:wrap;gap:18px;justify-content:space-between;align-items:flex-end"><?= pageHeading('Reports', 'How the platform is doing ' . periodText($months) . '. Made on ' . date('j F Y') . '.') ?><div class="no-print" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center"><form method="get" data-auto-submit style="width:180px;display:flex"><?= choiceBox('period', 'Period', $periods, $period) ?></form><button type="button" class="bs" data-print style="<?= buttonStyle('secondary') ?>">Print or save as PDF</button></div></div>

<section aria-label="Summary" style="<?= CARD_STYLE ?>overflow:hidden;display:flex;flex-wrap:wrap">
<?php foreach ($tiles as [$name, $tileIcon, $value, $note]): ?>
<div style="flex:1 1 170px;min-width:0;padding:22px 24px;display:flex;flex-direction:column;gap:10px;box-shadow:-1px 0 0 #E5E3DC"><span style="display:flex;align-items:center;gap:9px;font-size:13.5px;color:#586374"><?= icon($tileIcon, 18, '#347C78') ?><?= $name ?></span><span style="<?= TITLE_FONT ?>font-size:32px;line-height:1;letter-spacing:-.025em;color:#14243A"><?= $value ?></span><span style="font-size:13px;color:#586374"><?= $note ?></span></div>
<?php endforeach; ?>
</section>

<section style="<?= CARD_STYLE ?>min-width:0;padding:24px;display:flex;flex-direction:column;gap:20px"><div style="<?= CARD_TOP_STYLE ?>"><?= cardHeading('Rental activity', 'Requests received and rentals started, by month') . activityLegend() ?></div><?= activityChart($months) ?></section>

<section style="<?= CARD_STYLE ?>min-width:0;overflow:hidden"><div style="padding:24px 24px 18px"><?= cardHeading('Numbers by month', 'The same numbers as the chart, with new users and properties') ?></div><div class="scr" style="overflow-x:auto"><table class="t" style="width:100%;min-width:640px"><?= tableHead(['Month' => '28%'] + array_combine($columns, array_fill(0, 4, '18' . $right))) ?><tbody>
<?php foreach ($months as $month): ?>
<tr class="rw"><th scope="row" style="<?= $cell ?>"><?= $month['title'] ?></th><?php foreach ($columns as $name => $heading): ?><td style="<?= $number ?>"><?= $month[$name] ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
<tr><th scope="row" style="<?= $cell . $totalStyle ?>">Total</th><?php foreach ($columns as $name => $heading): ?><td style="<?= $number . $totalStyle ?>"><?= $sum($name) ?></td><?php endforeach; ?></tr>
</tbody></table></div></section>

<section style="<?= CARD_STYLE ?>min-width:0;overflow:hidden"><div style="padding:24px 24px 18px"><?= cardHeading('Landlords today', 'Homes, occupancy and the rent of leases that run today') ?></div>
<?php if ($landlords): ?>
<div class="scr" style="overflow-x:auto"><table class="t" style="width:100%;min-width:640px"><?= tableHead(['Landlord' => '28%', 'Homes' => '14' . $right, 'Occupied' => '14' . $right, 'Occupancy' => '24%', 'Monthly rent' => '20' . $right]) ?><tbody>
<?php foreach ($landlords as $landlord): ?>
<?php $share = percent((int) $landlord['occupied'], $landlord['homes']); ?>
<tr class="rw"><th scope="row" style="<?= $cell ?>font-weight:600;color:#14243A"><?= e($landlord['name']) ?></th><td style="<?= $number ?>"><?= $landlord['homes'] ?></td><td style="<?= $number ?>"><?= $landlord['occupied'] ?></td><td style="<?= $cell ?>"><div style="display:flex;align-items:center;gap:10px"><span aria-hidden="true" style="flex:1;height:8px;border-radius:4px;background:#ECEAE4;overflow:hidden"><span style="display:block;width:<?= $share ?>%;height:100%;border-radius:4px;background:#347C78"></span></span><span style="width:40px;text-align:right;font-variant-numeric:tabular-nums"><?= $landlord['homes'] ? $share . '%' : '-' ?></span></div></td><td style="<?= $number ?>"><?= money($landlord['rent']) ?></td></tr>
<?php endforeach; ?>
<tr><th scope="row" style="<?= $cell . $totalStyle ?>">Total</th><td style="<?= $number . $totalStyle ?>"><?= $homes ?></td><td style="<?= $number . $totalStyle ?>"><?= $occupied ?></td><td style="<?= $cell . $totalStyle ?>text-align:right"><?= percent($occupied, $homes) ?>%</td><td style="<?= $number . $totalStyle ?>"><?= money($rent) ?></td></tr>
</tbody></table></div>
<?php else: ?>
<?= emptyState('users', 'No landlords yet', 'Landlords appear here after they register.') ?>
<?php endif; ?>
</section>
<?php
require __DIR__ . '/../includes/app-footer.php';
