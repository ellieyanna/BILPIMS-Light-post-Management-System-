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
$status = trim($_POST['status'] ?? '');

if ($id <= 0 || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'ID and status are required']);
    exit();
}

// Whitelist allowed statuses
$allowed_statuses = ['Completed', 'On going', 'Pending'];
if (!in_array($status, $allowed_statuses, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit();
}

$stmt = $conn->prepare("UPDATE repair_records SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    error_log('update_repair_status.php DB error: ' . $conn->error);
    echo json_encode(['success' => false, 'message' => 'A database error occurred']);
}

$stmt->close();
$conn->close();
