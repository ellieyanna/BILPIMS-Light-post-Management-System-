<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

// Auth guard — only logged-in users may delete records
if (empty($_SESSION['uid'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$id = (int) $_POST['id'];

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid record ID']);
    exit();
}

// Fetch the repair record before deleting
$stmt = $conn->prepare("SELECT * FROM repair_records WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$repair = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$repair) {
    echo json_encode(['success' => false, 'message' => 'Repair record not found']);
    exit();
}

// Store deleted record in a JSON file OUTSIDE the web root so it is not
// publicly accessible. Adjust this path to suit your server layout.
$file_path = dirname(__DIR__, 2) . '/bilpims_data/deleted_repairs.json';
$dir = dirname($file_path);
if (!is_dir($dir)) {
    mkdir($dir, 0750, true);
}

$deleted = file_exists($file_path)
    ? (json_decode(file_get_contents($file_path), true) ?? [])
    : [];

$deleted[] = $repair;
file_put_contents($file_path, json_encode($deleted, JSON_PRETTY_PRINT));

// Delete from database
$stmt = $conn->prepare("DELETE FROM repair_records WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['success' => true]);
} else {
    error_log('delete_repair.php: failed to delete id=' . $id);
    echo json_encode(['success' => false, 'message' => 'Failed to delete repair record']);
}

$stmt->close();
$conn->close();
