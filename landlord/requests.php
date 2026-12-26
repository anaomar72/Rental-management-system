<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/form-fields.php';
require __DIR__ . '/../includes/requests.php';
$currentUser = requireRole('landlord');

$landlordId = $currentUser['id'];
$listPath = 'landlord/requests.php';
require __DIR__ . '/../includes/requests-page.php';
