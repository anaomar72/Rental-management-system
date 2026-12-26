<?php
// Closes what public-header.php opened and shows the dark footer.
$headingStyle = 'margin:0 0 8px;font-size:14px;font-weight:600;color:#fff';
$linkStyle = 'display:flex;align-items:center;min-height:40px;background:transparent!important;font-size:14.5px;color:#BAC4D1;text-decoration:none';
?>
</main><?= $hasSidebar ? '</div>' : '' ?><footer style="background:#1C2636"><div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:64px 32px 32px"><div style="display:flex;flex-wrap:wrap;gap:40px 48px"><div style="flex:2 1 280px"><?= logo('#FFFFFF') ?><p style="margin:18px 0 0;max-width:320px;font-size:14.5px;line-height:1.6;color:#BAC4D1">Rental homes and the tools to manage them.</p></div>
<div style="flex:1 1 150px"><h3 style="<?= $headingStyle ?>">Tenants</h3><a class="nv" href="<?= url('index.php#featured') ?>" style="<?= $linkStyle ?>">Find a home</a><a class="nv" href="<?= url('index.php#how') ?>" style="<?= $linkStyle ?>">How it works</a><a class="nv" href="<?= url('tenant/requests.php') ?>" style="<?= $linkStyle ?>">My requests</a></div>
<div style="flex:1 1 150px"><h3 style="<?= $headingStyle ?>">Landlords</h3><a class="nv" href="<?= url('register.php?role=landlord') ?>" style="<?= $linkStyle ?>">List a property</a><a class="nv" href="<?= url('landlord/properties.php') ?>" style="<?= $linkStyle ?>">Manage properties</a><a class="nv" href="<?= url('landlord/requests.php') ?>" style="<?= $linkStyle ?>">Rental requests</a></div>
<div style="flex:1 1 150px"><h3 style="<?= $headingStyle ?>">Contact</h3><a class="nv" href="mailto:<?= e(CONTACT_EMAIL) ?>" style="<?= $linkStyle ?>"><?= e(CONTACT_EMAIL) ?></a><a class="nv" href="tel:<?= e(CONTACT_PHONE) ?>" style="<?= $linkStyle ?>"><?= e(CONTACT_PHONE) ?></a></div></div>
<div style="margin-top:48px;padding-top:22px;border-top:1px solid rgba(255,255,255,.14);display:flex;flex-wrap:wrap;gap:8px 24px;justify-content:space-between;font-size:13.5px;color:#A9B4C2"><span>© <?= date('Y') ?> <?= e(APP_NAME) ?></span></div></div></footer></div>
<?php require __DIR__ . '/toast.php'; ?>
</body>
</html>
