<?php
// An admin suspends or reactivates an account.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/users.php';
$currentUser = requireRole('admin');

parse_str(postText('list_filter'), $filter);
$backTo = 'admin/users.php?' . http_build_query($filter);
requireForm($backTo);

$status = postText('status') === 'active' ? 'active' : 'suspended';
$problem = setUserStatus(toId($_POST['id'] ?? ''), $status, $currentUser['id']);

setFlash($problem === '' ? 'success' : 'error', $problem ?: ($status === 'active' ? 'Account reactivated' : 'Account suspended'));
redirect($backTo);
