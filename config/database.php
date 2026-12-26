<?php
// Database settings. These are the normal XAMPP values: user "root", no password.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'rental_management');
define('DB_USER', 'root');
define('DB_PASS', '');

// Gives you the database connection. Use it on any page: db()->prepare('SELECT ...')
// It connects the first time it is called, then reuses the same connection.
function db(): PDO
{
    static $connection = null;

    if ($connection === null) {
        try {
            $connection = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    // Stop with an error if a query fails, instead of failing silently.
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    // Return rows as $row['title'].
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Use real prepared statements, which protect against SQL injection.
                    PDO::ATTR_EMULATE_PREPARES => false,
                    // Use the same time as PHP, and refuse invalid values instead of
                    // quietly changing them (XAMPP's MySQL is not strict by default).
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . date('P') . "', sql_mode = 'TRADITIONAL'",
                ]
            );
        } catch (PDOException $error) {
            // Details go to the error log. Visitors only see a simple message.
            error_log('Database connection failed: ' . $error->getMessage());
            http_response_code(500);
            exit('The database is not available. Please check that MySQL is running in XAMPP.');
        }
    }

    return $connection;
}
