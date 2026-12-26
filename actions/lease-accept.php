<?php
// A tenant accepts a lease. This creates the rental.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/requests.php';
$currentUser = requireRole('tenant');
$requestId = toId($_POST['id'] ?? '');
$leasePage = 'tenant/lease.php?id=' . $requestId;
requireForm($leasePage);

$problem = postText('agree') === '1'
    ? acceptLease($requestId, $currentUser, postText('rent'))
    : 'Tick the box to show that you agree to the lease.';

if ($problem !== '') {
    setFlash('error', $problem);
    redirect($leasePage);
}
setFlash('success', 'Lease accepted. Welcome to your new home!');
redirect('tenant/rental.php');
