<?php
// Rental requests, from sending one to accepting the lease.
//
// The journey:  pending -> approved -> completed (the tenant accepted, a rental was created)
// Other ends:   pending -> rejected,  pending or approved -> withdrawn
require_once __DIR__ . '/properties.php';
require_once __DIR__ . '/homes.php';

const LEASE_TERMS = [12, 6, 24];
const MAX_MESSAGE = 1000;
const MAX_REASON = 500;
const LANDLORD_NOT_ACTIVE = 'The landlord\'s account is not active at the moment, so this lease cannot be accepted. You can wait or decline.';

// Runs several database changes as one. $work returns '' when all is well, or a message for the user.
// If there is a message or an error, nothing is saved.
function allOrNothing(callable $work): string
{
    db()->beginTransaction();
    try {
        $problem = $work();
        $problem === '' ? db()->commit() : db()->rollBack();

        return $problem;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

// The first day a tenant can move in: today, or later if the home is not free yet.
function earliestMoveIn(array $home): string
{
    return max(date('Y-m-d'), $home['available_from'] ?? '');
}

function requestErrors(array $values, array $home): array
{
    $errors = [];
    $earliest = earliestMoveIn($home);
    $latest = addMonths($earliest, 12);

    $date = DateTime::createFromFormat('!Y-m-d', $values['move_in_date']);
    if (!$date || $date->format('Y-m-d') !== $values['move_in_date']) {
        $errors['move_in_date'] = 'Choose a move-in date.';
    } elseif ($values['move_in_date'] < $earliest || $values['move_in_date'] > $latest) {
        $errors['move_in_date'] = 'Choose a date from ' . longDate($earliest) . ' to ' . longDate($latest) . '.';
    }
    if (!in_array(toId($values['term_months']), LEASE_TERMS, true)) {
        $errors['term_months'] = 'Choose a lease term from the list.';
    }
    if (mb_strlen($values['message']) > MAX_MESSAGE) {
        $errors['message'] = 'Keep the message under ' . number_format(MAX_MESSAGE) . ' characters.';
    }

    return $errors;
}

// The tenant's own request for this home that is still waiting or approved, or null.
function findOpenRequest(int $propertyId, int $tenantId): ?array
{
    $query = db()->prepare("SELECT * FROM rental_requests WHERE property_id = ? AND tenant_id = ? AND status IN ('pending', 'approved') LIMIT 1");
    $query->execute([$propertyId, $tenantId]);

    return $query->fetch() ?: null;
}

function sendRequest(int $propertyId, array $tenant, array $values): string
{
    return allOrNothing(function () use ($propertyId, $tenant, $values): string {
        // FOR UPDATE makes everyone else who changes this home wait until we are done.
        db()->prepare('SELECT id FROM properties WHERE id = ? FOR UPDATE')->execute([$propertyId]);
        $home = findVisibleHome($propertyId, $tenant);

        if ($home === null || !$home['is_listed']) {
            return 'This home is not taking requests any more.';
        }
        if (findOpenRequest($propertyId, $tenant['id'])) {
            return 'You already have an open request for ' . $home['title'] . '.';
        }

        db()->prepare('INSERT INTO rental_requests (property_id, tenant_id, move_in_date, term_months, message) VALUES (?, ?, ?, ?, ?)')
            ->execute([$propertyId, $tenant['id'], $values['move_in_date'], $values['term_months'], $values['message'] === '' ? null : $values['message']]);

        $text = $tenant['first_name'] . ' ' . $tenant['last_name'] . ' requested ' . $home['title'];
        notify($home['landlord_id'], 'New rental request', $text, 'landlord/requests.php');
        notifyAdmins('New rental request', $text, 'admin/requests.php');

        return '';
    });
}

// Locks a home and one of its requests, always in this order, so two people cannot decide at the same moment.
// Returns the request with everything the functions below need, or null.
function lockRequest(int $propertyId, int $requestId): ?array
{
    db()->prepare('SELECT id FROM properties WHERE id = ? FOR UPDATE')->execute([$propertyId]);
    db()->prepare('SELECT id FROM rental_requests WHERE id = ? FOR UPDATE')->execute([$requestId]);

    $query = db()->prepare(
        "SELECT r.*, p.title, p.landlord_id, p.rent, p.status AS property_status,
                CONCAT(t.first_name, ' ', t.last_name) AS tenant_name, t.status AS tenant_status,
                CONCAT(o.first_name, ' ', o.last_name) AS landlord_name, o.status AS landlord_status
         FROM rental_requests r
         JOIN properties p ON p.id = r.property_id
         JOIN users t ON t.id = r.tenant_id
         JOIN users o ON o.id = p.landlord_id
         WHERE r.id = ? AND p.id = ?"
    );
    $query->execute([$requestId, $propertyId]);

    return $query->fetch() ?: null;
}

// Which home does this request belong to? Asked before locking, because the home is locked first.
function requestPropertyId(int $requestId): int
{
    $query = db()->prepare('SELECT property_id FROM rental_requests WHERE id = ?');
    $query->execute([$requestId]);

    return (int) $query->fetchColumn();
}

// After an approval ends without a lease, the home can take requests again.
// A home under maintenance stays closed until its landlord opens it.
function reopenHome(int $propertyId): void
{
    db()->prepare("UPDATE properties SET is_open = 1 WHERE id = ? AND status = 'available'")->execute([$propertyId]);
}

function setRequestStatus(int $requestId, string $status, ?string $reason = null): void
{
    db()->prepare('UPDATE rental_requests SET status = ?, rejection_reason = ?, decided_at = NOW() WHERE id = ?')
        ->execute([$status, $reason, $requestId]);
}

function withdrawRequest(int $requestId, array $tenant): string
{
    $propertyId = requestPropertyId($requestId);

    return allOrNothing(function () use ($propertyId, $requestId, $tenant): string {
        $request = lockRequest($propertyId, $requestId);
        if ($request === null || $request['tenant_id'] !== $tenant['id']) {
            return 'That request was not found.';
        }
        if (!in_array($request['status'], ['pending', 'approved'], true)) {
            return 'This request is already ' . $request['status'] . '.';
        }

        setRequestStatus($requestId, 'withdrawn');
        if ($request['status'] === 'approved') {
            reopenHome($propertyId);
        }
        notify($request['landlord_id'], 'Request withdrawn', $request['tenant_name'] . ' withdrew the request for ' . $request['title'], 'landlord/requests.php');

        return '';
    });
}

// Only the landlord of the home, or an admin, may answer a request.
function mayDecide(?array $request, array $user): bool
{
    return $request !== null && ($user['role'] === 'admin' || $request['landlord_id'] === $user['id']);
}

// Who answered? The tenant's message must not name the landlord when an admin did it.
function deciderName(array $request, array $user): string
{
    return $user['role'] === 'admin' ? 'An administrator' : $request['landlord_name'];
}

// The landlord is told when an admin answered for them.
function tellLandlord(array $request, array $user, string $answer): void
{
    if ($user['role'] === 'admin') {
        notify($request['landlord_id'], 'Request ' . $answer, 'An administrator ' . $answer . ' the request from ' . $request['tenant_name'] . ' for ' . $request['title'], 'landlord/requests.php');
    }
}

function approveRequest(int $requestId, array $user): string
{
    $propertyId = requestPropertyId($requestId);

    return allOrNothing(function () use ($propertyId, $requestId, $user): string {
        $request = lockRequest($propertyId, $requestId);
        if (!mayDecide($request, $user)) {
            return 'That request was not found.';
        }
        if ($request['status'] !== 'pending') {
            return 'This request is already ' . $request['status'] . '.';
        }
        if ($request['landlord_status'] !== 'active') {
            return 'This landlord\'s account is suspended.';
        }
        if ($request['tenant_status'] !== 'active') {
            return 'This tenant\'s account is suspended.';
        }
        if (in_array($request['property_status'], ['occupied', 'archived'], true)) {
            return $request['title'] . ' is ' . $request['property_status'] . ', so it cannot be promised to a tenant.';
        }
        if (hasApprovedRequest($propertyId)) {
            return $request['title'] . ' already has an approved tenant. Cancel that approval first.';
        }

        setRequestStatus($requestId, 'approved');
        db()->prepare('UPDATE properties SET is_open = 0 WHERE id = ?')->execute([$propertyId]);
        notify($request['tenant_id'], 'Request approved', deciderName($request, $user) . ' approved ' . $request['title'], 'tenant/requests.php');
        tellLandlord($request, $user, 'approved');

        return '';
    });
}

// Rejects a pending request, or cancels an approval that the tenant has not accepted yet.
function rejectRequest(int $requestId, array $user, string $reason): string
{
    if (mb_strlen($reason) > MAX_REASON) {
        return 'Keep the reason under ' . MAX_REASON . ' characters.';
    }
    $propertyId = requestPropertyId($requestId);

    return allOrNothing(function () use ($propertyId, $requestId, $user, $reason): string {
        $request = lockRequest($propertyId, $requestId);
        if (!mayDecide($request, $user)) {
            return 'That request was not found.';
        }
        if (!in_array($request['status'], ['pending', 'approved'], true)) {
            return 'This request is already ' . $request['status'] . '.';
        }

        setRequestStatus($requestId, 'rejected', $reason === '' ? null : $reason);
        if ($request['status'] === 'approved') {
            reopenHome($propertyId);
        }
        notify($request['tenant_id'], 'Request not accepted', deciderName($request, $user) . ' did not accept your request for ' . $request['title'], 'tenant/requests.php');
        tellLandlord($request, $user, 'rejected');

        return '';
    });
}

// First and last day of the lease. If the move-in date has already passed, the lease starts today.
function leaseDates(array $request): array
{
    $start = max(date('Y-m-d'), $request['move_in_date']);
    $end = date('Y-m-d', strtotime(addMonths($start, $request['term_months']) . ' -1 day'));

    return [$start, $end];
}

// The tenant accepts: the rental is created and the home becomes occupied.
// $rentSeen is the rent that was on the tenant's screen.
function acceptLease(int $requestId, array $tenant, string $rentSeen): string
{
    $propertyId = requestPropertyId($requestId);

    return allOrNothing(function () use ($propertyId, $requestId, $tenant, $rentSeen): string {
        $request = lockRequest($propertyId, $requestId);
        if ($request === null || $request['tenant_id'] !== $tenant['id']) {
            return 'That request was not found.';
        }
        if ($request['status'] !== 'approved') {
            return 'This request is ' . $request['status'] . ', so there is no lease to accept.';
        }
        // Locked, so an admin cannot suspend the landlord halfway through.
        $query = db()->prepare('SELECT status FROM users WHERE id = ? FOR UPDATE');
        $query->execute([$request['landlord_id']]);
        if ($query->fetchColumn() !== 'active') {
            return LANDLORD_NOT_ACTIVE;
        }
        if (in_array($request['property_status'], ['occupied', 'archived'], true)) {
            return $request['title'] . ' is no longer available.';
        }
        if ($request['rent'] !== $rentSeen) {
            return 'The landlord changed the rent. Please read the lease again.';
        }

        // Locking the tenant's own row stops two leases being accepted at once in two tabs.
        db()->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$tenant['id']]);
        [$start, $end] = leaseDates($request);
        $query = db()->prepare(
            "SELECT p.title, l.end_date FROM rentals l JOIN properties p ON p.id = l.property_id
             WHERE l.tenant_id = ? AND l.status = 'active' AND l.start_date <= ? AND l.end_date >= ? LIMIT 1 FOR UPDATE"
        );
        $query->execute([$tenant['id'], $end, $start]);
        if ($other = $query->fetch()) {
            return 'You already rent ' . $other['title'] . ' until ' . longDate($other['end_date']) . '. A new lease must start after that.';
        }

        db()->prepare('INSERT INTO rentals (request_id, property_id, tenant_id, monthly_rent, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$requestId, $propertyId, $tenant['id'], $request['rent'], $start, $end]);
        db()->prepare("UPDATE rental_requests SET status = 'completed' WHERE id = ?")->execute([$requestId]);
        db()->prepare("UPDATE properties SET status = 'occupied', is_open = 0 WHERE id = ?")->execute([$propertyId]);

        // The other tenants who asked for this home get an answer too.
        $query = db()->prepare("SELECT id, tenant_id FROM rental_requests WHERE property_id = ? AND status = 'pending' FOR UPDATE");
        $query->execute([$propertyId]);
        foreach ($query->fetchAll() as $waiting) {
            setRequestStatus($waiting['id'], 'rejected', 'This home has been rented to another tenant.');
            notify($waiting['tenant_id'], 'Request not accepted', $request['title'] . ' has been rented to another tenant', 'tenant/requests.php');
        }

        $text = $request['tenant_name'] . ' accepted the lease for ' . $request['title'];
        notify($request['landlord_id'], 'Lease accepted', $text, 'landlord/rentals.php');
        notifyAdmins('Lease accepted', $text, 'admin/rentals.php');

        return '';
    });
}

// Lists requests with their home, tenant and landlord, newest first.
// $only limits the list, for example ['p.landlord_id' => 2, 'r.status' => 'pending'].
// These names are written by us in the code and never come from a visitor.
function findRequests(array $only, string $search = '', int $limit = 100, int $page = 1): array
{
    $where = '1 = 1';
    $parameters = [];
    foreach ($only as $column => $value) {
        $where .= " AND $column = ?";
        $parameters[] = $value;
    }
    if ($search !== '') {
        $where .= " AND (p.title LIKE ? OR CONCAT(t.first_name, ' ', t.last_name) LIKE ?)";
        $like = '%' . addcslashes($search, '%_\\') . '%';
        array_push($parameters, $like, $like);
    }

    $query = db()->prepare(
        "SELECT r.*, p.title, p.address, p.area, " . LOCATION_COLUMNS . ", p.landlord_id, COALESCE(l.monthly_rent, p.rent) AS rent,
                t.first_name AS tenant_first, t.last_name AS tenant_last, t.email AS tenant_email, t.phone AS tenant_phone,
                CONCAT(o.first_name, ' ', o.last_name) AS landlord_name, o.first_name AS landlord_first, o.status AS landlord_status,
                (SELECT file_path FROM property_images i WHERE i.property_id = p.id ORDER BY i.is_cover DESC, i.sort_order LIMIT 1) AS cover
         FROM rental_requests r
         JOIN properties p ON p.id = r.property_id
         JOIN users t ON t.id = r.tenant_id
         JOIN users o ON o.id = p.landlord_id
         LEFT JOIN rentals l ON l.request_id = r.id
         " . LOCATION_JOIN . "
         WHERE $where ORDER BY r.created_at DESC, r.id DESC LIMIT ? OFFSET ?"
    );
    $query->execute([...$parameters, $limit, ($page - 1) * $limit]);

    return $query->fetchAll();
}

// How many requests there are of each status. $landlordId null counts everyone's.
function countRequests(?int $landlordId, string $search = ''): array
{
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $query = db()->prepare(
        "SELECT r.status, COUNT(*) FROM rental_requests r
         JOIN properties p ON p.id = r.property_id JOIN users t ON t.id = r.tenant_id
         WHERE (? IS NULL OR p.landlord_id = ?) AND (p.title LIKE ? OR CONCAT(t.first_name, ' ', t.last_name) LIKE ?)
         GROUP BY r.status"
    );
    $query->execute([$landlordId, $landlordId, $like, $like]);
    $counts = $query->fetchAll(PDO::FETCH_KEY_PAIR);

    return $counts + ['all' => array_sum($counts)];
}
