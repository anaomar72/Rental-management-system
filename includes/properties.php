<?php
// Reading, checking and saving properties.
require_once __DIR__ . '/locations.php';
require_once __DIR__ . '/notifications.php';

const PROPERTY_TYPES = ['House', 'Villa', 'Apartment', 'Townhouse', 'Loft'];
const MAX_PHOTOS = 8;
const MAX_PHOTO_MEGABYTES = 5;

// Finds one property, but only if it belongs to this landlord. Admin pages pass null, which means any landlord.
// Every page and action uses this, so a landlord can never change someone else's listing.
// Use $lock = true inside a transaction to stop two changes happening at the same moment.
function findOwnProperty(int $propertyId, ?int $landlordId, bool $lock = false): ?array
{
    $query = db()->prepare(
        "SELECT * FROM properties WHERE id = ? AND (? IS NULL OR landlord_id = ?) AND status <> 'archived'" . ($lock ? ' FOR UPDATE' : '')
    );
    $query->execute([$propertyId, $landlordId, $landlordId]);

    return $query->fetch() ?: null;
}

function propertyPhotos(int $propertyId): array
{
    $query = db()->prepare('SELECT * FROM property_images WHERE property_id = ? ORDER BY is_cover DESC, sort_order, id');
    $query->execute([$propertyId]);

    return $query->fetchAll();
}

function propertyAmenityIds(int $propertyId): array
{
    $query = db()->prepare('SELECT amenity_id FROM property_amenities WHERE property_id = ?');
    $query->execute([$propertyId]);

    return $query->fetchAll(PDO::FETCH_COLUMN);
}

// True while a tenant has been approved but has not accepted the lease yet.
function hasApprovedRequest(int $propertyId): bool
{
    $query = db()->prepare("SELECT 1 FROM rental_requests WHERE property_id = ? AND status = 'approved' LIMIT 1");
    $query->execute([$propertyId]);

    return (bool) $query->fetch();
}

// Checks the text fields of the form. Returns a list of messages, empty if all is correct.
function propertyErrors(array $values): array
{
    $errors = [];

    foreach (['title' => [120, 'Give the property a title.']] as $name => [$maxLength, $message]) {
        if ($values[$name] === '') {
            $errors[$name] = $message;
        } elseif (mb_strlen($values[$name]) > $maxLength) {
            $errors[$name] = 'Use ' . $maxLength . ' characters or fewer.';
        }
    }

    if (!preg_match('/^[1-9]\d{0,2}(,?\d{3})*$/D', $values['rent']) || (int) str_replace(',', '', $values['rent']) > 9999999) {
        $errors['rent'] = 'Enter a whole amount, such as 450.';
    }

    foreach (['bedrooms' => [50, 'Enter 1 or more.'], 'bathrooms' => [50, 'Enter 1 or more.'], 'floor_area' => [60000, 'Enter the area.']] as $name => [$max, $message]) {
        if (filter_var($values[$name], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors[$name] = $message;
        } elseif ((int) $values[$name] > $max) {
            $errors[$name] = 'Enter ' . $max . ' or less.';
        }
    }

    if ($values['available_from'] !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $values['available_from']);
        if (!$date || $date->format('Y-m-d') !== $values['available_from'] || $values['available_from'] < '2000-01-01') {
            $errors['available_from'] = 'Choose a full date, or leave it empty.';
        }
    }

    return $errors + locationErrors($values, 'all');
}

