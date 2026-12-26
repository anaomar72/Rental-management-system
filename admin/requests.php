<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/form-fields.php';
require __DIR__ . '/../includes/requests.php';
$currentUser = requireRole('admin');

$landlordId = null;   // an admin sees every landlord's requests
$listPath = 'admin/requests.php';
require __DIR__ . '/../includes/requests-page.php';
