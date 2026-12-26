<?php
// Finding homes to rent. Used by the homepage, Browse Homes and Property Details.

require_once __DIR__ . '/properties.php';

const HOMES_PER_PAGE = 12;
const RENT_LIMITS = [500, 1000, 2500, 4000, 6000];   // US dollars per month

// Everyone can see a home when it is available, open to requests, has a photo,
// and its landlord is active.
const OPEN_HOME = "p.status = 'available' AND p.is_open = 1 AND u.status = 'active'
    AND EXISTS (SELECT 1 FROM property_images x WHERE x.property_id = p.id)";

// Reads the search from the address, for example homes.php?district=6&max=1000
// Anything unexpected becomes "no filter".
function readHomeFilter(): array
{
    $text = fn (string $name): string => is_string($_GET[$name] ?? null) ? trim($_GET[$name]) : '';

    return [
        'q'    => mb_substr($text('q'), 0, 100),
        'type' => in_array($text('type'), PROPERTY_TYPES, true) ? $text('type') : '',
        'max'  => in_array(toId($text('max')), RENT_LIMITS, true) ? toId($text('max')) : '',
        'beds' => in_array(toId($text('beds')), [1, 2, 3], true) ? toId($text('beds')) : '',
    ] + readLocationFilter();
}

// Returns ['total' => how many homes match, 'homes' => the ones for this page]
function findOpenHomes(array $filter, int $limit, int $page = 1): array
{
    $where = OPEN_HOME;
    $parameters = [];

    if ($filter['q'] !== '') {
        // House details are private, so the public search does not look in them.
        $where .= ' AND (p.title LIKE ? OR p.area LIKE ? OR d.name LIKE ? OR c.name LIKE ?)';
        $like = '%' . addcslashes($filter['q'], '%_\\') . '%';
        array_push($parameters, $like, $like, $like, $like);
    }
    if ($filter['city'] !== '') {
        $where .= ' AND d.city_id = ?';
        $parameters[] = $filter['city'];
    }
    if ($filter['district'] !== '') {
        $where .= ' AND p.district_id = ?';
        $parameters[] = $filter['district'];
    }
    if ($filter['type'] !== '') {
        $where .= ' AND p.type = ?';
        $parameters[] = $filter['type'];
    }
    if ($filter['max'] !== '') {
        $where .= ' AND p.rent <= ?';
        $parameters[] = $filter['max'];
    }
    if ($filter['beds'] !== '') {
        $where .= ' AND p.bedrooms >= ?';
        $parameters[] = $filter['beds'];
    }

    $from = 'FROM properties p JOIN users u ON u.id = p.landlord_id ' . LOCATION_JOIN . ' WHERE ' . $where;
    $query = db()->prepare('SELECT COUNT(*) ' . $from);
    $query->execute($parameters);
    $total = (int) $query->fetchColumn();

    $query = db()->prepare(
        'SELECT p.*, ' . LOCATION_COLUMNS . ', (SELECT file_path FROM property_images i WHERE i.property_id = p.id ORDER BY i.is_cover DESC, i.sort_order LIMIT 1) AS cover '
        . $from . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ? OFFSET ?'
    );
    $query->execute([...$parameters, $limit, ($page - 1) * $limit]);

    return ['total' => $total, 'homes' => $query->fetchAll()];
}

// Finds one home, or null if this person may not see it.
// Homes that are not open can still be seen by their landlord, an admin,
// and tenants who have sent a request for it.
function findVisibleHome(int $propertyId, ?array $user): ?array
{
    $query = db()->prepare(
        'SELECT p.*, ' . LOCATION_COLUMNS . ', u.first_name, u.last_name, u.avatar, (' . OPEN_HOME . ") AS is_listed,
                (SELECT COUNT(*) FROM properties o WHERE o.landlord_id = u.id AND o.status <> 'archived') AS landlord_homes
         FROM properties p JOIN users u ON u.id = p.landlord_id " . LOCATION_JOIN . ' WHERE p.id = ?'
    );
    $query->execute([$propertyId]);
    $home = $query->fetch();

    if (!$home) {
        return null;
    }
    if ($home['is_listed'] || ($user && ($user['role'] === 'admin' || $user['id'] === $home['landlord_id']))) {
        return $home;
    }
    if ($user && $user['role'] === 'tenant') {
        $query = db()->prepare('SELECT 1 FROM rental_requests WHERE property_id = ? AND tenant_id = ? LIMIT 1');
        $query->execute([$propertyId, $user['id']]);

        return $query->fetch() ? $home : null;
    }

    return null;
}
