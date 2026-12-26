<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/location-fields.php';
$currentUser = requireRole('landlord');

// 1. Read the filters from the address, for example ?tab=available&q=bay
$tabs = ['all' => 'All', 'available' => 'Available', 'occupied' => 'Occupied', 'maintenance' => 'Maintenance'];
$sorts = [
    'recent' => ['Recently updated', 'p.updated_at DESC, p.id DESC'],
    'high'   => ['Rent, high to low', 'p.rent DESC, p.id'],
    'low'    => ['Rent, low to high', 'p.rent ASC, p.id'],
];
$tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'all';
$sort = is_string($_GET['sort'] ?? null) && isset($sorts[$_GET['sort']]) ? $_GET['sort'] : 'recent';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$district = readLocationFilter()['district'];
$filter = ['tab' => $tab, 'q' => $search, 'sort' => $sort, 'district' => $district];

// 2. Count the properties for the tabs.
$query = db()->prepare("SELECT status, COUNT(*) FROM properties WHERE landlord_id = ? AND status <> 'archived' GROUP BY status");
$query->execute([$currentUser['id']]);
$counts = $query->fetchAll(PDO::FETCH_KEY_PAIR);
$counts['all'] = array_sum($counts);

// 3. Get the properties to show.
$sql = "SELECT p.*, " . LOCATION_COLUMNS . ",
               (SELECT file_path FROM property_images i WHERE i.property_id = p.id ORDER BY i.is_cover DESC, i.sort_order LIMIT 1) AS cover,
               (SELECT COUNT(*) FROM rental_requests r WHERE r.property_id = p.id AND r.status = 'pending') AS pending_requests,
               EXISTS (SELECT 1 FROM rentals l WHERE l.property_id = p.id) AS has_history
        FROM properties p " . LOCATION_JOIN . "
        WHERE p.landlord_id = ? AND p.status <> 'archived'";
$parameters = [$currentUser['id']];
if ($tab !== 'all') {
    $sql .= ' AND p.status = ?';
    $parameters[] = $tab;
}
if ($search !== '') {
    $sql .= ' AND (p.title LIKE ? OR p.area LIKE ? OR d.name LIKE ?)';
    $like = '%' . addcslashes($search, '%_\\') . '%';   // so that % and _ are searched as normal characters
    array_push($parameters, $like, $like, $like);
}
if ($district !== '') {
    $sql .= ' AND p.district_id = ?';
    $parameters[] = $district;
}
$query = db()->prepare($sql . ' ORDER BY ' . $sorts[$sort][1]);
$query->execute($parameters);
$properties = $query->fetchAll();

$pageTitle = 'Property Management';
$pageSection = 'My Properties';
$activePage = 'properties';
require __DIR__ . '/../includes/app-header.php';
?>
<div style="display:flex;flex-wrap:wrap;gap:18px;justify-content:space-between;align-items:flex-end"><div><h1 style="margin:0;<?= TITLE_FONT ?>font-size:32px;line-height:1.2;letter-spacing:-.025em;color:#14243A">My properties</h1><p style="margin:8px 0 0;font-size:15.5px;line-height:1.5;color:#586374">Keep listings current, open or close them to requests, and see who is asking.</p></div><div style="display:flex;flex-wrap:wrap;gap:12px 20px;align-items:center"><a class="bp" href="<?= url('landlord/property-form.php') ?>" style="<?= buttonStyle('primary') ?>"><?= icon('plus', 18) ?>Add property</a></div></div>