// Every feature a home can have: [1 => 'Garden', ...]
function allAmenities(): array
{
    return db()->query('SELECT id, name FROM amenities ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
}

// The landlords an admin can choose: the active ones, and the present landlord of the home.
function landlordChoices(int $currentLandlordId): array
{
    $query = db()->prepare(
        "SELECT id, CONCAT(first_name, ' ', last_name) FROM users
         WHERE role = 'landlord' AND (status = 'active' OR id = ?) ORDER BY first_name, last_name"
    );
    $query->execute([$currentLandlordId]);

    return $query->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Reads the sent property form, checks it and saves it. Used by the API and by the form page.
// $property is the saved home, or null for a new one. $landlordId is null for an admin.
// It worked when 'errors' (messages beside a box) and 'alert' (a general message) are empty.
function submitProperty(?array $property, ?int $landlordId): array
{
    $values = [];
    foreach (['title', 'type', 'rent', 'bedrooms', 'bathrooms', 'floor_area', 'description', 'available_from', 'country', 'region', 'city', 'district', 'area', 'address'] as $name) {
        $values[$name] = postText($name);
    }
    $values['description'] = mb_substr($values['description'], 0, 5000);
    $errors = propertyErrors($values);
    $alert = '';

    if (!in_array($values['type'], PROPERTY_TYPES, true)) {
        $values['type'] = 'House';
        $alert = 'Choose a property type from the list.';
    }

    $sentAmenities = is_array($_POST['amenities'] ?? null) ? array_map('toId', $_POST['amenities']) : [];
    $amenities = array_values(array_intersect(array_keys(allAmenities()), $sentAmenities));

    // An admin chooses the landlord of a new property. The landlord of an existing one stays the same.
    $owner = $property['landlord_id'] ?? $landlordId ?? toId($_POST['landlord'] ?? '');
    if (!$property && $landlordId === null && !isset(landlordChoices(0)[$owner])) {
        $owner = 0;
        $alert = 'Choose the landlord from the list.';
    }

    $newPhotos = uploadedFiles('photos');
    $removeIds = is_array($_POST['remove_photos'] ?? null) ? array_map('toId', $_POST['remove_photos']) : [];
    $oldPhotos = $property ? propertyPhotos($property['id']) : [];
    $keptPhotos = array_filter($oldPhotos, fn ($photo) => !in_array($photo['id'], $removeIds));
    $photoCount = count($keptPhotos) + count($newPhotos);

    if ($photoCount === 0) {
        $errors['photos'] = 'Add at least one photo.';
    } elseif ($photoCount > MAX_PHOTOS) {
        $errors['photos'] = 'Use ' . MAX_PHOTOS . ' photos or fewer.';
    }
    foreach ($newPhotos as $file) {
        $problem = pictureError($file, MAX_PHOTO_MEGABYTES);
        if ($problem !== '') {
            $errors['photos'] = $problem;
        }
    }

    if (!csrfIsValid()) {
        $alert = 'This page was open for too long, or the photos were too large. Please try again.';
    }

    $id = $property['id'] ?? null;
    if (!$errors && $alert === '') {
        try {
            $id = saveProperty($id, $owner, $values, $amenities, [
                'new'    => $newPhotos,
                'remove' => $removeIds,
                'cover'  => toId($_POST['cover'] ?? ''),
            ]);
            if ($landlordId === null) {
                notify($owner, $property ? 'Property changed' : 'Property added', 'An administrator ' . ($property ? 'changed ' : 'added ') . $values['title'], 'landlord/properties.php');
            }
        } catch (Exception $error) {
            error_log('Saving a property failed: ' . $error->getMessage());
            $alert = 'The property could not be saved. Please try again.';
        }
    }

    return ['id' => $id, 'values' => $values, 'amenities' => $amenities, 'owner' => $owner, 'errors' => $errors, 'alert' => $alert];
}

// Adds a new property ($propertyId is null) or updates an existing one.
// A transaction means everything is saved, or nothing is.
//
// It returns the id of the property.
// $photos has: 'new' uploaded files, 'remove' photo ids to delete, 'cover' the id of the cover photo or 0
function saveProperty(?int $propertyId, int $landlordId, array $values, array $amenityIds, array $photos): int
{
    $columns = [
        'title'          => $values['title'],
        'type'           => $values['type'],
        ...locationColumns($values),
        'rent'           => str_replace(',', '', $values['rent']),
        'bedrooms'       => $values['bedrooms'],
        'bathrooms'      => $values['bathrooms'],
        'floor_area'     => $values['floor_area'],
        'description'    => $values['description'] === '' ? null : $values['description'],
        'available_from' => $values['available_from'] === '' ? null : $values['available_from'],
    ];
    $savedFiles = [];
    $filesToDelete = [];

    db()->beginTransaction();
    try {
        if ($propertyId === null) {
            db()->prepare(
                'INSERT INTO properties (landlord_id, ' . implode(', ', array_keys($columns)) . ')
                 VALUES (?' . str_repeat(', ?', count($columns)) . ')'
            )->execute([$landlordId, ...array_values($columns)]);
            $propertyId = (int) db()->lastInsertId();
        } else {
            db()->prepare(
                'UPDATE properties SET ' . implode(' = ?, ', array_keys($columns)) . ' = ?, updated_at = NOW() WHERE id = ? AND landlord_id = ?'
            )->execute([...array_values($columns), $propertyId, $landlordId]);
        }

        // Features: remove the old choices, then add the ticked ones.
        db()->prepare('DELETE FROM property_amenities WHERE property_id = ?')->execute([$propertyId]);
        $addAmenity = db()->prepare('INSERT INTO property_amenities (property_id, amenity_id) VALUES (?, ?)');
        foreach ($amenityIds as $amenityId) {
            $addAmenity->execute([$propertyId, $amenityId]);
        }

        // Photos: delete, add, then make sure there is exactly one cover.
        $deletePhoto = db()->prepare('DELETE FROM property_images WHERE id = ? AND property_id = ?');
        foreach (propertyPhotos($propertyId) as $photo) {
            if (in_array($photo['id'], $photos['remove'])) {
                $deletePhoto->execute([$photo['id'], $propertyId]);
                $filesToDelete[] = $photo['file_path'];
            }
        }

        $query = db()->prepare('SELECT COALESCE(MAX(sort_order) + 1, 0) FROM property_images WHERE property_id = ?');
        $query->execute([$propertyId]);
        $sortOrder = (int) $query->fetchColumn();
        $addPhoto = db()->prepare('INSERT INTO property_images (property_id, file_path, sort_order) VALUES (?, ?, ?)');
        foreach ($photos['new'] as $file) {
            $path = savePicture($file, 'properties');
            $savedFiles[] = $path;
            $addPhoto->execute([$propertyId, $path, $sortOrder++]);
        }

        $remainingIds = array_column(propertyPhotos($propertyId), 'id');
        $coverId = in_array($photos['cover'], $remainingIds) ? $photos['cover'] : $remainingIds[0];
        db()->prepare('UPDATE property_images SET is_cover = (id = ?) WHERE property_id = ?')->execute([$coverId, $propertyId]);

        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        array_map('deletePicture', $savedFiles);
        throw $error;
    }

    // Files are deleted last, when we know the database was saved.
    array_map('deletePicture', $filesToDelete);

    return $propertyId;
}

// Removes a listing. Returns a message if it is not allowed, or '' if it worked.
// A home with past rentals is archived instead, because its history must stay.
function deleteProperty(int $propertyId, ?int $landlordId): string
{
    db()->beginTransaction();
    try {
        $property = findOwnProperty($propertyId, $landlordId, true);
        $problem = match (true) {
            $property === null               => 'That property was not found.',
            $property['status'] === 'occupied' => $property['title'] . ' is occupied, so it cannot be deleted.',
            hasApprovedRequest($propertyId)  => $property['title'] . ' has an approved tenant, so it cannot be deleted.',
            default                          => '',
        };
        if ($problem !== '') {
            db()->rollBack();
            return $problem;
        }

        // Tell every tenant who is still waiting for an answer.
        $query = db()->prepare("SELECT tenant_id FROM rental_requests WHERE property_id = ? AND status = 'pending'");
        $query->execute([$propertyId]);
        foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $tenantId) {
            notify($tenantId, 'Listing removed', $property['title'] . ' is no longer available.', 'tenant/requests.php');
        }

        if ($landlordId === null) {
            notify($property['landlord_id'], 'Property deleted', 'An administrator deleted ' . $property['title'], 'landlord/properties.php');
        }

        $filesToDelete = [];
        $query = db()->prepare('SELECT 1 FROM rentals WHERE property_id = ? LIMIT 1');
        $query->execute([$propertyId]);
        if ($query->fetch()) {
            db()->prepare("UPDATE rental_requests SET status = 'rejected', rejection_reason = 'This home is no longer listed.', decided_at = NOW()
                           WHERE property_id = ? AND status = 'pending'")->execute([$propertyId]);
            db()->prepare("UPDATE properties SET status = 'archived', is_open = 0 WHERE id = ?")->execute([$propertyId]);
        } else {
            $filesToDelete = array_column(propertyPhotos($propertyId), 'file_path');
            db()->prepare('DELETE FROM properties WHERE id = ?')->execute([$propertyId]);
        }
        db()->commit();
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }

    array_map('deletePicture', $filesToDelete);

    return '';
}
