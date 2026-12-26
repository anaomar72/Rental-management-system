<?php
// Small functions used on many pages.

// Makes text safe to show in HTML. Use it for anything that came from a user.
function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Builds a link inside the project: url('login.php')
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// Builds a link to a CSS, JS or image file: asset('css/app.css')
// The number at the end makes the browser reload the file after it changes.
function asset(string $path): string
{
    $file = BASE_PATH . '/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : 0;

    return url('assets/' . $path) . '?v=' . $version;
}

// Turns "Helena" and "Marsh" into "HM" for the round avatar.
function initials(string $firstName, string $lastName): string
{
    return mb_strtoupper(mb_substr($firstName, 0, 1) . mb_substr($lastName, 0, 1));
}

// Sends the browser to another page of the project: redirect('login.php')
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// Reads one text field from a submitted form, without spaces at the ends.
function postText(string $name): string
{
    $value = $_POST[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

// "Good morning", "Good afternoon" or "Good evening"
function greeting(): string
{
    $hour = (int) date('G');

    return $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
}

// First lines of every file in the actions folder: only accept our own forms.
function requireForm(string $backTo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfIsValid()) {
        setFlash('error', 'That did not work. Please try again.');
        redirect($backTo);
    }
}

// Reads a whole number sent by a form or a link, or 0 if it is not one.
function toId(mixed $value): int
{
    return is_string($value) && ctype_digit($value) ? (int) $value : 0;
}

// 2027-02-01 becomes "1 Feb 2027"
function shortDate(string $date): string
{
    return date('j M Y', strtotime($date));
}

// 2027-02-01 becomes "1 February 2027", or "1 February" if it is this year.
function longDate(string $date): string
{
    $time = strtotime($date);

    return date(date('Y', $time) === date('Y') ? 'j F' : 'j F Y', $time);
}

// Adds whole months to a date. 31 January plus 1 month is 28 February, not 3 March.
function addMonths(string $date, int $months): string
{
    $firstOfMonth = new DateTime(substr($date, 0, 8) . '01');
    $firstOfMonth->modify("+$months months");
    $day = min((int) substr($date, 8, 2), (int) $firstOfMonth->format('t'));

    return $firstOfMonth->format('Y-m-') . sprintf('%02d', $day);
}
