<?php
// Numbers for the dashboards and the Reports page.
//
// Many functions take $landlordId: a landlord's own numbers, or null for the whole platform.

// Runs a query and returns its first value as a whole number.
function countRows(string $sql, array $parameters = []): int
{
    $query = db()->prepare($sql);
    $query->execute($parameters);

    return (int) $query->fetchColumn();
}

// [ 'occupied' => 5, 'available' => 6, 'maintenance' => 1 ]
function propertyCounts(): array
{
    $counts = db()->query("SELECT status, COUNT(*) FROM properties WHERE status <> 'archived' GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

    return $counts + ['occupied' => 0, 'available' => 0, 'maintenance' => 0];
}

// The part of the whole as a rounded percentage. An empty whole gives 0.
function percent(int $part, int $whole): int
{
    return $whole === 0 ? 0 : (int) round($part / $whole * 100);
}

// "Three", used in sentences. Numbers above ten stay digits.
function numberWord(int $number): string
{
    $words = ['none', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];

    return $words[$number] ?? (string) $number;
}

// Twelve months, oldest first, starting at $firstMonth ('2026-01-01').
// Each has 'label' (Jan), 'title' (January 2026), 'requests', 'rentals', 'users' and 'properties'.
function monthlyNumbers(string $firstMonth): array
{
    $months = [];
    for ($i = 0; $i < 12; $i++) {
        $time = strtotime(addMonths($firstMonth, $i));
        $months[date('Y-m', $time)] = ['label' => date('M', $time), 'title' => date('F Y', $time), 'requests' => 0, 'rentals' => 0, 'users' => 0, 'properties' => 0];
    }

    // These table and column names are written by us, so they are safe inside the SQL.
    foreach (['requests' => ['rental_requests', 'created_at'], 'rentals' => ['rentals', 'start_date'],
        'users' => ['users', 'created_at'], 'properties' => ['properties', 'created_at']] as $name => [$table, $column]) {
        $query = db()->prepare("SELECT DATE_FORMAT($column, '%Y-%m') AS month, COUNT(*) FROM $table WHERE $column >= ? AND $column < ? AND DATE($column) <= CURDATE() GROUP BY month");
        $query->execute([$firstMonth, addMonths($firstMonth, 12)]);
        foreach ($query->fetchAll(PDO::FETCH_KEY_PAIR) as $month => $count) {
            $months[$month][$name] = $count;
        }
    }

    return array_values($months);
}

// The latest events, newest first. They are worked out from the requests and rentals,
// so nothing extra has to be saved. A time of 00:00 means that only the day is known.
function recentActivity(?int $landlordId, int $limit): array
{
    $tenant = "t.first_name, t.last_name";
    $joinRequest = 'FROM rental_requests r JOIN properties p ON p.id = r.property_id JOIN users t ON t.id = r.tenant_id';
    $joinRental = 'FROM rentals l JOIN properties p ON p.id = l.property_id JOIN users t ON t.id = l.tenant_id';
    $mine = '(? IS NULL OR p.landlord_id = ?)';

    $query = db()->prepare(
        "SELECT 'requested' AS event, r.created_at AS happened_at, r.status, $tenant, p.title, r.move_in_date AS from_date $joinRequest WHERE $mine
         UNION ALL
         SELECT 'approved', r.decided_at, 'approved', $tenant, p.title, r.move_in_date $joinRequest
             WHERE $mine AND r.status IN ('approved', 'completed') AND r.decided_at IS NOT NULL
         UNION ALL
         SELECT r.status, r.decided_at, r.status, $tenant, p.title, r.move_in_date $joinRequest
             WHERE $mine AND r.status IN ('rejected', 'withdrawn') AND r.decided_at IS NOT NULL
         UNION ALL
         SELECT 'accepted', l.created_at, 'active', $tenant, p.title, l.start_date $joinRental WHERE $mine
         UNION ALL
         SELECT 'started', CAST(l.start_date AS DATETIME), 'active', $tenant, p.title, l.start_date $joinRental
             WHERE $mine AND l.start_date <= CURDATE() AND l.start_date > DATE(l.created_at)
         UNION ALL
         SELECT 'ended', CAST(l.end_date AS DATETIME), 'completed', $tenant, p.title, l.start_date $joinRental WHERE $mine AND l.status = 'completed'
         ORDER BY happened_at DESC LIMIT ?"
    );
    $query->execute([...array_fill(0, 12, $landlordId), $limit]);

    return $query->fetchAll();
}

// 2026-12-26 08:42:00 becomes "26 Dec, 08:42". The year is added when it is another year.
function eventTime(string $dateTime, bool $withTime = true): string
{
    $time = strtotime($dateTime);
    $hasTime = $withTime && date('H:i', $time) !== '00:00';

    return date(date('Y', $time) === date('Y') ? 'j M' : 'j M Y', $time) . ($hasTime ? date(', H:i', $time) : '');
}

// The line chart with two lines: requests received and rentals started.
// $months comes from monthlyNumbers(). Moving over a month, or tabbing to it, shows its numbers.
function activityChart(array $months): string
{
    // The scale has five steps of a round size, so the highest value always fits.
    $highest = max(1, ...array_column($months, 'requests'), ...array_column($months, 'rentals'));
    $step = 1;
    foreach ([1, 2, 3, 4, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000] as $size) {
        $step = $size;
        if ($size * 5 >= $highest) {
            break;
        }
    }
    $height = fn (int $value): float => round(100 - $value / ($step * 5) * 100, 2);
    $line = function (string $name) use ($months, $height): string {
        $points = [];
        foreach ($months as $index => $month) {
            $points[] = round(($index + .5) / 12 * 1000, 1) . ',' . $height($month[$name]);
        }

        return implode(' ', $points);
    };
    $first = $months[0];
    $last = $months[11];

    $html = '<div style="padding-left:34px"><div style="position:relative;height:232px">';
    for ($i = 0; $i <= 5; $i++) {
        $top = 100 - $i * 20;
        $html .= '<div style="position:absolute;left:0;right:0;top:' . $top . '%;border-top:1px solid ' . ($i === 0 ? '#C9CBCD' : '#ECEAE4') . '"></div>'
            . '<span style="position:absolute;left:-34px;width:24px;text-align:right;top:calc(' . $top . '% - 8px);font-size:12px;color:#586374;font-variant-numeric:tabular-nums">' . $step * $i . '</span>';
    }

    $summary = 'Line chart. ' . $first['title'] . ': ' . $first['requests'] . ' requests, ' . $first['rentals'] . ' rentals started. '
        . $last['title'] . ': ' . $last['requests'] . ' requests, ' . $last['rentals'] . ' rentals started.';
    $html .= '<svg viewBox="0 0 1000 100" preserveAspectRatio="none" role="img" aria-label="' . $summary . '" style="position:absolute;inset:0;width:100%;height:100%">'
        . '<polygon points="41.7,100 ' . $line('requests') . ' 958.3,100" fill="#347C78" fill-opacity=".09"/>';
    foreach (['requests' => '#347C78', 'rentals' => '#A07C3E'] as $name => $color) {
        $html .= '<polyline points="' . $line($name) . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>';
    }
    $html .= '</svg>';

    // The last point of each line has a dot and its number. Numbers that would touch are moved apart.
    $dots = [[$last['requests'], '#347C78'], [$last['rentals'], '#A07C3E']];
    usort($dots, fn (array $a, array $b): int => $a[0] <=> $b[0]);
    $lowestAllowed = 999.0;
    foreach ($dots as [$value, $color]) {
        $top = $height($value) / 100 * 232;
        $labelTop = min($top - 28, $lowestAllowed);
        $lowestAllowed = $labelTop - 16;
        $html .= '<span style="position:absolute;left:calc(95.83% - 7px);top:' . round($top - 7, 1) . 'px;width:10px;height:10px;box-sizing:content-box;border:2px solid #fff;border-radius:50%;background:' . $color . '"></span>'
            . '<span style="position:absolute;right:2px;top:' . round($labelTop, 1) . 'px;font-size:13px;font-weight:700;color:#14243A">' . $value . '</span>';
    }

    $html .= '<div style="position:absolute;inset:0;display:flex">';
    foreach ($months as $index => $month) {
        $side = $index > 6 ? 'right:10px' : 'left:10px';
        $html .= '<button type="button" class="hc" aria-label="' . $month['title'] . ': ' . $month['requests'] . ' requests, ' . $month['rentals'] . ' rentals started" style="flex:1;min-width:0;height:100%;padding:0;border:0;background:transparent;cursor:default;font-family:inherit;text-align:left">'
            . '<span class="tip" style="position:absolute;z-index:2;top:0;bottom:0;left:' . round(($index + .5) / 12 * 100, 2) . '%;border-left:1px solid #14243A;pointer-events:none"><span style="position:absolute;top:0;' . $side . ';width:158px;padding:11px 13px;border-radius:8px;background:#14243A;color:#fff;font-size:13px;line-height:1.65"><b style="color:#E3CB9F">' . $month['title'] . '</b><br>Requests: ' . $month['requests'] . '<br>Rentals started: ' . $month['rentals'] . '</span></span></button>';
    }
    $html .= '</div></div><div style="display:flex;padding-top:10px">';
    foreach ($months as $month) {
        $html .= '<span class="mo" style="flex:1;min-width:0;text-align:center;font-size:12px;color:#586374">' . $month['label'] . '</span>';
    }

    return $html . '</div></div>';
}

// The names of the two lines, shown beside the title of the chart.
function activityLegend(): string
{
    $html = '<div style="display:flex;gap:18px;font-size:13px;color:#1C2636;padding-top:4px">';
    foreach (['Requests' => '#347C78', 'Rentals started' => '#A07C3E'] as $name => $color) {
        $html .= '<span style="display:flex;align-items:center;gap:8px"><span style="width:18px;height:3px;border-radius:2px;background:' . $color . '"></span>' . $name . '</span>';
    }

    return $html . '</div>';
}

// The title of a dashboard card, with an optional line below it.
function cardHeading(string $title, string $text = ''): string
{
    return '<div><h2 style="margin:0;' . TITLE_FONT . 'font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A">' . e($title) . '</h2>'
        . ($text === '' ? '' : '<p style="margin:4px 0 0;font-size:13.5px;line-height:1.5;color:#586374">' . e($text) . '</p>') . '</div>';
}

const CARD_TOP_STYLE = 'display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:flex-start';

// "in 2026", or "from February 2026 to January 2027" when the months are in two years.
function periodText(array $months): string
{
    $year = substr($months[0]['title'], -4);

    return $year === substr($months[11]['title'], -4) ? 'in ' . $year : 'from ' . $months[0]['title'] . ' to ' . $months[11]['title'];
}

// One line under a chart: colour, name, percentage and number.
function legendRow(string $name, string $color, int $number, int $total, string $rowStyle, string $markStyle): string
{
    return '<div style="display:flex;align-items:center;gap:12px;' . $rowStyle . 'font-size:14px"><span style="width:10px;' . $markStyle . 'background:' . $color . '"></span><span style="flex:1">' . $name . '</span>'
        . '<span style="color:#586374;font-size:13px">' . percent($number, $total) . '%</span><span style="width:30px;text-align:right;font-weight:600;color:#14243A;font-variant-numeric:tabular-nums">' . $number . '</span></div>';
}

// "1 lease", "6 leases"
function countText(int $number, string $one, ?string $many = null): string
{
    return $number . ' ' . ($number === 1 ? $one : ($many ?? $one . 's'));
}

// How many windows the availability building has on one floor. Few homes give a smaller number,
// so that the building always has several floors. The design uses 16 for 128 homes.
function windowColumns(int $total): int
{
    return max(6, min(16, (int) ceil(sqrt($total * 2))));
}

// The first day of the month eleven months ago. With this month, that makes twelve months.
function firstOfLastTwelveMonths(): string
{
    return date('Y-m-d', strtotime(date('Y-m-01') . ' -11 months'));
}
