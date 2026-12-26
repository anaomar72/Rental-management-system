<?php
// The landlord's overview: rent, homes, requests to answer and the latest events.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/form-fields.php';
require __DIR__ . '/../includes/requests.php';
require __DIR__ . '/../includes/stats.php';
$currentUser = requireRole('landlord');

$query = db()->prepare(
    "SELECT p.*, " . LOCATION_COLUMNS . ", (SELECT file_path FROM property_images i WHERE i.property_id = p.id ORDER BY i.is_cover DESC, i.sort_order LIMIT 1) AS cover
     FROM properties p " . LOCATION_JOIN . " WHERE p.landlord_id = ? AND p.status <> 'archived' ORDER BY p.rent DESC, p.id"
);
$query->execute([$currentUser['id']]);
$properties = $query->fetchAll();
$total = count($properties);

// Count the homes and add up the rent for each status.
$counts = $rents = ['occupied' => 0, 'available' => 0, 'maintenance' => 0];
foreach ($properties as $property) {
    $counts[$property['status']]++;
    $rents[$property['status']] += $property['rent'];
}
// Occupied homes earn the rent written in the lease, which can differ from today's asking price.
$query = db()->prepare("SELECT SUM(l.monthly_rent) FROM rentals l JOIN properties p ON p.id = l.property_id WHERE p.landlord_id = ? AND l.status = 'active' AND p.status = 'occupied'");
$query->execute([$currentUser['id']]);
$rents['occupied'] = (float) $query->fetchColumn();
$bands = ['occupied' => ['#C5A46D', 'earning now'], 'available' => ['#5FA19C', 'available'], 'maintenance' => ['#77859A', 'in maintenance']];

$summary = match (true) {
    $total === 0 => 'Add your first property to start receiving requests.',
    $total === 1 => ['occupied' => 'Your home is earning today.', 'available' => 'Your home is ready for a tenant.', 'maintenance' => 'Your home is in maintenance.'][$properties[0]['status']],
    default      => ucfirst(numberWord($counts['occupied'])) . ' of your ' . numberWord($total) . ' homes ' . ($counts['occupied'] === 1 ? 'is' : 'are') . ' earning today. '
        . ucfirst(numberWord($counts['available'])) . ($counts['available'] === 1 ? ' is' : ' are') . ' ready for a tenant.',
};

$query = db()->prepare("SELECT MIN(l.end_date) FROM rentals l JOIN properties p ON p.id = l.property_id WHERE p.landlord_id = ? AND l.status = 'active'");
$query->execute([$currentUser['id']]);
$nextEnd = $query->fetchColumn();

$availableNames = array_column(array_filter($properties, fn (array $property): bool => $property['status'] === 'available'), 'title');
$availableText = implode(', ', array_slice($availableNames, 0, 2)) . (count($availableNames) > 2 ? ' and ' . count($availableNames) - 2 . ' more' : '');
$pending = countRequests($currentUser['id'])['pending'] ?? 0;
$tiles = [
    ['My Properties', 'properties', $total, 'Across ' . countText(count(array_unique(array_map(fn (array $home): string => $home['district'] ?? $home['area'], $properties))), 'district')],
    ['Available Properties', 'key', $counts['available'], $availableText ?: 'None at the moment'],
    ['Occupied Properties', 'home', $counts['occupied'], $nextEnd ? 'Next lease ends ' . longDate($nextEnd) : 'No active leases'],
    ['Pending Requests', 'requests', $pending, $pending ? 'Reply within 48 hours' : 'You are up to date'],
];

$waiting = findRequests(['p.landlord_id' => $currentUser['id'], 'r.status' => 'pending'], '', 4);

$eventTexts = [
    'requested' => ['requests', '%s sent a request'],
    'approved'  => ['check', '%s was approved'],
    'rejected'  => ['close', '%s was rejected'],
    'withdrawn' => ['close', '%s withdrew a request'],
    'accepted'  => ['key', '%s accepted the lease'],
    'started'   => ['home', '%s started a lease'],
    'ended'     => ['calendar', '%s finished a lease'],
];
$events = recentActivity($currentUser['id'], 5);

$pageTitle = 'Overview';
$activePage = 'overview';
require __DIR__ . '/../includes/app-header.php';
?>
<div style="display:flex;flex-wrap:wrap;gap:18px;justify-content:space-between;align-items:flex-end"><?= pageHeading(greeting() . ', ' . $currentUser['first_name'], $summary) ?><a class="bp" href="<?= url('landlord/property-form.php') ?>" style="<?= buttonStyle('primary') ?>"><?= icon('plus', 18) ?>Add property</a></div>

