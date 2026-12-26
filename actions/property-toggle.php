<?php
// The "Open to requests" switch.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/properties.php';
$currentUser = requireRole('landlord');

parse_str(postText('list_filter'), $filter);
$backTo = 'landlord/properties.php?' . http_build_query($filter);
requireForm($backTo);

$open = postText('open') === '1';
$property = findOwnProperty(toId($_POST['id'] ?? ''), $currentUser['id']);

if ($property === null) {
    setFlash('error', 'That property was not found.');
} elseif ($property['status'] === 'occupied') {
    setFlash('error', $property['title'] . ' is occupied, so it stays closed to requests.');
} elseif ($open && hasApprovedRequest($property['id'])) {
    setFlash('error', $property['title'] . ' has an approved tenant, so it stays closed to requests.');
} else {
    // The same rule as the design: closed homes show as Maintenance.
    // "status <> 'occupied'" protects us if a tenant accepts the lease at this very moment.
    db()->prepare("UPDATE properties SET status = ?, is_open = ? WHERE id = ? AND status <> 'occupied'")
        ->execute([$open ? 'available' : 'maintenance', $open ? 1 : 0, $property['id']]);
    setFlash('success', $property['title'] . ($open ? ' is open to requests' : ' is closed to requests'));
}

redirect($backTo);
