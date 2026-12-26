<?php
// The public homepage.
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/form-fields.php';
require __DIR__ . '/includes/homes.php';

$filter = ['q' => '', 'city' => '', 'district' => '', 'type' => '', 'max' => '', 'beds' => ''];
$newestHomes = findOpenHomes($filter, 3)['homes'];

$kinds = [
    ['Villa', 'Villas', 'Gardens, pools and room for family', 'villa-pool.jpg'],
    ['Apartment', 'Apartments', 'Balconies close to work and transit', 'apartment-block.jpg'],
    ['Townhouse', 'Townhouses', 'Your own front door in the old town', 'townhouses.jpg'],
    ['Loft', 'Lofts', 'High ceilings in converted warehouses', 'brick-lofts.jpg'],
];
$steps = [
    ['Search', 'Filter by district, rent and size.'],
    ['Request', 'Send one request with your move-in date and lease term.'],
    ['Get an answer', 'The landlord approves or rejects it, and you see the status change.'],
    ['Move in', 'Your lease, rent and history stay in one account.'],
];
$landlordBenefits = ['Add a property and publish it in one form', 'Compare tenant requests side by side, then approve or reject', 'Open or close a listing with one switch', 'See what is earning and what is empty'];
$tenantBenefits = ['The full monthly rent on every listing', 'One request form, used for any home', 'Pending, approved or rejected, shown as it happens', 'Your lease dates and rental history in one place'];

$sectionTitle = 'margin:0;' . TITLE_FONT . 'font-size:clamp(28px,3vw,40px);line-height:1.15;letter-spacing:-.03em;color:#14243A;text-wrap:balance';
$bigButton = 'min-height:50px;padding:0 24px';

// One of the three homes under "Homes ready to rent now".
$homeCard = function (array $home, int $photoHeight): string {
    $link = url('property.php?id=' . $home['id']);

    return '<article class="pc" style="display:flex;flex-direction:column;min-width:0"><a href="' . $link . '" style="display:block;overflow:hidden;border-radius:10px;text-decoration:none"><img src="' . e(url($home['cover'])) . '" alt="' . e($home['title']) . ', exterior" style="display:block;width:100%;height:' . $photoHeight . 'px;object-fit:cover"></a>'
        . '<div style="padding-top:16px;display:flex;flex-direction:column;gap:9px"><div style="display:flex;justify-content:space-between;gap:12px;align-items:baseline"><h3 style="margin:0;' . TITLE_FONT . 'font-size:19px;overflow-wrap:anywhere"><a class="ln" href="' . $link . '" style="color:#14243A;text-decoration:none">' . e($home['title']) . '</a></h3><span style="' . TITLE_FONT . 'font-size:19px;color:#14243A;white-space:nowrap">' . money($home['rent']) . '<span style="font:400 14px Inter,sans-serif;color:#586374"> /mo</span></span></div>'
        . '<span style="display:flex;align-items:center;gap:6px;font-size:14px;color:#586374">' . icon('location', 16) . e(shortPlace($home)) . '</span>' . propertyFacts($home['bedrooms'], $home['bathrooms'], $home['floor_area']) . '</div></article>';
};

$benefitList = function (array $benefits, string $tickColor, string $textColor): string {
    $html = '<ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:15px">';
    foreach ($benefits as $benefit) {
        $html .= '<li style="display:flex;gap:13px;align-items:flex-start;font-size:15.5px;line-height:1.55;color:' . $textColor . '"><span style="margin-top:2px">' . icon('check', 19, $tickColor, '2') . '</span>' . $benefit . '</li>';
    }

    return $html . '</ul>';
};

$pageTitle = 'Find Your Place';
$hasSidebar = true;
require __DIR__ . '/includes/public-header.php';
?>
<section id="top" style="background:#FAF9F6"><div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:52px 32px 0"><div style="display:flex;flex-wrap:wrap;gap:28px 64px;align-items:flex-end"><h1 style="flex:3 1 560px;min-width:0;margin:0;<?= TITLE_FONT ?>font-size:clamp(36px,4.9vw,70px);line-height:1.06;letter-spacing:-.045em;color:#14243A">Find Your Place.<br>Manage Your Property.<br>Live Better.</h1><div style="flex:1 1 300px;min-width:0;padding-bottom:10px"><p style="margin:0;font-size:18px;line-height:1.6;color:#586374">A smarter way to discover rental properties, manage ownership, and simplify the rental experience.</p><div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:24px"><a class="bt" href="<?= url('homes.php') ?>" style="<?= buttonStyle('teal') . $bigButton ?>">Browse homes</a><a class="bs" href="<?= url('register.php?role=landlord') ?>" style="<?= buttonStyle('secondary') . $bigButton ?>">List your property</a></div></div></div></div>
<div style="max-width:1376px;margin:52px auto 0;padding:0 16px"><img src="<?= asset('images/villa-sunset-large.jpg') ?>" alt="Modern two-story villa with a cantilevered upper floor, a terrace and a pool, in evening light" style="display:block;width:100%;height:clamp(300px,43vw,620px);object-fit:cover;object-position:50% 62%;border-radius:12px"></div>
<div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:0 32px"><form method="get" action="<?= url('homes.php') ?>" aria-label="Property search" style="position:relative;margin-top:-58px;background:#fff;border:1px solid #E5E3DC;border-radius:12px;box-shadow:0 30px 60px -30px rgba(20,36,58,.4);padding:24px;display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end">
<?php require __DIR__ . '/includes/home-filters.php'; ?>
</form></div></section>

