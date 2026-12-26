<?php
// The "still working" signal. app.js calls this while someone is typing or clicking,
// so a long form is not lost. Loading init.php already renews the time of the last activity.
require __DIR__ . '/../includes/init.php';

$isSignedIn = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']);
http_response_code($isSignedIn ? 204 : 403);
