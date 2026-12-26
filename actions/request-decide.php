<?php
// A landlord or an admin approves or rejects a request, or cancels an approval.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/requests.php';
$currentUser = requireRole('landlord', 'admin');

parse_str(postText('list_filter'), $filter);
$requestId = toId($_POST['id'] ?? '');
$backTo = $currentUser['role'] . '/requests.php?' . http_build_query(['id' => $requestId] + $filter);
if (($filter['from'] ?? '') === 'dashboard') {
    $backTo = dashboardPath($currentUser['role']);
}
requireForm($backTo);

$decision = postText('decision');
$problem = match ($decision) {
    'approve' => approveRequest($requestId, $currentUser),
    'reject'  => rejectRequest($requestId, $currentUser, postText('reason')),
    default   => 'That did not work. Please try again.',
};

if ($problem !== '') {
    setFlash('error', $problem);
} else {
    setFlash('success', $decision === 'approve' ? 'Request approved. The tenant can now accept the lease.' : 'Request rejected. The tenant has been told.');
}
redirect($backTo);
