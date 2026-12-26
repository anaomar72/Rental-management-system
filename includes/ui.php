<?php
// Small pieces of the design that appear on many pages.

const CARD_STYLE = 'background:#FFFFFF;border:1px solid #E5E3DC;border-radius:10px;box-shadow:0 1px 2px rgba(20,36,58,.04),0 12px 28px -20px rgba(20,36,58,.18);';
const TITLE_FONT = "font-family:Manrope,'Segoe UI',sans-serif;font-weight:700;";
const ICON_BUTTON_STYLE = 'width:44px;height:44px;flex:none;display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:6px;background:transparent;color:#586374;cursor:pointer;padding:0';

// Use it with the matching class, which adds the hover colour:
// 'primary' = class "bp" (navy), 'secondary' = class "bs" (white), 'danger' = class "bd" (red),
// 'teal' = class "bt", 'gold' = class "bgold"
function buttonStyle(string $kind): string
{
    $colors = [
        'primary'   => 'background:#14243A;color:#FFFFFF;border:1px solid #14243A;',
        'secondary' => 'background:#FFFFFF;color:#14243A;border:1px solid #CFCFCB;',
        'danger'    => 'background:#9C3B34;color:#FFFFFF;border:1px solid #9C3B34;',
        'teal'      => 'background:#347C78;color:#FFFFFF;border:1px solid #347C78;',
        'gold'      => 'background:#C5A46D;color:#14243A;border:1px solid #C5A46D;',
    ];

    return 'display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 18px;border-radius:6px;'
        . 'font:600 14px/1 Inter,sans-serif;cursor:pointer;text-decoration:none;white-space:nowrap;' . $colors[$kind];
}

// 3950.00 becomes $3,950
function money(string|float $amount): string
{
    return '$' . number_format((float) $amount);
}

// The coloured label of a property: Available, Occupied or Maintenance.
function propertyBadge(string $status): string
{
    [$colors, $mark] = match ($status) {
        'available' => ['background:#E5EFEE;color:#285F5C', '<circle cx="5" cy="5" r="3.500" fill="currentColor"/>'],
        'occupied'  => ['background:#E8ECF2;color:#26406A', '<rect x="1.800" y="1.800" width="6.400" height="6.400" fill="currentColor"/>'],
        default     => ['background:#ECEEF1;color:#434E5E', '<path d="M1.500 8.500l7-7M1.500 5l3.500-3.500M5 8.500L8.500 5" stroke="currentColor" stroke-width="1.300"/>'],
    };

    return badge(ucfirst($status), $colors, $mark);
}

// The line with bedrooms, bathrooms and floor area.
function propertyFacts(int $bedrooms, int $bathrooms, int $floorArea): string
{
    $itemStyle = 'display:flex;align-items:center;gap:6px';

    return '<div style="display:flex;flex-wrap:wrap;gap:8px 16px;font-size:13.5px;color:#586374">'
        . '<span style="' . $itemStyle . '">' . icon('bed', 17) . '<span data-fact="bedrooms">' . $bedrooms . ' bed</span></span>'
        . '<span style="' . $itemStyle . '">' . icon('bath', 17) . '<span data-fact="bathrooms">' . $bathrooms . ' bath</span></span>'
        . '<span style="' . $itemStyle . '">' . icon('size', 17) . '<span data-fact="floor_area">' . $floorArea . ' m²</span></span></div>';
}

// "Showing 1 to 12 of 30" with page buttons. $filter keeps the search when changing page.
function pagination(int $page, int $perPage, int $total, string $path, array $filter): string
{
    $lastPage = max(1, (int) ceil($total / $perPage));
    if ($lastPage === 1) {
        return '';
    }

    $link = fn (int $number): string => e(url($path . '?' . http_build_query(['page' => $number] + $filter)));
    $boxStyle = 'width:44px;height:44px;border-radius:6px;text-decoration:none;display:flex;align-items:center;justify-content:center;font:600 14px Inter,sans-serif;';
    $white = $boxStyle . 'border:1px solid #E5E3DC;background:#fff;color:#14243A';
    $navy = $boxStyle . 'border:1px solid #14243A;background:#14243A;color:#fff';

    $html = '<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between"><span style="font-size:13.5px;color:#586374">Showing '
        . (($page - 1) * $perPage + 1) . ' to ' . min($page * $perPage, $total) . ' of ' . $total
        . '</span><nav aria-label="Pagination" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center">'
        . '<a class="ib" aria-label="Previous page" href="' . $link(max(1, $page - 1)) . '" style="' . $white . '">' . icon('left', 18) . '</a>';
    for ($number = max(1, $page - 2); $number <= min($lastPage, $page + 2); $number++) {
        $html .= '<a href="' . $link($number) . '"' . ($number === $page ? ' aria-current="page"' : '')
            . ' style="' . ($number === $page ? $navy : $white) . '">' . $number . '</a>';
    }

    return $html . '<a class="ib" aria-label="Next page" href="' . $link(min($lastPage, $page + 1)) . '" style="' . $white . '">' . icon('right', 18) . '</a></nav></div>';
}

