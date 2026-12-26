<?php
// A tenant withdraws a request, or declines a lease that was offered.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/requests.php';
$currentUser = requireRole('tenant');
requireForm('tenant/requests.php');

$problem = withdrawRequest(toId($_POST['id'] ?? ''), $currentUser);
setFlash($problem === '' ? 'success' : 'error', $problem === '' ? 'Request withdrawn' : $problem);
redirect('tenant/requests.php');
