<?php
// Main settings for the whole application.
// Database settings are in database.php.

// 'development' shows errors on screen. Change to 'production' to hide them.
define('APP_ENV', 'development');
define('APP_NAME', 'EstateFlow');

// Contact details shown in the homepage footer. Replace these with your own.
define('CONTACT_EMAIL', '[YOUR EMAIL]');
define('CONTACT_PHONE', '[YOUR PHONE]');

// Used for every date and time. Full list: https://www.php.net/timezones
date_default_timezone_set('Africa/Mogadishu');

// The project folder on disk, for example C:\xampp\htdocs\rental-management-system
define('BASE_PATH', dirname(__DIR__));

// The project address in the browser, for example /rental-management-system
// It is worked out automatically, so links keep working if the folder is renamed.
$documentRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$projectFolder = str_replace('\\', '/', BASE_PATH);
define('BASE_URL', rtrim(substr($projectFolder, strlen($documentRoot)), '/'));

error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'development' ? '1' : '0');
ini_set('log_errors', '1');

// Login rules
define('SESSION_MINUTES', 5);        // log out after this long without activity
define('REMEMBER_DAYS', 30);         // how long "Remember me" lasts
define('LOGIN_MAX_ATTEMPTS', 5);     // wrong passwords allowed...
define('LOGIN_LOCK_MINUTES', 15);    // ...within this many minutes
define('RESET_CODE_MINUTES', 30);    // how long a password reset code works
define('RESET_MAX_ATTEMPTS', 5);     // wrong codes allowed before it stops working
