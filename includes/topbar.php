<?php
// The white bar at the top. Included by app-header.php.
$hasNews = in_array(0, array_column($notifications, 'is_read'), true);
$panelStyle = 'position:absolute;right:0;top:54px;z-index:20;background:#FFFFFF;border:1px solid #E5E3DC;border-radius:10px;box-shadow:0 18px 44px -16px rgba(20,36,58,.35);padding:8px;';
$menuLinkStyle = 'display:flex;align-items:center;gap:11px;min-height:44px;padding:0 12px;border-radius:6px;font-size:14px;text-decoration:none;color:#1C2636';
?>
<header class="top" style="min-height:80px;padding:0 36px;background:#FFFFFF;border-bottom:1px solid #E5E3DC;display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px">
<span class="hm" style="margin-left:-12px"><button type="button" class="ib" id="sidebar-toggle" aria-controls="sidebar" aria-expanded="true" aria-label="Collapse or expand sidebar" title="Collapse or expand sidebar" style="width:44px;height:44px;flex:none;display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:6px;background:transparent;color:#586374;cursor:pointer;padding:0"><?= icon('sidebar', 19) ?></button></span>
<div class="ttl" style="flex:1 1 200px;min-width:0"><nav aria-label="Breadcrumb" style="font-size:12.5px;color:#586374;display:flex;gap:7px"><span><?= e($role['name']) ?></span><span aria-hidden="true">/</span><span style="color:#1C2636"><?= e($pageSection) ?></span></nav><div style="margin-top:3px;font-family:Manrope,'Segoe UI',sans-serif;font-weight:700;font-size:19px;color:#14243A"><?= e($pageTitle) ?></div></div>
<form class="hm" method="get" action="<?= url($role['searchPage'] ?? '') ?>" role="search" style="flex:0 1 330px"><span style="position:relative;display:block"><label for="gs" class="sr">Search EstateFlow</label><input id="gs" name="q" type="search"<?= isset($role['searchPage']) ? '' : ' disabled' ?> class="fld" placeholder="<?= e($role['search']) ?>" style="width:100%;height:46px;padding:0 14px 0 42px;border:1px solid #C9CBCD;border-radius:6px;background:#FFFFFF;color:#1C2636;font:400 14.5px Inter,sans-serif"><span style="position:absolute;left:14px;top:14px;pointer-events:none;color:#586374"><?= icon('search', 18) ?></span></span></form>

<div style="position:relative"><button type="button" class="ib" data-menu-button="notifications-menu" aria-controls="notifications-menu" aria-expanded="false" aria-label="Notifications<?= $hasNews ? ', you have new ones' : '' ?>" title="Notifications" style="width:44px;height:44px;flex:none;display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:6px;background:transparent;cursor:pointer;padding:0;color:#14243A"><?= icon('bell', 21) ?></button><?php if ($hasNews): ?><span aria-hidden="true" style="position:absolute;right:11px;top:10px;width:9px;height:9px;border-radius:50%;background:#C5A46D;border:2px solid #fff;box-sizing:content-box"></span><?php endif; ?>
<div id="notifications-menu" hidden style="<?= $panelStyle ?>width:310px;max-height:70vh;overflow-y:auto">
<?php if ($notifications): ?>
<form method="post" action="<?= url('actions/notification-open.php') ?>"><?= csrfField() ?>
<?php foreach ($notifications as $index => $notification): ?>
<button type="submit" name="id" value="<?= $notification['id'] ?>" class="ib" style="display:block;width:100%;padding:12px;border:0;border-top:<?= $index === 0 ? '0' : '1px solid #E5E3DC' ?>;background:transparent;font-family:inherit;text-align:left;cursor:pointer;overflow-wrap:anywhere"><span style="display:flex;gap:8px;align-items:center;font-size:14px;font-weight:600;color:#14243A"><?= e($notification['title']) ?><?php if (!$notification['is_read']): ?><span style="width:8px;height:8px;flex:none;border-radius:50%;background:#C5A46D"></span><span class="sr">New</span><?php endif; ?></span><span style="display:block;margin-top:3px;font-size:13px;line-height:1.45;color:#586374"><?= e($notification['message']) ?></span><span style="display:block;margin-top:3px;font-size:12.5px;color:#586374"><?= date('j M, H:i', strtotime($notification['created_at'])) ?></span></button>
<?php endforeach; ?>
<?php if ($hasNews): ?>
<button type="submit" name="id" value="all" class="ib" style="width:100%;min-height:44px;border:0;border-top:1px solid #E5E3DC;background:transparent;color:#285F5C;font:600 14px Inter,sans-serif;cursor:pointer">Mark all as read</button>
<?php endif; ?>
</form>
<?php endif; ?>
<?php if (!$notifications): ?>
<div style="padding:12px;font-size:13px;line-height:1.45;color:#586374">You have no notifications.</div>
<?php endif; ?>
</div></div>

<div style="position:relative"><button type="button" class="ib" data-menu-button="profile-menu" aria-controls="profile-menu" aria-expanded="false" aria-label="Account menu" style="display:flex;align-items:center;gap:11px;min-height:48px;padding:0 8px;border:0;border-radius:7px;background:transparent;cursor:pointer;font-family:inherit;text-align:left;color:#586374"><?php if (!empty($currentUser['avatar'])): ?><img src="<?= url($currentUser['avatar']) ?>" alt="" style="width:38px;height:38px;flex:none;border-radius:50%;object-fit:cover"><?php else: ?><span aria-hidden="true" style="width:38px;height:38px;flex:none;border-radius:50%;background:#14243A;color:#E3CB9F;display:inline-flex;align-items:center;justify-content:center;font-size:14px;font-weight:600"><?= e(initials($currentUser['first_name'], $currentUser['last_name'])) ?></span><?php endif; ?><span class="hm" style="display:flex;flex-direction:column;gap:2px"><span style="font-size:14px;font-weight:600;color:#14243A"><?= e($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?></span><span style="font-size:12.5px;color:#586374"><?= e($role['label']) ?></span></span><?= icon('chevron', 17) ?></button>
<div id="profile-menu" hidden style="<?= $panelStyle ?>width:210px;display:flex;flex-direction:column">
<a class="ib" href="<?= url('account/profile.php') ?>" style="<?= $menuLinkStyle ?>"><?= icon('users', 18, '#586374') ?>My profile</a>
<a class="ib" href="<?= url('account/settings.php') ?>" style="<?= $menuLinkStyle ?>"><?= icon('settings', 18, '#586374') ?>Account settings</a>
<button type="submit" form="logout-form" class="ib" style="<?= $menuLinkStyle ?>;border:0;background:transparent;font-family:inherit;text-align:left;cursor:pointer"><?= icon('logout', 18, '#586374') ?>Logout</button>
</div></div>
</header>
