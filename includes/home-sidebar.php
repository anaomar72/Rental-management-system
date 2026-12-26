<?php
// The links of the homepage's left sidebar. On a phone the same links are in the menu of public-header.php.
$sideLinkStyle = 'display:flex;align-items:center;gap:12px;min-height:44px;padding:0 12px;border-radius:7px;font-size:14.5px;font-weight:500;color:#1C2636;text-decoration:none;white-space:nowrap';
$sideHeadingStyle = 'margin:0 0 6px;padding:0 12px;font-size:12.5px;font-weight:600;color:#586374';
$sideLinks = [
    'Explore' => [
        ['All homes', 'search', 'homes.php'],
        ['Houses', 'home', 'homes.php?type=House'],
        ['Villas', 'home', 'homes.php?type=Villa'],
        ['Apartments', 'properties', 'homes.php?type=Apartment'],
        ['Townhouses', 'home', 'homes.php?type=Townhouse'],
        ['Lofts', 'properties', 'homes.php?type=Loft'],
    ],
    'Account' => $signedInUser
        ? [['My dashboard', 'users', dashboardPath($signedInUser['role'])]]
        : [
            ['Sign in', 'key', 'login.php'],
            ['Create account', 'users', 'register.php'],
            ['List your property', 'plus', 'register.php?role=landlord'],
        ],
];
?>
<?php foreach ($sideLinks as $heading => $links): ?>
<div><p style="<?= $sideHeadingStyle ?>"><?= $heading ?></p>
<?php foreach ($links as [$text, $iconName, $link]): ?>
<a class="ib" href="<?= url($link) ?>" style="<?= $sideLinkStyle ?>"><?= icon($iconName, 19, '#347C78') ?><?= $text ?></a>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
