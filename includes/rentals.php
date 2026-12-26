<?php
// Rentals: the leases that tenants have accepted.
require_once __DIR__ . '/locations.php';
require_once __DIR__ . '/notifications.php';

// Closes leases whose last day has passed. init.php runs this on every page, so no timer is needed.
// The home stays closed to requests until its landlord opens it again.
function finishEndedRentals(): void
{
    $ended = db()->query(
        "SELECT l.id, l.property_id, l.tenant_id, p.title, p.landlord_id FROM rentals l JOIN properties p ON p.id = l.property_id
         WHERE l.status = 'active' AND l.end_date < CURDATE()"
    )->fetchAll();

    foreach ($ended as $rental) {
        db()->beginTransaction();
        try {
            $update = db()->prepare("UPDATE rentals SET status = 'completed' WHERE id = ? AND status = 'active'");
            $update->execute([$rental['id']]);
            // rowCount is 0 if another visitor's page did this a moment ago.
            if ($update->rowCount() === 1) {
                db()->prepare("UPDATE properties SET status = 'maintenance', is_open = 0 WHERE id = ? AND status = 'occupied'")->execute([$rental['property_id']]);
                notify($rental['landlord_id'], 'Lease ended', $rental['title'] . ' is empty. Open it to requests when it is ready.', 'landlord/properties.php');
                notify($rental['tenant_id'], 'Lease ended', 'Your lease for ' . $rental['title'] . ' has ended.', 'tenant/history.php');
            }
            db()->commit();
        } catch (Throwable $error) {
            db()->rollBack();
            throw $error;
        }
    }
}

// Lists rentals with their home, tenant and landlord, newest first.
// $only limits the list, for example ['l.tenant_id' => 5]. These names are written by us, never by a visitor.
function findRentals(array $only, string $search = '', int $limit = 100, int $page = 1): array
{
    [$where, $parameters] = rentalFilter($only, $search);
    $query = db()->prepare(
        "SELECT l.*, p.title, p.address, p.area, " . LOCATION_COLUMNS . ",
                CONCAT(t.first_name, ' ', t.last_name) AS tenant_name, t.email AS tenant_email, t.phone AS tenant_phone,
                CONCAT(o.first_name, ' ', o.last_name) AS landlord_name, o.email AS landlord_email, o.phone AS landlord_phone,
                (SELECT file_path FROM property_images i WHERE i.property_id = p.id ORDER BY i.is_cover DESC, i.sort_order LIMIT 1) AS cover
         $where ORDER BY l.start_date DESC, l.id DESC LIMIT ? OFFSET ?"
    );
    $query->execute([...$parameters, $limit, ($page - 1) * $limit]);

    return $query->fetchAll();
}

// How many rentals there are of each status, and in 'all'.
function countRentals(string $search = ''): array
{
    [$where, $parameters] = rentalFilter([], $search);
    $query = db()->prepare("SELECT l.status, COUNT(*) $where GROUP BY l.status");
    $query->execute($parameters);
    $counts = $query->fetchAll(PDO::FETCH_KEY_PAIR);

    return $counts + ['all' => array_sum($counts)];
}

// The part of the SQL that both functions above share.
function rentalFilter(array $only, string $search): array
{
    $sql = 'FROM rentals l
            JOIN properties p ON p.id = l.property_id
            JOIN users t ON t.id = l.tenant_id
            JOIN users o ON o.id = p.landlord_id
            ' . LOCATION_JOIN . '
            WHERE 1 = 1';
    $parameters = [];
    foreach ($only as $column => $value) {
        $sql .= " AND $column = ?";
        $parameters[] = $value;
    }
    if ($search !== '') {
        $sql .= " AND (p.title LIKE ? OR CONCAT(t.first_name, ' ', t.last_name) LIKE ? OR CONCAT(o.first_name, ' ', o.last_name) LIKE ?)";
        $like = '%' . addcslashes($search, '%_\\') . '%';
        array_push($parameters, $like, $like, $like);
    }

    return [$sql, $parameters];
}

// 'active', 'upcoming' (accepted, but not started yet) or 'completed'
function rentalState(array $rental): string
{
    return $rental['status'] === 'active' && $rental['start_date'] > date('Y-m-d') ? 'upcoming' : $rental['status'];
}

// Rent is due on the same day each month as the lease started. Returns null after the last one.
function nextPaymentDate(array $rental): ?string
{
    for ($month = 0; ($date = addMonths($rental['start_date'], $month)) <= $rental['end_date']; $month++) {
        if ($date >= date('Y-m-d')) {
            return $date;
        }
    }

    return null;
}

// The table of rentals. $people says who to show: ['landlord'] on Rental History, ['tenant'] for landlords, both for admins.
function rentalTable(array $rentals, array $people): string
{
    $headings = ['Property' => 30];
    foreach ($people as $person) {
        $headings[ucfirst($person)] = 20;
    }
    $headings += ['Lease' => 28, 'Rent' => 10, 'Status' => 12];
    $cell = TABLE_CELL_STYLE;

    $html = '<div class="scr" style="overflow-x:auto"><table class="t" style="width:100%;min-width:760px"><thead><tr>';
    foreach ($headings as $heading => $width) {
        $html .= '<th scope="col" style="' . TABLE_HEADING_STYLE . 'width:' . $width . '%">' . $heading . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rentals as $rental) {
        $html .= '<tr class="rw"><th scope="row" style="' . $cell . 'font-weight:600;color:#14243A">' . e($rental['title']) . '</th>';
        foreach ($people as $person) {
            $html .= '<td style="' . $cell . '">' . e($rental[$person . '_name'])
                . ($person === 'tenant' ? '<div style="margin-top:3px;font-size:13px;color:#586374">' . e($rental['tenant_email']) . '</div>' : '') . '</td>';
        }
        $html .= '<td style="' . $cell . 'color:#586374">' . shortDate($rental['start_date']) . ' to ' . shortDate($rental['end_date']) . '</td>'
            . '<td style="' . $cell . 'font-variant-numeric:tabular-nums">' . money($rental['monthly_rent']) . '</td>'
            . '<td style="' . $cell . '">' . statusBadge(rentalState($rental)) . '</td></tr>';
    }

    return $html . '</tbody></table></div>';
}
