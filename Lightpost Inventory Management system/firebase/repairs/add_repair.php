<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

// Auth guard
if (empty($_SESSION['uid'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$pole_number = trim($_POST['pole_number']    ?? '');
$date        = trim($_POST['date_of_repair'] ?? '');
$action      = trim($_POST['action_done']    ?? '');
$status      = 'Pending';

if ($pole_number === '' || $date === '' || $action === '') {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit();
}

try {
    $stmt = $conn->prepare("INSERT INTO repair_records (pole_number, date_of_repair, action_done, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $pole_number, $date, $action, $status);
    $stmt->execute();
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log('add_repair.php DB error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred']);
}

$conn->close();