const TABLE_CELL_STYLE = 'padding:14px 16px;text-align:left;font-size:14px;font-weight:400;color:#1C2636;border-bottom:1px solid #EEECE6;vertical-align:middle;white-space:nowrap;';
const TABLE_HEADING_STYLE = 'padding:12px 16px;text-align:left;font-size:12.5px;font-weight:600;color:#586374;background:#FAF9F6;border-bottom:1px solid #E5E3DC;white-space:nowrap;';

// The coloured label of a request or a rental.
function statusBadge(string $status): string
{
    $grey = 'background:#ECEEF1;color:#434E5E';
    [$colors, $mark] = match ($status) {
        'active'    => ['background:#E5EFEE;color:#285F5C', '<circle cx="5" cy="5" r="3.500" fill="currentColor"/>'],
        'pending', 'upcoming' => ['background:#F7F0E2;color:#74581F', '<circle cx="5" cy="5" r="3.500" fill="none" stroke="currentColor" stroke-width="1.500"/><path d="M5 3v2.200h1.600" fill="none" stroke="currentColor" stroke-width="1.200"/>'],
        'approved'  => ['background:#E8ECF2;color:#26406A', '<path d="M1.500 5.300l2.500 2.500L8.700 2.500" fill="none" stroke="currentColor" stroke-width="1.600"/>'],
        'rejected', 'suspended' => ['background:#F8EAE8;color:#9C3B34', '<path d="M2 2l6 6M8 2L2 8" fill="none" stroke="currentColor" stroke-width="1.600"/>'],
        'withdrawn' => [$grey, '<path d="M2 5h6" fill="none" stroke="currentColor" stroke-width="1.600"/>'],
        default     => [$grey, '<rect x="1.800" y="1.800" width="6.400" height="6.400" fill="currentColor"/>'],
    };

    return badge(ucfirst($status), $colors, $mark);
}

function badge(string $text, string $colors, string $mark): string
{
    return '<span style="display:inline-flex;align-items:center;gap:7px;height:26px;padding:0 10px;border-radius:5px;' . $colors
        . ';font-size:12.5px;font-weight:600;white-space:nowrap"><svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true">'
        . $mark . '</svg>' . e($text) . '</span>';
}

// Opens a pop-up question with its form. Write the hidden fields and buttons, then </form></dialog>.
// Leave $title or $text empty when the button brings it along in data-fill-title or data-fill-text.
// $tone is 'good' (green) or 'bad' (red). A button with data-open-dialog="$id" shows it.
function dialogStart(string $id, string $iconName, string $tone, string $title, string $text, string $action): string
{
    $colors = $tone === 'good' ? 'background:#E5EFEE;color:#285F5C' : 'background:#F8EAE8;color:#9C3B34';

    return '<dialog id="' . $id . '" aria-labelledby="' . $id . '-title" style="width:calc(100% - 40px);max-width:460px;box-sizing:border-box;border:0;background:#fff;color:#1C2636;border-radius:12px;padding:28px;box-shadow:0 30px 80px -20px rgba(20,36,58,.6)">'
        . '<span style="width:44px;height:44px;border-radius:50%;' . $colors . ';display:flex;align-items:center;justify-content:center">' . icon($iconName, 22) . '</span>'
        . '<h2 id="' . $id . '-title"' . ($title === '' ? ' data-fill="title"' : '') . ' style="margin:18px 0 8px;' . TITLE_FONT . 'font-size:20px;color:#14243A;overflow-wrap:anywhere">' . e($title) . '</h2>'
        . '<p data-fill="text" style="margin:0;font-size:14.5px;line-height:1.55;color:#586374;overflow-wrap:anywhere">' . e($text) . '</p>'
        . '<form method="post" action="' . url($action) . '">' . csrfField();
}

const DIALOG_BUTTONS_STYLE = 'display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;margin-top:24px';

// The box that says a list is empty.
function emptyState(string $iconName, string $title, string $text, string $button = ''): string
{
    return '<div style="padding:56px 24px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:10px">' . icon($iconName, 32, '#C5A46D')
        . '<div style="' . TITLE_FONT . 'font-size:17px;color:#14243A">' . e($title) . '</div><p style="margin:0 0 8px;font-size:14px;color:#586374">' . e($text) . '</p>' . $button . '</div>';
}

// The big heading at the top of a page.
function pageHeading(string $title, string $text): string
{
    return '<div><h1 style="margin:0;' . TITLE_FONT . 'font-size:32px;line-height:1.2;letter-spacing:-.025em;color:#14243A">' . e($title)
        . '</h1><p style="margin:8px 0 0;font-size:15.5px;line-height:1.5;color:#586374">' . e($text) . '</p></div>';
}
