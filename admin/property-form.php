<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/form-fields.php';
$currentUser = requireRole('admin');

$landlordId = null;   // an admin can edit every landlord's homes
$listPage = 'admin/properties.php';
require __DIR__ . '/../includes/property-form.php';