<section style="<?= CARD_STYLE ?>padding:8px 24px 20px"><div style="border-bottom:1px solid #E5E3DC;margin-bottom:18px"><nav data-refresh="tabs" style="display:flex;flex-wrap:wrap;gap:4px" aria-label="Filter by status">
<?php foreach ($tabs as $key => $text): ?>
<a href="<?= e(url('landlord/properties.php?' . http_build_query(['tab' => $key] + $filter))) ?>"<?= $tab === $key ? ' aria-current="true"' : '' ?> style="min-height:44px;padding:0 14px;border-bottom:2px solid <?= $tab === $key ? '#C5A46D' : 'transparent' ?>;color:<?= $tab === $key ? '#14243A' : '#586374' ?>;font:600 14px Inter,sans-serif;text-decoration:none;display:flex;gap:8px;align-items:center"><?= $text ?><span style="font-weight:500;color:#586374"><?= $counts[$key] ?? 0 ?></span></a>
<?php endforeach; ?>
</nav></div>
<form method="get" data-auto-submit style="display:flex;flex-wrap:wrap;gap:12px"><input type="hidden" name="tab" value="<?= $tab ?>">
<div style="flex:2 1 280px"><span style="position:relative;display:block"><label for="ms" class="sr">Search your properties</label><input id="ms" name="q" type="search" class="fld" placeholder="Search by name or location" value="<?= e($search) ?>" style="<?= FIELD_STYLE ?>padding-left:42px"><span style="position:absolute;left:14px;top:14px;pointer-events:none;color:#586374"><?= icon('search', 18) ?></span></span></div>
<?= locationFilters($filter, ['district'], 'flex:1 1 180px', false) ?>
<div style="flex:1 1 180px"><label for="so" class="sr">Sort by</label><span style="position:relative;display:block"><select id="so" name="sort" class="fld" style="<?= FIELD_STYLE ?>appearance:none;padding-right:38px">
<?php foreach ($sorts as $key => [$text]): ?>
<option value="<?= $key ?>"<?= $sort === $key ? ' selected' : '' ?>><?= $text ?></option>
<?php endforeach; ?>
</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374"><?= icon('chevron', 18) ?></span></span></div></form></section>

<?php if ($properties): ?>
<div data-refresh="list" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(320px,100%),1fr));gap:22px">
<?php foreach ($properties as $property): ?>
<?php
    $isOpen = $property['status'] === 'available' && $property['is_open'];
    $pending = $property['pending_requests'];
