<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/form-fields.php';
$currentUser = requireRole('landlord');

$landlordId = $currentUser['id'];
$listPage = 'landlord/properties.php';
require __DIR__ . '/../includes/property-form.php';
