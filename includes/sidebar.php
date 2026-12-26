<?php
// The navy sidebar. Included by app-header.php.
$linkStyle = 'display:flex;align-items:center;gap:13px;min-height:46px;padding:0 14px;border-radius:7px;text-decoration:none;white-space:nowrap;font-size:14.5px;';
?>
<aside class="side" id="sidebar" style="width:252px;flex:none;background:#14243A;padding:26px 16px 20px;display:flex;flex-direction:column;gap:34px;transition:width .2s">
<a href="<?= url('index.php') ?>" aria-label="EstateFlow home" style="text-decoration:none;padding:0 8px;display:block;overflow:hidden"><?= logo('#FFFFFF') ?></a>
<nav data-refresh="menu" aria-label="Main" style="display:flex;flex-direction:column;gap:4px">
<?php foreach ($role['menu'] as $item): ?>
<?php
    $isActive = $item['key'] === $activePage;
    $count = $menuCounts[$item['key']] ?? 0;
?>
<a class="nv" href="<?= url($item['link']) ?>" aria-label="<?= e($item['text']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?> style="<?= $linkStyle . ($isActive ? 'font-weight:600;color:#FFFFFF;background:rgba(255,255,255,.09)' : 'font-weight:500;color:#BAC4D1;background:transparent') ?>"><?= icon($item['icon'], 20, $isActive ? '#C5A46D' : 'currentColor') ?><span><?= e($item['text']) ?></span><?php if ($count > 0): ?><span class="sx" style="margin-left:auto;min-width:24px;padding:3px 7px;border-radius:5px;background:rgba(197,164,109,.18);color:#E3CB9F;font-size:12px;font-weight:600;text-align:center"><?= (int) $count ?></span><?php endif; ?></a>
<?php endforeach; ?>
</nav>
<div class="sx" style="margin-top:auto;border-top:1px solid rgba(255,255,255,.12);padding-top:14px"><button type="submit" form="logout-form" class="nv" aria-label="Logout" style="<?= $linkStyle ?>width:100%;border:0;background:transparent;font-family:inherit;text-align:left;cursor:pointer;font-weight:500;color:#BAC4D1"><?= icon('logout') ?><span>Logout</span></button></div>
<?php // Logging out changes data, so it is a form. Both Logout buttons use it. ?>
<form id="logout-form" method="post" action="<?= url('logout.php') ?>" hidden><?= csrfField() ?></form>
</aside>
