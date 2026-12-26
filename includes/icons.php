<?php
// The design's line icons. Each one is the inside of a 24 x 24 SVG drawing.
const ICONS = [
    'home'       => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>',
    'users'      => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3-5.5 6.500-5.500s5.900 1.900 6.500 5.500M16 5a3.300 3.300 0 010 6.200M18 14.800c2 .7 3.200 2.400 3.600 5.200"/>',
    'properties' => '<path d="M5 21V4h9v17M14 9h5v12M3 21h18M8 8h3M8 12h3M8 16h3"/>',
    'requests'   => '<path d="M4 13l2.500-8h11L20 13v6H4zM4 13h5l1.200 2.500h3.600L15 13h5"/>',
    'key'        => '<circle cx="8" cy="15" r="4.200"/><path d="M11 12l8.500-8.500M16 7l3 3"/>',
    'reports'    => '<path d="M4 4v16h16M8 16v-4M12 16V8M16 16v-6"/>',
    'settings'   => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.600 5.600l2.100 2.100M16.300 16.300l2.100 2.100M18.400 5.600l-2.100 2.100M7.700 16.300l-2.100 2.100"/>',
    'logout'     => '<path d="M14 4h5v16h-5M3 12h11M10 8l4 4-4 4"/>',
    'search'     => '<circle cx="11" cy="11" r="6.500"/><path d="M16 16l4.500 4.500"/>',
    'history'    => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7v5.200l3.500 2"/>',
    'sidebar'    => '<path d="M4 5h16v14H4zM9.500 5v14"/>',
    'bell'       => '<path d="M6 16V11a6 6 0 0112 0v5l1.500 2h-15zM10 20.500h4"/>',
    'info'       => '<circle cx="12" cy="12" r="8.500"/><path d="M12 11v5M12 7.800v.2"/>',
    'check'      => '<path d="M5 12.500l4.500 4.500L19 7"/>',
    'upload'     => '<path d="M12 16V5M7.500 9L12 4.500 16.500 9M4 16v4h16v-4"/>',
    'plus'       => '<path d="M12 5v14M5 12h14"/>',
    'eye'        => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="2.800"/>',
    'edit'       => '<path d="M4 20l1-4.500L16 4.500l3.500 3.500L8.500 19z"/>',
    'delete'     => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
    'location'   => '<path d="M12 21s7-6.200 7-11.500a7 7 0 00-14 0C5 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
    'bed'        => '<path d="M3 19V6M3 15h18v4M21 15v-2.500a3 3 0 00-3-3h-7V15M3 12h4"/>',
    'bath'       => '<path d="M3 12h18v2a5 5 0 01-5 5H8a5 5 0 01-5-5zM6 12V6a2.300 2.300 0 014.500-.6"/>',
    'size'       => '<path d="M4 9V4h5M20 15v5h-5M4 4l16 16"/>',
    'close'      => '<path d="M6 6l12 12M18 6L6 18"/>',
    'block'      => '<circle cx="12" cy="12" r="8.500"/><path d="M6 6l12 12"/>',
    'left'       => '<path d="M15 5l-7 7 7 7"/>',
    'right'      => '<path d="M9 5l7 7-7 7"/>',
    'calendar'   => '<path d="M4 6h16v14H4zM4 10.500h16M8.500 3.500V7M15.500 3.500V7"/>',
    'chevron'    => '<path d="M6 9l6 6 6-6"/>',
];

// Draws one icon: icon('home') or icon('users', 18, '#586374')
function icon(string $name, int $size = 20, string $color = 'currentColor', string $lineWidth = '1.6'): string
{
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="' . $color
        . '" stroke-width="' . $lineWidth . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"'
        . ' style="flex:none;display:block">' . ICONS[$name] . '</svg>';
}

// Draws the EstateFlow logo with its name beside it.
function logo(string $textColor, int $iconSize = 30, int $textSize = 19): string
{
    return '<span style="display:flex;align-items:center;gap:12px">'
        . '<svg width="' . $iconSize . '" height="' . $iconSize . '" viewBox="0 0 32 32" fill="none" stroke="#C5A46D"'
        . ' stroke-width="2" stroke-linecap="square" aria-hidden="true" style="flex:none;display:block">'
        . '<path d="M4 13.500L16 4l12 9.500M8 16.500h16M8 22h11M8 27.500h16"/></svg>'
        . '<span style="font-family:Manrope,\'Segoe UI\',sans-serif;font-weight:700;font-size:' . $textSize
        . 'px;letter-spacing:-.02em;color:' . $textColor . '">' . e(APP_NAME) . '</span></span>';
}
