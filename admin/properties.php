<?php
// Every landlord's properties.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/list-parts.php';
$currentUser = requireRole('admin');

$pageTitle = 'Properties';
$activePage = 'properties';
require __DIR__ . '/../includes/app-header.php';
$perPage = 10;
$onDashboard = false;
require __DIR__ . '/../includes/property-table.php';
require __DIR__ . '/../includes/app-footer.php';
