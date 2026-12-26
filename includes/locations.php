<?php
// Places: country, region, city and district. They come from the database, so a new city needs no new code.
// A home or a person only stores the district. The city, region and country follow from it.

// Add these to a query on "properties p" to get the names of the place too.
const LOCATION_COLUMNS = 'd.name AS district, c.name AS city, n.name AS country';
const LOCATION_JOIN = 'LEFT JOIN districts d ON d.id = p.district_id LEFT JOIN cities c ON c.id = d.city_id
    LEFT JOIN regions g ON g.id = c.region_id LEFT JOIN countries n ON n.id = g.country_id';

// Every place that can be chosen: ['districts' => [6 => ['name' => 'Hodan', 'parent' => 1], ...], ...]
// The parent of a district is its city, and so on.
function allPlaces(): array
{
    static $places = null;

    if ($places === null) {
        foreach (['countries' => '0', 'regions' => 'country_id', 'cities' => 'region_id', 'districts' => 'city_id'] as $table => $parent) {
            $places[$table] = db()->query("SELECT id, name, $parent AS parent FROM $table ORDER BY name")->fetchAll(PDO::FETCH_UNIQUE);
        }
    }

    return $places;
}

// The six location boxes of a form, for a saved home or person. Without a district, the form
// starts with the first country, region and city: Somalia, Banaadir, Mogadishu.
function locationValues(?array $saved = null): array
{
    $places = allPlaces();
    $district = $saved['district_id'] ?? null;
    $first = fn (string $table): int => $places[$table] ? min(array_keys($places[$table])) : 0;
    $city = $district ? $places['districts'][$district]['parent'] : $first('cities');
    $region = $places['cities'][$city]['parent'] ?? $first('regions');

    return [
        'country'  => (string) ($places['regions'][$region]['parent'] ?? $first('countries')),
        'region'   => (string) $region,
        'city'     => (string) $city,
        'district' => (string) $district,
        'area'     => (string) ($saved['area'] ?? ''),
        'address'  => (string) ($saved['address'] ?? ''),
    ];
}

// Checks the location boxes. $mustHave is 'all' for a home, 'area' when house details are optional,
// or 'nothing' when the whole address may stay empty.
function locationErrors(array $values, string $mustHave): array
{
    if ($mustHave === 'nothing' && $values['district'] . $values['area'] . $values['address'] === '') {
        return [];
    }

    $places = allPlaces();
    $errors = [];
    $parent = 0;
    // Each choice must exist and belong to the choice above it, so Hodan is refused for another city.
    foreach (['country' => ['countries', 'Choose a country.'], 'region' => ['regions', 'Choose a region of this country.'],
        'city' => ['cities', 'Choose a city of this region.'], 'district' => ['districts', 'Choose a district of this city.']] as $name => [$table, $message]) {
        $place = $places[$table][toId($values[$name])] ?? null;
        if ($place === null || (int) $place['parent'] !== $parent) {
            $errors[$name] = $message;
            break;
        }
        $parent = toId($values[$name]);
    }

    if ($values['area'] === '') {
        $errors['area'] = 'Enter the neighborhood or area.';
    } elseif (mb_strlen($values['area']) > 80) {
        $errors['area'] = 'Use 80 characters or fewer.';
    }
    if ($values['address'] === '' && $mustHave === 'all') {
        $errors['address'] = 'Enter the street, building or house.';
    } elseif (mb_strlen($values['address']) > 190) {
        $errors['address'] = 'Use 190 characters or fewer.';
    }

    return $errors;
}

// What is saved in the database. Empty boxes become NULL.
function locationColumns(array $values): array
{
    return [
        'district_id' => $values['district'] === '' ? null : toId($values['district']),
        'area'        => $values['area'] === '' ? null : $values['area'],
        'address'     => $values['address'] === '' ? null : $values['address'],
    ];
}

// Reads the city and district of a search. A district of another city is ignored.
function readLocationFilter(): array
{
    $places = allPlaces();
    $city = toId($_GET['city'] ?? '');
    $district = toId($_GET['district'] ?? '');
    $city = isset($places['cities'][$city]) ? $city : '';
    $isRight = isset($places['districts'][$district]) && ($city === '' || $places['districts'][$district]['parent'] === $city);

    return ['city' => $city, 'district' => $isRight ? $district : ''];
}

// --- Showing a place. Homes from before the districts existed only show their area. ---

// For cards: "Taleex Area, Hodan"
function shortPlace(array $home): string
{
    return implode(', ', array_filter([$home['area'], $home['district']]));
}

// For everyone: "Taleex Area, Hodan, Mogadishu, Somalia"
function publicPlace(array $home): string
{
    return implode(', ', array_filter([$home['area'], $home['district'], $home['city'], $home['country']]));
}

// With the house details. Only for the landlord, an admin, and the tenant of an approved request.
function fullPlace(array $home): string
{
    return $home['address'] . ', ' . publicPlace($home);
}
