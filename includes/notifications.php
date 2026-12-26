<?php
// Adds a message to a user's bell menu.
function notify(int $userId, string $title, string $message, string $link): void
{
    db()->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $title, mb_substr($message, 0, 255), $link]);
}

function notifyAdmins(string $title, string $message, string $link): void
{
    foreach (db()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
        notify($adminId, $title, $message, $link);
    }
}

// The newest messages for the bell menu: all unread ones come first.
function latestNotifications(int $userId): array
{
    $query = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read, created_at DESC, id DESC LIMIT 6');
    $query->execute([$userId]);

    return $query->fetchAll();
}