<section style="border-radius:10px;overflow:hidden;background:#14243A;display:flex;flex-wrap:wrap;box-shadow:0 18px 36px -24px rgba(20,36,58,.7)"><div style="flex:1 1 380px;min-width:0;padding:32px;display:flex;flex-direction:column;gap:18px;justify-content:space-between"><div><div style="font-size:14px;color:#BAC4D1">Total monthly rental value</div><div style="margin-top:12px;<?= TITLE_FONT ?>font-size:54px;line-height:1;letter-spacing:-.035em;color:#fff;overflow-wrap:anywhere"><?= money(array_sum($rents)) ?></div></div>
<div><div role="img" aria-label="<?= money($rents['occupied']) ?> from occupied homes, <?= money($rents['available']) ?> from available homes, <?= money($rents['maintenance']) ?> under maintenance" style="display:flex;gap:2px;height:12px">
<?php foreach ($bands as $status => [$color, $text]): ?>
<?php if ($rents[$status] > 0): ?><span title="<?= money($rents[$status]) . ' ' . $text ?>" style="flex:<?= $rents[$status] ?> 0 0;background:<?= $color ?>;border-radius:3px"></span><?php endif; ?>
<?php endforeach; ?>
<?php if ($total === 0): ?><span style="flex:1;background:rgba(255,255,255,.16);border-radius:3px"></span><?php endif; ?>
</div><div style="display:flex;flex-wrap:wrap;gap:8px 24px;margin-top:14px;font-size:13.5px;color:#D5DBE3">
<?php foreach ($bands as $status => [$color, $text]): ?>
<span style="display:flex;align-items:center;gap:8px"><span style="width:10px;height:10px;border-radius:2px;background:<?= $color ?>"></span><?= money($rents[$status]) . ' ' . $text ?></span>
<?php endforeach; ?>
</div></div></div><img src="<?= asset('images/villa-pool-large.jpg') ?>" alt="" style="flex:1 1 380px;min-width:0;width:50%;min-height:230px;height:270px;object-fit:cover;display:block"></section>

<section aria-label="Portfolio summary" style="<?= CARD_STYLE ?>overflow:hidden;display:flex;flex-wrap:wrap">
<?php foreach ($tiles as [$name, $tileIcon, $number, $note]): ?>
<div style="flex:1 1 170px;min-width:0;padding:22px 24px;display:flex;flex-direction:column;gap:10px;box-shadow:-1px 0 0 #E5E3DC"><span style="display:flex;align-items:center;gap:9px;font-size:13.5px;color:#586374"><?= icon($tileIcon, 18, '#347C78') ?><?= $name ?></span><span style="<?= TITLE_FONT ?>font-size:32px;line-height:1;letter-spacing:-.025em;color:#14243A"><?= $number ?></span><span style="font-size:13px;color:#586374;overflow-wrap:anywhere"><?= e($note) ?></span></div>
<?php endforeach; ?>
</section>

<section style="display:flex;flex-direction:column;gap:18px"><div style="<?= CARD_TOP_STYLE ?>"><?= cardHeading('My properties') ?><?php if ($total): ?><a class="ln" href="<?= url('landlord/properties.php') ?>" style="font-size:14px;font-weight:600;text-decoration:none;padding:4px 0"><?= $total === 1 ? 'Manage your property' : 'Manage all ' . numberWord($total) ?></a><?php endif; ?></div>
<?php if (!$properties): ?>
<div style="<?= CARD_STYLE ?>"><?= emptyState('properties', 'No properties yet', 'Add a home with a photo, its rent and its rooms.', '<a class="bs" href="' . url('landlord/property-form.php') . '" style="' . buttonStyle('secondary') . '">Add property</a>') ?></div>
<?php endif; ?>
<div style="display:grid;grid-template-columns:repeat(<?= $total < 3 ? 'auto-fill' : 'auto-fit' ?>,minmax(min(300px,100%),1fr));gap:20px">
<?php foreach (array_slice($properties, 0, 3) as $property): ?>
<?php $link = url('property.php?id=' . $property['id']); ?>
<article class="pc" style="<?= CARD_STYLE ?>overflow:hidden;display:flex;flex-direction:column"><div style="position:relative;overflow:hidden"><?php if ($property['cover']): ?><img src="<?= e(url($property['cover'])) ?>" alt="<?= e($property['title']) ?>, exterior" style="width:100%;aspect-ratio:3 / 2;object-fit:cover;display:block"><?php else: ?><div style="aspect-ratio:3 / 2;background:#E8ECF2"></div><?php endif; ?><span style="position:absolute;left:12px;top:12px"><?= propertyBadge($property['status']) ?></span></div>
<div style="padding:18px 20px 20px;display:flex;flex-direction:column;gap:12px;flex:1"><div style="display:flex;justify-content:space-between;gap:12px;align-items:baseline"><h3 style="margin:0;<?= TITLE_FONT ?>font-size:17px;overflow-wrap:anywhere"><a class="ln" href="<?= $link ?>" style="color:#14243A;text-decoration:none"><?= e($property['title']) ?></a></h3><span style="white-space:nowrap;<?= TITLE_FONT ?>font-size:17px;color:#14243A"><?= money($property['rent']) ?><span style="font:400 13px Inter,sans-serif;color:#586374"> /mo</span></span></div><span style="display:flex;align-items:center;gap:6px;font-size:13.5px;color:#586374"><?= icon('location', 16) ?><?= e(shortPlace($property)) ?></span><?= propertyFacts($property['bedrooms'], $property['bathrooms'], $property['floor_area']) ?><div style="margin-top:auto;padding-top:14px;border-top:1px solid #E5E3DC;display:flex;gap:8px"><a class="bs" href="<?= $link ?>" style="<?= buttonStyle('secondary') ?>flex:1">View</a><a class="bs" href="<?= url('landlord/property-form.php?id=' . $property['id']) ?>" style="<?= buttonStyle('secondary') ?>flex:1"><?= icon('edit', 18) ?>Edit</a></div></div></article>
<?php endforeach; ?>
</div></section>

