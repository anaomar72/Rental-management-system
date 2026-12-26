<?php
// Pieces of the admin list pages: tabs, search box, choice box.
require_once __DIR__ . '/form-fields.php';

// Reads one choice from the address. Anything unexpected becomes the first choice.
function readChoice(string $name, array $choices): string
{
    $value = $_GET[$name] ?? null;

    return is_string($value) && isset($choices[$value]) ? $value : (string) array_key_first($choices);
}

function readSearch(): string
{
    return is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
}

// A row of tabs with numbers. $filter is what the page shows now, $name is the filter that the tabs change.
function tabRow(array $tabs, array $counts, string $name, array $filter, string $path): string
{
    $html = '<div style="padding:14px 24px 0;border-bottom:1px solid #E5E3DC"><nav style="display:flex;flex-wrap:wrap;gap:4px" aria-label="Filter the list">';
    foreach ($tabs as $key => $text) {
        $isOn = $filter[$name] === $key;
        $html .= '<a href="' . e(url($path . '?' . http_build_query([$name => $key] + $filter))) . '"' . ($isOn ? ' aria-current="true"' : '')
            . ' style="min-height:44px;padding:0 14px;border-bottom:2px solid ' . ($isOn ? '#C5A46D' : 'transparent') . ';color:' . ($isOn ? '#14243A' : '#586374')
            . ';font:600 14px Inter,sans-serif;text-decoration:none;display:flex;gap:8px;align-items:center">' . $text
            . '<span style="font-weight:500;color:#586374">' . ($counts[$key] ?? 0) . '</span></a>';
    }

    return $html . '</nav></div>';
}

function searchBox(string $label, string $value): string
{
    return '<div style="flex:2 1 260px"><span style="position:relative;display:block"><label for="list-search" class="sr">' . $label . '</label>'
        . '<input id="list-search" name="q" type="search" class="fld" maxlength="100" placeholder="' . $label . '" value="' . e($value) . '" style="' . FIELD_STYLE . 'padding-left:42px">'
        . '<span style="position:absolute;left:14px;top:14px;pointer-events:none;color:#586374">' . icon('search', 18) . '</span></span></div>';
}

function choiceBox(string $name, string $label, array $choices, string $chosen): string
{
    $html = '<div style="flex:1 1 160px"><label for="list-' . $name . '" class="sr">' . $label . '</label><span style="position:relative;display:block"><select id="list-' . $name
        . '" name="' . $name . '" class="fld" style="' . FIELD_STYLE . 'appearance:none;padding-right:38px">';
    foreach ($choices as $value => $text) {
        $html .= '<option value="' . e($value) . '"' . ((string) $value === $chosen ? ' selected' : '') . '>' . e($text) . '</option>';
    }

    return $html . '</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374">' . icon('chevron', 18) . '</span></span></div>';
}

// The line under a table: page buttons, or only the total when everything fits on one page.
function listFooter(int $page, int $perPage, int $total, string $path, array $filter, string $one, string $many): string
{
    return '<div style="padding:16px 24px;border-top:1px solid #E5E3DC;font-size:13.5px;color:#586374">'
        . (pagination($page, $perPage, $total, $path, $filter) ?: 'Showing ' . $total . ' ' . ($total === 1 ? $one : $many)) . '</div>';
}

// The row of column titles. A width can be followed by extra style: ['Rent' => '13%;text-align:right']
function tableHead(array $headings): string
{
    $html = '<thead><tr>';
    foreach ($headings as $heading => $width) {
        $html .= '<th scope="col" style="' . TABLE_HEADING_STYLE . 'width:' . $width . '">' . $heading . '</th>';
    }

    return $html . '</tr></thead>';
}
