<?php

declare(strict_types=1);

/* ------------------------------------------------------------------
 |  MySQL connection  --  EDIT THESE 5 VALUES ONLY
 | ------------------------------------------------------------------ */
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');            // change to 3307 if you moved MySQL port
define('DB_NAME', 'career_placement');
define('DB_USER', 'root');
define('DB_PASS', '');                // XAMPP default password is empty

try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $ex) {
    http_response_code(500);
    echo '<div style="font-family:Segoe UI,Arial;padding:40px;max-width:760px;margin:auto">'
        . '<h2 style="color:#dc3545">Database Connection Failed</h2>'
        . '<p><b>Reason:</b> ' . htmlspecialchars($ex->getMessage()) . '</p>'
        . '<ol><li>Open XAMPP Control Panel and start <b>Apache</b> + <b>MySQL</b>.</li>'
        . '<li>Open <a href="http://localhost/phpmyadmin">phpMyAdmin</a> and confirm the database '
        . '<b>career_placement</b> exists.</li>'
        . '<li>Check host / port / username / password inside '
        . '<code>includes/db.php</code>.</li></ol></div>';
    exit;
}
