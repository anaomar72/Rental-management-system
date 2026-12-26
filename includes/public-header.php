<?php
// Opens the public pages that visitors see before login. Needs $pageTitle.
// The homepage also sets $hasSidebar = true, which adds the left sidebar.
require __DIR__ . '/head.php';
$linkStyle = 'display:flex;align-items:center;min-height:44px;font-size:15px;font-weight:500;color:#14243A;text-decoration:none';
$signedInUser = currentUser();
$hasSidebar ??= false;
?>
<div<?= $hasSidebar ? ' class="with-sidebar"' : '' ?> style="background:#FAF9F6"><header style="position:relative;background:#FAF9F6"><div class="pd header-row" style="max-width:1240px;margin:0 auto;width:100%;padding:20px 32px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 32px"><a href="<?= url('index.php') ?>" aria-label="EstateFlow home" style="text-decoration:none"><?= logo('#14243A', 32, 20) ?></a><nav class="hm" aria-label="Main" style="display:flex;gap:30px;margin-left:26px"><a class="ln" href="<?= url('index.php#featured') ?>" style="<?= $linkStyle ?>">Find a home</a><a class="ln" href="<?= url('index.php#benefits') ?>" style="<?= $linkStyle ?>">For landlords</a><a class="ln" href="<?= url('index.php#how') ?>" style="<?= $linkStyle ?>">How it works</a></nav><div class="header-buttons" style="margin-left:auto;display:flex;align-items:center;gap:14px"><?php if ($signedInUser): ?><a class="bp" href="<?= url(dashboardPath($signedInUser['role'])) ?>" style="<?= buttonStyle('primary') ?>">My dashboard</a><?php else: ?><span class="hm"><a class="ln" href="<?= url('login.php') ?>" style="<?= $linkStyle ?>">Sign in</a></span><a class="bp" href="<?= url('register.php') ?>" style="<?= buttonStyle('primary') ?>">Create account</a><?php endif; ?>
<div class="phone-menu"><button type="button" class="ib" data-menu-button="site-menu" aria-controls="site-menu" aria-expanded="false" aria-label="Menu" style="<?= ICON_BUTTON_STYLE ?>;border:1px solid #CFCFCB;color:#14243A"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
<nav id="site-menu" aria-label="Menu" hidden style="position:absolute;left:16px;right:16px;top:calc(100% - 8px);z-index:20;background:#FFFFFF;border:1px solid #E5E3DC;border-radius:10px;box-shadow:0 18px 44px -16px rgba(20,36,58,.35);padding:14px;display:flex;flex-direction:column;gap:14px"><div>
<?php foreach (['Find a home' => 'index.php#featured', 'For landlords' => 'index.php#benefits', 'How it works' => 'index.php#how'] as $text => $link): ?>
<a class="ib" href="<?= url($link) ?>" style="<?= $linkStyle ?>;padding:0 12px;border-radius:7px"><?= $text ?></a>
<?php endforeach; ?>
<?php if (!$hasSidebar && !$signedInUser): ?>
<a class="ib" href="<?= url('login.php') ?>" style="<?= $linkStyle ?>;padding:0 12px;border-radius:7px">Sign in</a>
<a class="ib" href="<?= url('register.php') ?>" style="<?= $linkStyle ?>;padding:0 12px;border-radius:7px">Create account</a>
<?php endif; ?>
</div>
<?php if ($hasSidebar) { require __DIR__ . '/home-sidebar.php'; } ?>
</nav></div></div></div></header>
<?php if ($hasSidebar): ?>
<div class="home-layout"><aside class="home-side" aria-label="Homepage sidebar"><nav aria-label="Explore"><?php require __DIR__ . '/home-sidebar.php'; ?></nav></aside>
<?php endif; ?>
<main>
