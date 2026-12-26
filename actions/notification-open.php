<?php
// Marks a message as read and opens its page, or marks all messages as read.
require __DIR__ . '/../includes/init.php';
$currentUser = requireRole('admin', 'landlord', 'tenant');
$dashboard = dashboardPath($currentUser['role']);
requireForm($dashboard);

if (postText('id') === 'all') {
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$currentUser['id']]);
    setFlash('success', 'All notifications are marked as read');
    redirect($dashboard);
}

$query = db()->prepare('SELECT id, link FROM notifications WHERE id = ? AND user_id = ?');
$query->execute([toId($_POST['id'] ?? ''), $currentUser['id']]);
$notification = $query->fetch();
if ($notification) {
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([$notification['id']]);
}
redirect($notification['link'] ?? $dashboard);