<div style="display:flex;flex-wrap:wrap;gap:20px;align-items:stretch">
<section style="<?= CARD_STYLE ?>flex:1.5 1 480px;min-width:0;padding:24px"><div style="<?= CARD_TOP_STYLE ?>"><?= cardHeading('Requests waiting for you', 'Approve or reject. The tenant is told straight away.') ?><a class="ln" href="<?= url('landlord/requests.php') ?>" style="font-size:14px;font-weight:600;text-decoration:none;padding:4px 0">See all requests</a></div><div style="margin-top:10px">
<?php foreach ($waiting as $request): ?>
<?php
    $tenantName = $request['tenant_first'] . ' ' . $request['tenant_last'];
    $fill = 'data-fill-id="' . $request['id'] . '" data-fill-text="';
?>
<div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px 16px;padding:14px 0;border-bottom:1px solid #E5E3DC"><?php if ($request['cover']): ?><img src="<?= e(url($request['cover'])) ?>" alt="" style="width:64px;height:48px;border-radius:5px;object-fit:cover"><?php endif; ?><div style="flex:1 1 180px;min-width:0;overflow-wrap:anywhere"><a class="ln" href="<?= url('landlord/requests.php?id=' . $request['id']) ?>" style="font-size:14.5px;font-weight:600;color:#14243A;text-decoration:none"><?= e($tenantName) ?></a><div style="margin-top:3px;font-size:13.5px;color:#586374"><?= e($request['title']) ?>, from <?= longDate($request['move_in_date']) ?></div></div><div style="display:flex;gap:8px"><button type="button" class="bs" data-open-dialog="reject-dialog" <?= $fill . e($tenantName . ' will be told that this request was not accepted.') ?>" aria-label="Reject <?= e($tenantName) ?>" style="<?= buttonStyle('secondary') ?>padding:0 14px">Reject</button><button type="button" class="bt" data-open-dialog="approve-dialog" <?= $fill . e($tenantName . ' will be told that ' . $request['title'] . ' is theirs from ' . shortDate($request['move_in_date']) . '. Other open requests for this property stay pending until the lease is accepted.') ?>" aria-label="Approve <?= e($tenantName) ?>" style="<?= buttonStyle('teal') ?>padding:0 14px">Approve</button></div></div>
<?php endforeach; ?>
<?php if (!$waiting): ?>
<?= emptyState('check', 'No requests are waiting', 'New requests from tenants appear here.') ?>
<?php endif; ?>
</div></section>
<section style="<?= CARD_STYLE ?>flex:1 1 320px;min-width:0;padding:24px"><?= cardHeading('Recent activity') ?>
<?php if ($events): ?>
<ul style="list-style:none;margin:8px 0 0;padding:0">
<?php foreach ($events as $index => $event): ?>
<?php [$eventIcon, $text] = $eventTexts[$event['event']]; ?>
<li style="display:flex;gap:14px;align-items:flex-start;padding:14px 0;border-top:<?= $index === 0 ? '0' : '1px solid #E5E3DC' ?>"><?= icon($eventIcon, 19, '#347C78') ?><div style="flex:1;min-width:0;overflow-wrap:anywhere"><div style="font-size:14px;font-weight:600;color:#14243A"><?= e(sprintf($text, $event['first_name'] . ' ' . $event['last_name'])) ?></div><div style="margin-top:3px;font-size:13.5px;color:#586374"><?= e($event['title']) ?>, from <?= longDate($event['from_date']) ?></div></div><span style="font-size:13px;color:#586374;white-space:nowrap"><?= eventTime($event['happened_at'], false) ?></span></li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<?= emptyState('history', 'Nothing has happened yet', 'Requests and leases appear here.') ?>
<?php endif; ?>
</section></div>
<?php
$listFilter = 'from=dashboard';
$isCancel = false;
require __DIR__ . '/../includes/decide-dialogs.php';
require __DIR__ . '/../includes/app-footer.php';
