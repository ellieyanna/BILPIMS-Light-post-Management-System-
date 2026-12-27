<?php
// MySQL connection shared by every page (XAMPP defaults).
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "bilpims";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log('db_connect.php: ' . $e->getMessage());
    http_response_code(500);
    die("Database connection failed. Make sure MySQL is running in the XAMPP Control Panel and the 'bilpims' database exists.");
}
