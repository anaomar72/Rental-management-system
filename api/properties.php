<?php
// The properties API. It answers with JSON instead of an HTML page.
//
//   GET    api/properties.php?district=6   readAll         everyone
//   GET    api/properties.php?id=2         readOne         everyone
//   POST   api/properties.php              createProperty  landlord, admin
//   PUT    api/properties.php?id=2         updateProperty  landlord (own homes), admin
//   DELETE api/properties.php?id=2         deleteOne       landlord (own homes), admin
//
// PHP can only read uploaded photos from a POST request. So the edit form sends POST
// with the extra field _method=PUT, which means the same as PUT.
//
// Every answer has: status (true or false) and message. Some also have data or errors.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/homes.php';
require __DIR__ . '/../includes/uploads.php';

// Sends the answer and stops. $code is the HTTP status code, for example 404 for "not found".
function sendJson(int $code, bool $status, string $message, array $more = []): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'message' => $message] + $more, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Changing data is only for signed-in landlords and admins, and only from our own pages.
function requireEditor(): array
{
    $user = currentUser();

    if ($user === null) {
        if (!isset($_SESSION['flash'])) {
            setFlash('error', 'Please sign in to do that.');   // shown on the sign in page
        }
        sendJson(401, false, 'Please sign in first.');
    }
    if (!in_array($user['role'], ['landlord', 'admin'], true)) {
        sendJson(403, false, 'You do not have access to that.');
    }
    if (!csrfIsValid()) {
        sendJson(403, false, 'This page was open for too long, or the photos were too large. Please reload the page.');
    }

    return $user;
}

// Chooses what everyone may know about a home. The house details (address) are private, so they are not here.
function publicData(array $home): array
{
    return [
        'id'         => $home['id'],
        'title'      => $home['title'],
        'type'       => $home['type'],
        'rent'       => (float) $home['rent'],
        'bedrooms'   => $home['bedrooms'],
        'bathrooms'  => $home['bathrooms'],
        'floor_area' => $home['floor_area'],
        'area'       => $home['area'],
        'district'   => $home['district'],
        'city'       => $home['city'],
        'country'    => $home['country'],
        'link'       => url('property.php?id=' . $home['id']),
    ];
}

function readAll(): never
{
    $filter = readHomeFilter();
    $page = max(1, toId($_GET['page'] ?? ''));
    $result = findOpenHomes($filter, HOMES_PER_PAGE, $page);

    $homes = [];
    foreach ($result['homes'] as $home) {
        $homes[] = publicData($home) + ['photo' => url($home['cover'])];
    }

    sendJson(200, true, $result['total'] . ($result['total'] === 1 ? ' home fits' : ' homes fit') . ' your search', [
        'data'     => $homes,
        'total'    => $result['total'],
        'page'     => $page,
        'per_page' => HOMES_PER_PAGE,
    ]);
}

function readOne(int $id): never
{
    $home = findVisibleHome($id, currentUser());
    if ($home === null) {
        sendJson(404, false, 'That property was not found.');
    }

    $photos = array_map('url', array_column(propertyPhotos($id), 'file_path'));
    sendJson(200, true, 'Property found', ['data' => publicData($home) + [
        'description'    => $home['description'],
        'available_from' => $home['available_from'],
        'photos'         => $photos,
    ]]);
}

function createProperty(): never
{
    $user = requireEditor();
    sendSaved(submitProperty(null, ownerLimit($user)), 201, 'Property saved and listed');
}

function updateProperty(int $id): never
{
    $user = requireEditor();
    $property = findOwnProperty($id, ownerLimit($user));
    if ($property === null) {
        sendJson(404, false, 'That property was not found.');
    }
    sendSaved(submitProperty($property, ownerLimit($user)), 200, 'Your changes were saved');
}

function deleteOne(int $id): never
{
    $user = requireEditor();
    $property = findOwnProperty($id, ownerLimit($user));
    if ($property === null) {
        sendJson(404, false, 'That property was not found.');
    }

    $problem = deleteProperty($id, ownerLimit($user));
    if ($problem !== '') {
        sendJson(409, false, $problem);   // 409 means: not possible in its present state
    }
    sendJson(200, true, $property['title'] . ' was deleted');
}

// A landlord may only change their own homes. For an admin there is no limit, which is null.
function ownerLimit(array $user): ?int
{
    return $user['role'] === 'admin' ? null : $user['id'];
}

// Answers after saving: the new data, or the mistakes to show beside each box.
function sendSaved(array $result, int $code, string $message): never
{
    if ($result['errors']) {
        sendJson(422, false, 'Please check the marked boxes.', ['errors' => $result['errors']]);
    }
    if ($result['alert'] !== '') {
        sendJson(422, false, $result['alert']);
    }
    sendJson($code, true, $message, ['data' => ['id' => $result['id']]]);
}

// Choose the function that belongs to the request.
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && postText('_method') === 'PUT') {
    $method = 'PUT';
}
if ($method === 'PUT' && $_SERVER['REQUEST_METHOD'] === 'PUT') {
    parse_str(file_get_contents('php://input'), $_POST);   // PHP fills $_POST only for POST requests
}
$id = toId($_GET['id'] ?? '');

try {
    switch ($method) {
        case 'GET':
            isset($_GET['id']) ? readOne($id) : readAll();
            break;
        case 'POST':
            createProperty();
            break;
        case 'PUT':
            updateProperty($id);
            break;
        case 'DELETE':
            deleteOne($id);
            break;
        default:
            header('Allow: GET, POST, PUT, DELETE');
            sendJson(405, false, 'This method is not allowed.');
    }
} catch (Exception $error) {
    error_log('Properties API: ' . $error->getMessage());
    sendJson(500, false, 'Something went wrong. Please try again.');
}