<section id="featured"><div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:112px 32px 0;display:flex;flex-direction:column;gap:40px"><div style="display:flex;flex-wrap:wrap;gap:16px;justify-content:space-between;align-items:flex-end"><div style="max-width:640px"><h2 style="<?= $sectionTitle ?>">Homes ready to rent now</h2><p style="margin:14px 0 0;font-size:17px;line-height:1.6;color:#586374">Every listing shows the full monthly rent, the exact area and who you are renting from.</p></div><a class="bs" href="<?= url('homes.php') ?>" style="<?= buttonStyle('secondary') ?>">See all homes</a></div>
<?php if ($newestHomes): ?>
<div style="display:flex;flex-wrap:wrap;gap:36px 28px"><div style="flex:1.55 1 460px;min-width:0"><?= $homeCard($newestHomes[0], 560) ?></div>
<?php if (count($newestHomes) > 1): ?>
<div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:32px">
<?php foreach (array_slice($newestHomes, 1) as $home): ?>
<?= $homeCard($home, 218) ?>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php else: ?>
<p style="margin:0;font-size:15.5px;color:#586374">There are no homes to rent at the moment. Please come back soon.</p>
<?php endif; ?>
</div></section>

<section><div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:112px 32px 0;display:flex;flex-direction:column;gap:40px"><div style="max-width:640px"><h2 style="<?= $sectionTitle ?>">Start with the kind of home you want</h2></div><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(230px,100%),1fr));gap:24px">
<?php foreach ($kinds as [$type, $title, $text, $photo]): ?>
<a class="pc" href="<?= url('homes.php?type=' . $type) ?>" style="display:block;text-decoration:none;color:#14243A"><span style="display:block;overflow:hidden;border-radius:10px"><img src="<?= asset('images/' . $photo) ?>" alt="" loading="lazy" style="display:block;width:100%;aspect-ratio:4 / 5;object-fit:cover"></span><span style="display:flex;justify-content:space-between;align-items:center;padding-top:14px"><span style="<?= TITLE_FONT ?>font-size:18px"><?= $title ?></span><?= icon('right', 18, '#347C78') ?></span><span style="display:block;margin-top:4px;font-size:14px;line-height:1.5;color:#586374"><?= $text ?></span></a>
<?php endforeach; ?>
</div></div></section>

<section id="how"><div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:120px 32px 0;display:flex;flex-direction:column;gap:44px"><div style="max-width:640px"><h2 style="<?= $sectionTitle ?>">From search to keys in four steps</h2></div><ol style="list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:32px 28px">
<?php foreach ($steps as $index => [$title, $text]): ?>
<li style="flex:1 1 220px;min-width:0;padding-top:22px;border-top:1px solid #B9BFC8"><span style="<?= TITLE_FONT ?>font-size:15px;color:#74581F"><?= $index + 1 ?></span><h3 style="margin:14px 0 8px;<?= TITLE_FONT ?>font-size:19px;color:#14243A"><?= $title ?></h3><p style="margin:0;font-size:15px;line-height:1.6;color:#586374"><?= $text ?></p></li>
<?php endforeach; ?>
</ol></div></section>

<section id="benefits"><div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:120px 32px 0"><div style="display:flex;flex-wrap:wrap;border-radius:12px;overflow:hidden;border:1px solid #E5E3DC"><div style="flex:1 1 440px;min-width:0;background:#14243A;padding:clamp(28px,4.500vw,56px);display:flex;flex-direction:column;gap:24px"><h2 style="margin:0;<?= TITLE_FONT ?>font-size:30px;line-height:1.2;letter-spacing:-.025em;color:#fff">For landlords: every home on one screen</h2><?= $benefitList($landlordBenefits, '#C5A46D', '#D5DBE3') ?><div style="margin-top:auto;padding-top:10px"><a class="bgold" href="<?= url('register.php?role=landlord') ?>" style="<?= buttonStyle('gold') ?>">List your property</a></div></div>
<div style="flex:1 1 440px;min-width:0;background:#fff;padding:clamp(28px,4.500vw,56px);display:flex;flex-direction:column;gap:24px"><h2 style="margin:0;<?= TITLE_FONT ?>font-size:30px;line-height:1.2;letter-spacing:-.025em;color:#14243A">For tenants: always know where you stand</h2><?= $benefitList($tenantBenefits, '#347C78', '#1C2636') ?><div style="margin-top:auto;padding-top:10px"><a class="bp" href="<?= url('register.php') ?>" style="<?= buttonStyle('primary') ?>">Create a tenant account</a></div></div></div></div></section>

<section><div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:120px 32px"><div style="display:flex;flex-wrap:wrap;gap:36px 56px;align-items:center"><img src="<?= asset('images/living-room-large.jpg') ?>" alt="Bright living room with a full-width window onto a garden" loading="lazy" style="flex:1.3 1 420px;min-width:0;width:50%;height:clamp(240px,30vw,400px);object-fit:cover;border-radius:12px;display:block"><div style="flex:1 1 340px;min-width:0"><h2 style="margin:0;<?= TITLE_FONT ?>font-size:clamp(30px,3.200vw,42px);line-height:1.12;letter-spacing:-.035em;color:#14243A;text-wrap:balance">Your next home, or your next tenant, starts here.</h2><p style="margin:16px 0 26px;font-size:17px;line-height:1.6;color:#586374">Create one account. Choose tenant or landlord when you sign up.</p><div style="display:flex;flex-wrap:wrap;gap:10px"><a class="bt" href="<?= url('register.php') ?>" style="<?= buttonStyle('teal') . $bigButton ?>">Create account</a><a class="bs" href="<?= url('login.php') ?>" style="<?= buttonStyle('secondary') . $bigButton ?>">Sign in</a></div></div></div></div></section>
<?php
require __DIR__ . '/includes/public-footer.php';
