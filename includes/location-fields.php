<?php
// Draws the location boxes. locations.js makes each list depend on the one before it.
require_once __DIR__ . '/form-fields.php';
require_once __DIR__ . '/locations.php';

// The <option>s of one list. data-parent tells locations.js where each place belongs.
function placeOptions(string $table, string $chosen, string $emptyText = ''): string
{
    $html = $emptyText === '' ? '' : '<option value="">' . e($emptyText) . '</option>';
    foreach (allPlaces()[$table] as $id => $place) {
        $html .= '<option value="' . $id . '" data-parent="' . $place['parent'] . '"' . ((string) $id === $chosen ? ' selected' : '') . '>' . e($place['name']) . '</option>';
    }

    return $html;
}

function placeSelect(string $id, string $name, string $options, string $extra = ''): string
{
    return '<span style="position:relative;display:block"><select id="' . $id . '" name="' . $name . '" class="fld" data-place="' . $name . '" ' . $extra . ' style="' . FIELD_STYLE . 'appearance:none;padding-right:38px">'
        . $options . '</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374">' . icon('chevron', 18) . '</span></span>';
}

// The six boxes of a form. $mustHave is the same word as in locationErrors().
function locationFields(array $values, array $errors, string $mustHave): string
{
    $lists = [
        'country'  => ['Country', 'countries', '', 'Choose a country.'],
        'region'   => ['Region / State', 'regions', '', 'Choose a region of this country.'],
        'city'     => ['City', 'cities', '', 'Choose a city of this region.'],
        'district' => ['District', 'districts', 'Choose a district', 'Choose a district of this city.'],
    ];
    $optional = $mustHave === 'nothing';
    $boxes = [];
    foreach ($lists as $name => [$label, $table, $emptyText, $message]) {
        $error = $errors[$name] ?? '';
        $id = 'field-' . $name;
        $boxes[] = '<div style="flex:1 1 170px;min-width:0;display:flex;flex-direction:column;gap:7px"><label for="' . $id . '" style="' . LABEL_STYLE . '">' . $label
            . ($optional && $name === 'district' ? OPTIONAL_TEXT : '') . '</label>'
            . placeSelect($id, $name, placeOptions($table, $values[$name], $emptyText), ($optional ? '' : 'required ') . 'aria-invalid="' . ($error === '' ? 'false' : 'true')
                . '" aria-describedby="' . $id . '-message" data-message="' . $message . '"')
            . '<span id="' . $id . '-message" style="min-height:18px;font-size:13px;line-height:1.4;color:#586374"><span data-error' . ($error === '' ? ' hidden' : '')
            . ' style="display:flex;gap:6px;color:#9C3B34;font-weight:500">' . icon('info', 16) . '<span data-error-text>' . e($error) . '</span></span><span data-hint></span></span></div>';
    }
    $boxes[] = textField('area', 'Neighborhood / Area', $values['area'], $errors['area'] ?? '', [
        'flex' => '1 1 240px', 'optional' => $optional, 'placeholder' => 'For example, Taleex Area', 'message' => 'Enter the neighborhood or area.',
        'rules' => ($optional ? '' : 'required ') . 'maxlength="80" pattern=".*\S.*"',
    ]);

    $row = '<div style="display:flex;flex-wrap:wrap;gap:12px 18px">';

    return '<div data-places style="display:flex;flex-direction:column;gap:12px">' . $row . implode('', array_slice($boxes, 0, 3)) . '</div>' . $row . implode('', array_slice($boxes, 3)) . '</div>'
        . textField('address', 'Street / Building / House details', $values['address'], $errors['address'] ?? '', [
            'flex' => '0 0 auto', 'optional' => $mustHave !== 'all', 'placeholder' => 'For example, House 12, near the main road', 'message' => 'Enter the street, building or house.',
            'hint' => $mustHave === 'all' ? 'Visitors do not see this. A tenant sees it after you approve the request.' : '',
            'rules' => ($mustHave === 'all' ? 'required ' : '') . 'maxlength="190" pattern=".*\S.*"',
        ]) . '</div><script src="' . asset('js/locations.js') . '" defer></script>';
}

// The City and District lists of a search bar. $names says which ones to show.
// With $showLabels the names are above the lists, otherwise only screen readers get them.
function locationFilters(array $filter, array $names, string $boxStyle, bool $showLabels): string
{
    $html = '';
    foreach (['city' => ['City', 'cities', 'Any city'], 'district' => ['District', 'districts', 'Any district']] as $name => [$label, $table, $emptyText]) {
        if (in_array($name, $names, true)) {
            $html .= '<div style="' . $boxStyle . '"><label for="filter-' . $name . '"' . ($showLabels ? ' style="' . LABEL_STYLE . '"' : ' class="sr"') . '>' . $label . '</label>'
                . placeSelect('filter-' . $name, $name, placeOptions($table, (string) $filter[$name], $emptyText)) . '</div>';
        }
    }

    return $html . '<script src="' . asset('js/locations.js') . '" defer></script>';
}
