<?php
// The admin's "Property management" table. Needs $perPage and $onDashboard.
require_once __DIR__ . '/location-fields.php';
$statuses = ['' => 'Any availability', 'available' => 'Available', 'occupied' => 'Occupied', 'maintenance' => 'Maintenance', 'archived' => 'Archived'];
$filter = ['q' => readSearch(), 'status' => readChoice('status', $statuses)] + readLocationFilter();

// Archived homes only show when they are chosen in the list.
$where = $filter['status'] === '' ? "p.status <> 'archived'" : 'p.status = ?';
$parameters = $filter['status'] === '' ? [] : [$filter['status']];
if ($filter['city'] !== '') {
    $where .= ' AND d.city_id = ?';
    $parameters[] = $filter['city'];
}
if ($filter['district'] !== '') {
    $where .= ' AND p.district_id = ?';
    $parameters[] = $filter['district'];
}
if ($filter['q'] !== '') {
    $where .= " AND (p.title LIKE ? OR p.area LIKE ? OR d.name LIKE ? OR p.address LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)";
    $like = '%' . addcslashes($filter['q'], '%_\\') . '%';
    array_push($parameters, $like, $like, $like, $like, $like);
}
$from = 'FROM properties p JOIN users u ON u.id = p.landlord_id ' . LOCATION_JOIN . ' WHERE ' . $where;

$query = db()->prepare('SELECT COUNT(*) ' . $from);
$query->execute($parameters);
$total = (int) $query->fetchColumn();
$page = min(max(1, toId($_GET['page'] ?? '')), max(1, (int) ceil($total / $perPage)));

$query = db()->prepare(
    "SELECT p.*, " . LOCATION_COLUMNS . ", CONCAT(u.first_name, ' ', u.last_name) AS landlord_name, EXISTS (SELECT 1 FROM rentals l WHERE l.property_id = p.id) AS has_history,
            (SELECT file_path FROM property_images i WHERE i.property_id = p.id ORDER BY i.is_cover DESC, i.sort_order LIMIT 1) AS cover
     $from ORDER BY p.updated_at DESC, p.id DESC LIMIT ? OFFSET ?"
);
$query->execute([...$parameters, $perPage, ($page - 1) * $perPage]);
$properties = $query->fetchAll();
$cell = TABLE_CELL_STYLE;
?>
<section style="<?= CARD_STYLE ?>min-width:0;overflow:hidden"><div style="padding:24px 24px 18px;display:flex;flex-direction:column;gap:18px"><div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:flex-start"><div><<?= $onDashboard ? 'h2' : 'h1' ?> style="margin:0;<?= TITLE_FONT ?>font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A">Property management</<?= $onDashboard ? 'h2' : 'h1' ?>><p style="margin:4px 0 0;font-size:13.5px;line-height:1.5;color:#586374">Every landlord's homes, the most recently updated first</p></div><a class="bt" href="<?= url('admin/property-form.php') ?>" style="<?= buttonStyle('teal') ?>"><?= icon('plus', 18) ?>Add Property</a></div>
<form method="get" action="<?= url('admin/properties.php') ?>" data-auto-submit style="display:flex;flex-wrap:wrap;gap:12px"><?= searchBox('Search by property, location or landlord', $filter['q']) . locationFilters($filter, ['city', 'district'], 'flex:1 1 160px', false) . choiceBox('status', 'Filter by availability', $statuses, $filter['status']) ?></form></div>
<div<?= $onDashboard ? '' : ' data-refresh="list"' ?>>
<?php if ($properties): ?>
<div class="scr" style="overflow-x:auto"><table class="t" style="width:100%;min-width:960px"><?= tableHead(['Property' => '30%', 'Location' => '14%', 'Landlord' => '16%', 'Monthly rent' => '13%;text-align:right', 'Availability' => '13%', 'Actions' => '14%;text-align:right']) ?><tbody>
<?php foreach ($properties as $property): ?>
<tr class="rw"><th scope="row" style="<?= $cell ?>"><div style="display:flex;align-items:center;gap:14px"><?php if ($property['cover']): ?><img src="<?= e(url($property['cover'])) ?>" alt="" style="width:76px;height:52px;border-radius:5px;object-fit:cover;flex:none"><?php endif; ?><span style="font-weight:600;color:#14243A"><?= e($property['title']) ?></span></div></th><td style="<?= $cell ?>"><?= e(shortPlace($property)) ?></td><td style="<?= $cell ?>"><?= e($property['landlord_name']) ?></td><td style="<?= $cell ?>text-align:right;font-weight:600;color:#14243A;font-variant-numeric:tabular-nums"><?= money($property['rent']) ?></td><td style="<?= $cell ?>"><?= propertyBadge($property['status']) ?></td><td style="<?= $cell ?>padding-top:6px;padding-bottom:6px"><div style="display:flex;justify-content:flex-end"><a class="ib" href="<?= url('property.php?id=' . $property['id']) ?>" aria-label="View <?= e($property['title']) ?>" title="View details" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('eye', 19) ?></a>
<?php if ($property['status'] !== 'archived'): ?>
<a class="ib" href="<?= url('admin/property-form.php?id=' . $property['id']) ?>" aria-label="Edit <?= e($property['title']) ?>" title="Edit property" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('edit', 19) ?></a><button type="button" class="ib" data-open-dialog="delete-dialog" data-fill-id="<?= $property['id'] ?>" data-fill-title="Delete <?= e($property['title']) ?>?" data-fill-text="<?= $property['has_history'] ? 'The listing will be removed and its open requests closed. Its past rentals stay in the records.' : 'The listing, its photos and its open requests will be removed. This can&#039;t be undone.' ?>" aria-label="Delete <?= e($property['title']) ?>" title="Delete property" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('delete', 19) ?></button>
<?php endif; ?>
</div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?>
<?= emptyState('search', 'No properties match these filters', 'Try another district, or clear the filters.', '<a class="bs" href="' . url('admin/properties.php') . '" style="' . buttonStyle('secondary') . '">Clear filters</a>') ?>
<?php endif; ?>
<?php if ($onDashboard): ?>
<div style="padding:8px 24px;border-top:1px solid #E5E3DC"><a class="ln" href="<?= url('admin/properties.php') ?>" style="display:inline-flex;align-items:center;min-height:44px;font-size:14px;font-weight:600;text-decoration:none">See all <?= $total ?> properties</a></div>
<?php else: ?>
<?= listFooter($page, $perPage, $total, 'admin/properties.php', $filter, 'property', 'properties') ?>
<?php endif; ?>
</div></section>
<?= dialogStart('delete-dialog', 'delete', 'bad', '', '', 'actions/property-delete.php') ?>
<input type="hidden" name="id" data-fill="id"><div style="<?= DIALOG_BUTTONS_STYLE ?>"><button type="button" class="bs" data-close-dialog style="<?= buttonStyle('secondary') ?>">Keep property</button><button type="submit" class="bd" style="<?= buttonStyle('danger') ?>">Delete property</button></div></form></dialog>