?>
<article class="pc" style="<?= CARD_STYLE ?>overflow:hidden;display:flex;flex-direction:column"><div style="position:relative;overflow:hidden"><img src="<?= e(url($property['cover'])) ?>" alt="<?= e($property['title']) ?>, exterior" loading="lazy" style="display:block;width:100%;aspect-ratio:3 / 2;object-fit:cover"><span style="position:absolute;left:12px;top:12px"><?= propertyBadge($property['status']) ?></span></div>
<div style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;flex:1"><div style="display:flex;justify-content:space-between;gap:12px;align-items:baseline"><h2 style="margin:0;<?= TITLE_FONT ?>font-size:17px;color:#14243A;overflow-wrap:anywhere"><?= e($property['title']) ?></h2><span style="<?= TITLE_FONT ?>font-size:17px;color:#14243A;white-space:nowrap"><?= money($property['rent']) ?><span style="font:400 13px Inter,sans-serif;color:#586374"> /mo</span></span></div><span style="display:flex;align-items:center;gap:6px;font-size:13.5px;color:#586374"><?= icon('location', 16) ?><?= e(shortPlace($property)) ?></span><?= propertyFacts($property['bedrooms'], $property['bathrooms'], $property['floor_area']) ?></div>
<div style="padding:6px 20px;min-height:60px;border-top:1px solid #E5E3DC;display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:14px">
<?php if ($property['status'] === 'occupied'): ?>
<span style="color:#586374">Closed to requests while occupied</span>
<?php else: ?>
<span style="color:#1C2636">Open to requests</span>
<form method="post" action="<?= url('actions/property-toggle.php') ?>" style="display:flex"><?= csrfField() ?><input type="hidden" name="id" value="<?= $property['id'] ?>"><input type="hidden" name="open" value="<?= $isOpen ? 0 : 1 ?>"><input type="hidden" name="list_filter" value="<?= e(http_build_query($filter)) ?>"><button type="submit" role="switch" aria-checked="<?= $isOpen ? 'true' : 'false' ?>" aria-label="Open <?= e($property['title']) ?> to requests" style="width:52px;height:44px;border:0;background:transparent;padding:8px 0;cursor:pointer"><span style="display:block;position:relative;width:52px;height:28px;border-radius:14px;background:<?= $isOpen ? '#347C78' : '#A3ABB6' ?>"><span style="position:absolute;top:3px;left:<?= $isOpen ? '27px' : '3px' ?>;width:22px;height:22px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3)"></span></span></button></form>
<?php endif; ?>
</div>
<div style="padding:8px 12px 8px 20px;border-top:1px solid #E5E3DC;display:flex;align-items:center;justify-content:space-between;gap:8px"><a class="ln" href="<?= e(url('landlord/requests.php?q=' . urlencode($property['title']))) ?>" style="min-height:44px;display:flex;align-items:center;font-size:14px;font-weight:600;text-decoration:none"><?= $pending ? $pending . ($pending === 1 ? ' request' : ' requests') . ' to review' : 'No open requests' ?></a><span style="display:flex"><a class="ib" href="<?= url('property.php?id=' . $property['id']) ?>" aria-label="View details" title="View details" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('eye', 19) ?></a><a class="ib" href="<?= url('landlord/property-form.php?id=' . $property['id']) ?>" aria-label="Edit property" title="Edit property" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('edit', 19) ?></a><button type="button" class="ib" aria-label="Delete property" title="Delete property" data-open-dialog="delete-dialog" data-fill-id="<?= $property['id'] ?>" data-fill-title="Delete <?= e($property['title']) ?>?" data-fill-text="<?= $property['has_history'] ? 'The listing will be removed and its open requests closed. Its past rentals stay in your records.' : 'The listing, its photos and its open requests will be removed. This can&#039;t be undone.' ?>" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('delete', 19) ?></button></span></div></article>
<?php endforeach; ?>
</div>
<?php else: ?>
<div data-refresh="list" style="<?= CARD_STYLE ?>padding:72px 24px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:10px"><?= icon('properties', 34, '#C5A46D') ?><div style="<?= TITLE_FONT ?>font-size:18px;color:#14243A">No properties in this view</div><p style="margin:0 0 8px;font-size:14.5px;color:#586374">Clear the search, or add a property to this list.</p><a class="bs" href="<?= url('landlord/properties.php') ?>" style="<?= buttonStyle('secondary') ?>">Clear search</a></div>
<?php endif; ?>

<dialog id="delete-dialog" aria-labelledby="delete-title" style="width:calc(100% - 40px);max-width:460px;box-sizing:border-box;border:0;background:#fff;color:#1C2636;border-radius:12px;padding:28px;box-shadow:0 30px 80px -20px rgba(20,36,58,.6)"><span style="width:44px;height:44px;border-radius:50%;background:#F8EAE8;color:#9C3B34;display:flex;align-items:center;justify-content:center"><?= icon('delete', 22) ?></span><h2 id="delete-title" data-fill="title" style="margin:18px 0 8px;<?= TITLE_FONT ?>font-size:20px;color:#14243A;overflow-wrap:anywhere"></h2><p data-fill="text" style="margin:0;font-size:14.5px;line-height:1.55;color:#586374"></p>
<form method="post" action="<?= url('actions/property-delete.php') ?>" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;margin-top:24px"><?= csrfField() ?><input type="hidden" name="id" data-fill="id"><button type="button" class="bs" data-close-dialog style="<?= buttonStyle('secondary') ?>">Keep property</button><button type="submit" class="bd" style="<?= buttonStyle('danger') ?>">Delete property</button></form></dialog>
<?php
require __DIR__ . '/../includes/app-footer.php';
