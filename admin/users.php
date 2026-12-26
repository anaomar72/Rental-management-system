<?php
// Every account: search, suspend, reactivate and delete.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/list-parts.php';
$currentUser = requireRole('admin');

const USERS_PER_PAGE = 10;
$tabs = ['all' => 'All', 'tenant' => 'Tenants', 'landlord' => 'Landlords', 'admin' => 'Admins', 'suspended' => 'Suspended'];
$filter = ['show' => readChoice('show', $tabs), 'q' => readSearch()];

$like = '%' . addcslashes($filter['q'], '%_\\') . '%';
$matches = "(CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";

$query = db()->prepare("SELECT COUNT(*) AS `all`, SUM(role = 'tenant') AS tenant, SUM(role = 'landlord') AS landlord,
                               SUM(role = 'admin') AS admin, SUM(status = 'suspended') AS suspended FROM users u WHERE $matches");
$query->execute([$like, $like, $like]);
$counts = array_map('intval', $query->fetch());
$total = $counts[$filter['show']];
$page = min(max(1, toId($_GET['page'] ?? '')), max(1, (int) ceil($total / USERS_PER_PAGE)));

$only = match ($filter['show']) {
    'all'       => '',
    'suspended' => " AND u.status = 'suspended'",
    default     => " AND u.role = '" . $filter['show'] . "'",   // readChoice() only lets our own tab names through
};
$query = db()->prepare(
    "SELECT u.id, u.role, u.first_name, u.last_name, u.username, u.email, u.status, u.created_at,
            (SELECT COUNT(*) FROM properties p WHERE p.landlord_id = u.id) AS property_count,
            (SELECT COUNT(*) FROM rental_requests r WHERE r.tenant_id = u.id) AS request_count,
            EXISTS (SELECT 1 FROM password_resets w WHERE w.user_id = u.id AND w.code_hash IS NULL) AS wants_reset
     FROM users u WHERE $matches$only ORDER BY u.created_at DESC, u.id DESC LIMIT ? OFFSET ?"
);
$query->execute([$like, $like, $like, USERS_PER_PAGE, ($page - 1) * USERS_PER_PAGE]);
$users = $query->fetchAll();

$pageTitle = 'Users';
$activePage = 'users';
require __DIR__ . '/../includes/app-header.php';
$cell = TABLE_CELL_STYLE;
$backTo = '<input type="hidden" name="list_filter" value="' . e(http_build_query($filter + ['page' => $page])) . '">';
?>
<div style="display:flex;flex-wrap:wrap;gap:18px;justify-content:space-between;align-items:flex-end"><?= pageHeading('Users', 'Add accounts, correct details, reset passwords, or suspend someone.') ?><a class="bt" href="<?= url('admin/user-form.php') ?>" style="<?= buttonStyle('teal') ?>"><?= icon('plus', 18) ?>Add user</a></div>
<section style="<?= CARD_STYLE ?>min-width:0;overflow:hidden"><?= tabRow($tabs, $counts, 'show', $filter, 'admin/users.php') ?>
<form method="get" style="padding:18px 24px;display:flex;flex-wrap:wrap;gap:12px"><input type="hidden" name="show" value="<?= $filter['show'] ?>"><?= searchBox('Search by name, username or email', $filter['q']) ?></form>
<?php if ($users): ?>
<div class="scr" style="overflow-x:auto"><table class="t" style="width:100%;min-width:960px"><?= tableHead(['User' => '30%', 'Username' => '16%', 'Role' => '10%', 'Records' => '14%', 'Joined' => '11%', 'Status' => '9%', 'Actions' => '10%;text-align:right']) ?><tbody>
<?php foreach ($users as $user): ?>
<?php
    $name = $user['first_name'] . ' ' . $user['last_name'];
    $records = $user['property_count'] + $user['request_count'];
    $word = $user['role'] === 'landlord' ? ['property', 'properties'] : ['request', 'requests'];
    $isActive = $user['status'] === 'active';
?>
<tr class="rw"><th scope="row" style="<?= $cell ?>"><div style="display:flex;align-items:center;gap:11px"><span aria-hidden="true" style="width:36px;height:36px;flex:none;border-radius:50%;background:#E8ECF2;color:#14243A;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600"><?= e(initials($user['first_name'], $user['last_name'])) ?></span><div><div style="font-weight:600;color:#14243A"><?= e($name) ?></div><div style="margin-top:3px;font-size:13px;color:#586374"><?= e($user['email']) ?></div><?php if ($user['wants_reset']): ?><a class="ln" href="<?= url('admin/user-form.php?id=' . $user['id'] . '#reset-code') ?>" style="display:inline-block;margin-top:4px;font-size:13px;font-weight:600;color:#74581F;text-decoration:none">Reset requested</a><?php endif; ?></div></div></th><td style="<?= $cell ?>"><?= e($user['username']) ?></td><td style="<?= $cell ?>"><?= ucfirst($user['role']) ?></td><td style="<?= $cell ?>color:#586374"><?= $records ? $records . ' ' . $word[$records === 1 ? 0 : 1] : 'None' ?></td><td style="<?= $cell ?>color:#586374"><?= shortDate($user['created_at']) ?></td><td style="<?= $cell ?>"><?= statusBadge($user['status']) ?></td><td style="<?= $cell ?>padding-top:6px;padding-bottom:6px"><div style="display:flex;justify-content:flex-end">
<?php if ($user['id'] !== $currentUser['id'] && $records === 0): ?>
<button type="button" class="ib" data-open-dialog="delete-dialog" data-fill-id="<?= $user['id'] ?>" data-fill-title="Delete <?= e($name) ?>?" data-fill-text="The account will be removed. This can't be undone." aria-label="Delete <?= e($name) ?>" title="Delete user" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('delete', 19) ?></button>
<?php endif; ?>
<?php if ($user['id'] !== $currentUser['id']): ?>
<button type="button" class="ib" data-open-dialog="<?= $isActive ? 'suspend-dialog' : 'reactivate-dialog' ?>" data-fill-id="<?= $user['id'] ?>" data-fill-title="<?= ($isActive ? 'Suspend ' : 'Reactivate ') . e($name) ?>?" data-fill-text="<?= $isActive ? 'This person is signed out and cannot sign in again until you reactivate the account.' . ($user['role'] === 'landlord' ? ' Their homes are hidden from tenants.' : '') : 'This person can sign in again.' ?>" aria-label="<?= ($isActive ? 'Suspend ' : 'Reactivate ') . e($name) ?>" title="<?= $isActive ? 'Suspend' : 'Reactivate' ?>" style="<?= ICON_BUTTON_STYLE ?>"><?= icon($isActive ? 'block' : 'check', 19) ?></button>
<?php endif; ?>
<a class="ib" href="<?= url('admin/user-form.php?id=' . $user['id']) ?>" aria-label="Edit <?= e($name) ?>" title="Edit user" style="<?= ICON_BUTTON_STYLE ?>"><?= icon('edit', 19) ?></a>
</div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?>
<?= emptyState('users', 'No users here', 'Try another name, or choose another tab.', '<a class="bs" href="' . url('admin/users.php') . '" style="' . buttonStyle('secondary') . '">Show everyone</a>') ?>
<?php endif; ?>
<?= listFooter($page, USERS_PER_PAGE, $total, 'admin/users.php', $filter, 'user', 'users') ?></section>

<?php foreach ([
    ['suspend-dialog', 'block', 'bad', 'user-status.php', 'suspended', 'danger', 'bd', 'Suspend user'],
    ['reactivate-dialog', 'check', 'good', 'user-status.php', 'active', 'teal', 'bt', 'Reactivate user'],
    ['delete-dialog', 'delete', 'bad', 'user-delete.php', '', 'danger', 'bd', 'Delete user'],
] as [$id, $iconName, $tone, $action, $status, $kind, $class, $button]): ?>
<?= dialogStart($id, $iconName, $tone, '', '', 'actions/' . $action) . $backTo ?><input type="hidden" name="id" data-fill="id"><input type="hidden" name="status" value="<?= $status ?>"><div style="<?= DIALOG_BUTTONS_STYLE ?>"><button type="button" class="bs" data-close-dialog style="<?= buttonStyle('secondary') ?>">Cancel</button><button type="submit" class="<?= $class ?>" style="<?= buttonStyle($kind) ?>"><?= $button ?></button></div></form></dialog>
<?php endforeach; ?>
<?php
require __DIR__ . '/../includes/app-footer.php';
