<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/properties.php';
require __DIR__ . '/../includes/uploads.php';
require_once __DIR__ . '/../includes/notifications.php';
$currentUser = requireRole('landlord', 'admin');
$landlordId = $currentUser['role'] === 'admin' ? null : $currentUser['id'];
$listPage = $currentUser['role'] . '/properties.php';
requireForm($listPage);

$propertyId = toId($_POST['id'] ?? '');
$title = findOwnProperty($propertyId, $landlordId)['title'] ?? '';
$problem = deleteProperty($propertyId, $landlordId);

$problem === '' ? setFlash('success', $title . ' was deleted') : setFlash('error', $problem);
redirect($listPage);
