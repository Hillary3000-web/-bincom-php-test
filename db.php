<?php
// Shared database connection. Every page includes this file.
// Change these four values when you upload to a host (e.g. InfinityFree).
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'bincomphptest';

// Make mysqli throw errors so we can catch them and show a friendly message.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Could not connect to the database. Check the settings in db.php.');
}

require_once __DIR__ . '/functions.php';
