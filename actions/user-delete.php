<?php
// An admin deletes an account that has no rental records.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/users.php';
$currentUser = requireRole('admin');

parse_str(postText('list_filter'), $filter);
$backTo = 'admin/users.php?' . http_build_query($filter);
requireForm($backTo);

$problem = deleteUser(toId($_POST['id'] ?? ''), $currentUser['id']);
setFlash($problem === '' ? 'success' : 'error', $problem ?: 'Account deleted');
redirect($backTo);
