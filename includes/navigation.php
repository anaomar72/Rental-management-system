<?php
// What changes between the three roles. The sidebar and top bar read it from here.
// 'key' is the name a page puts in $activePage to highlight its own menu item.
const ROLES = [
    'admin' => [
        'name'   => 'Admin',
        'label'  => 'Administrator',
        'search' => 'Search properties, users, requests',
        'searchPage' => 'admin/search.php',
        'menu'   => [
            ['key' => 'overview',   'text' => 'Overview',        'icon' => 'home',       'link' => 'admin/dashboard.php'],
            ['key' => 'users',      'text' => 'Users',           'icon' => 'users',      'link' => 'admin/users.php'],
            ['key' => 'properties', 'text' => 'Properties',      'icon' => 'properties', 'link' => 'admin/properties.php'],
            ['key' => 'requests',   'text' => 'Rental Requests', 'icon' => 'requests',   'link' => 'admin/requests.php'],
            ['key' => 'rentals',    'text' => 'Active Rentals',  'icon' => 'key',        'link' => 'admin/rentals.php'],
            ['key' => 'reports',    'text' => 'Reports',         'icon' => 'reports',    'link' => 'admin/reports.php'],
            ['key' => 'settings',   'text' => 'Settings',        'icon' => 'settings',   'link' => 'account/settings.php'],
        ],
    ],
    'landlord' => [
        'name'   => 'Landlord',
        'label'  => 'Property owner',
        'search' => 'Search your properties',
        'searchPage' => 'landlord/properties.php',
        'menu'   => [
            ['key' => 'overview',   'text' => 'Overview',        'icon' => 'home',       'link' => 'landlord/dashboard.php'],
            ['key' => 'properties', 'text' => 'My Properties',   'icon' => 'properties', 'link' => 'landlord/properties.php'],
            ['key' => 'requests',   'text' => 'Rental Requests', 'icon' => 'requests',   'link' => 'landlord/requests.php'],
            ['key' => 'rentals',    'text' => 'Active Rentals',  'icon' => 'key',        'link' => 'landlord/rentals.php'],
            ['key' => 'settings',   'text' => 'Settings',        'icon' => 'settings',   'link' => 'account/settings.php'],
        ],
    ],
    'tenant' => [
        'name'   => 'Tenant',
        'label'  => 'Tenant',
        'search' => 'Search EstateFlow',
        'searchPage' => 'homes.php',
        'menu'   => [
            ['key' => 'overview', 'text' => 'Home',           'icon' => 'home',     'link' => 'tenant/dashboard.php'],
            ['key' => 'browse',   'text' => 'Browse Homes',   'icon' => 'search',   'link' => 'homes.php'],
            ['key' => 'requests', 'text' => 'My Requests',    'icon' => 'requests', 'link' => 'tenant/requests.php'],
            ['key' => 'rental',   'text' => 'Current Rental', 'icon' => 'key',      'link' => 'tenant/rental.php'],
            ['key' => 'history',  'text' => 'Rental History', 'icon' => 'history',  'link' => 'tenant/history.php'],
            ['key' => 'settings', 'text' => 'Settings',       'icon' => 'settings', 'link' => 'account/settings.php'],
        ],
    ],
];
