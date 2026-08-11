<?php
/**
 * Database connection (mysqli).
 * Matches the XAMPP defaults: host=localhost, user=root, no password.
 * Edit these four constants only if your XAMPP MySQL is configured differently.
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bookbank_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error .
        '<br>Make sure XAMPP\'s Apache and MySQL are running, and that you ' .
        'have imported sql/schema.sql into a database named "bookbank_db".');
}

$conn->set_charset('utf8mb4');
