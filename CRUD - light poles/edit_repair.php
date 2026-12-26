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

$id     = (int) ($_POST['id']     ?? 0);
$date   = trim($_POST['date']   ?? '');
$action = trim($_POST['action'] ?? '');
$status = trim($_POST['status'] ?? '');

if ($id <= 0 || empty($date) || empty($action) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit();
}

// Validate status value
$allowed_statuses = ['Completed', 'On going', 'Pending'];
if (!in_array($status, $allowed_statuses, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit();
}

$stmt = $conn->prepare("UPDATE repair_records SET date_of_repair = ?, action_done = ?, status = ? WHERE id = ?");
$stmt->bind_param("sssi", $date, $action, $status, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    error_log('edit_repair.php DB error: ' . $conn->error);
    echo json_encode(['success' => false, 'message' => 'A database error occurred']);
}

$stmt->close();
$conn->close();
