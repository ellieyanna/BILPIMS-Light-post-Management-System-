<?php
session_start();
include '../firebase/database/db_connect.php';

if (empty($_SESSION['uid'])) {
    header("Location: ../index.php");
    exit();
}

$area        = trim($_GET['area']        ?? '');
$pole_number = trim($_GET['pole_number'] ?? '');

// JSON stored OUTSIDE the web root (same path as delete_repair.php uses)
$file_path = dirname(__DIR__, 3) . '/bilpims_data/deleted_repairs.json';

function getDeletedRepairs($file_path) {
    if (!file_exists($file_path)) return [];
    return json_decode(file_get_contents($file_path), true) ?? [];
}

function saveDeletedRepairs($file_path, $repairs) {
    $dir = dirname($file_path);
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    file_put_contents($file_path, json_encode(array_values($repairs), JSON_PRETTY_PRINT));
}

$deleted_repairs = getDeletedRepairs($file_path);

// ── Restore repair ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_repair'])) {
    $index          = (int)($_POST['repair_index'] ?? -1);
    $repair_details = $deleted_repairs[$index] ?? null;

    if (!$repair_details) {
        header("Location: trashbin_repairs.php?area=" . urlencode($area) . "&pole_number=" . urlencode($pole_number));
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO repair_records (pole_number, date_of_repair, action_done, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss",
        $repair_details['pole_number'],
        $repair_details['date_of_repair'],
        $repair_details['action_done'],
        $repair_details['status']
    );

    if ($stmt->execute()) {
        unset($deleted_repairs[$index]);
        saveDeletedRepairs($file_path, $deleted_repairs);
        header("Location: ../admin/admin_lightpost_details.php?pole_number=" . urlencode($repair_details['pole_number']) . "&area=" . urlencode($area));
        exit();
    } else {
        error_log('trashbin_repairs restore error: ' . $stmt->error);
        $_SESSION['error_message'] = "Error restoring repair record.";
        header("Location: trashbin_repairs.php?area=" . urlencode($area) . "&pole_number=" . urlencode($pole_number));
        exit();
    }
    $stmt->close();
}

// ── Permanent delete ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_permanently_repair'])) {
    $index = (int)($_POST['repair_index'] ?? -1);
    if (isset($deleted_repairs[$index])) {
        unset($deleted_repairs[$index]);
        saveDeletedRepairs($file_path, $deleted_repairs);
    }
    header("Location: trashbin_repairs.php?area=" . urlencode($area) . "&pole_number=" . urlencode($pole_number));
    exit();
}

$conn->close();

$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trash Bin – Repairs</title>
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family: Arial, sans-serif; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; }
        .container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: var(--shadow-md); width: 90%; max-width: 750px; }
        h1 { font-size: 24px; margin-bottom: 20px; text-align: center; color: #333; }
        p  { text-align: center; color: #666; }
        ul { list-style: none; padding: 0; }
        li { display: flex; justify-content: space-between; align-items: flex-start; padding: 12px 10px; border-bottom: 1px solid var(--color-border); gap: 10px; }
        li:last-child { border-bottom: none; }
        .repair-info { flex: 1; font-size: 14px; line-height: 1.6; }
        .repair-info strong { display: block; }
        .btn-group { display: flex; gap: 8px; flex-shrink: 0; }
        .restore-btn { background-color: #28a745; color: #fff; border: none; padding: 7px 12px; border-radius: 4px; cursor: pointer; transition: background-color var(--transition); }
        .restore-btn:hover { background-color: #218838; }
        .perm-del-btn { background-color: var(--color-danger); color: #fff; border: none; padding: 7px 12px; border-radius: 4px; cursor: pointer; transition: background-color var(--transition); }
        .perm-del-btn:hover { background-color: var(--color-danger-dark); }
        .back-link { display: block; margin-top: 20px; text-align: center; color: var(--color-accent-blue); text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .error-banner { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; }
        .status-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 12px; font-weight: bold;
            background: #e0e0e0; color: #333; }
        .status-badge.completed { background: #90EE90; }
        .status-badge.ongoing   { background: #FFA500; color: #fff; }
        .status-badge.pending   { background: #FF6347; color: #fff; }
    </style>
</head>
<body class="page-bg">
<div class="container">
    <h1>🗑️ Trash Bin – Repairs</h1>
    <?php if ($error_message): ?>
        <div class="error-banner"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    <?php if (empty($deleted_repairs)): ?>
        <p>No deleted repair records.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($deleted_repairs as $index => $repair_details):
                $statusClass = match(strtolower($repair_details['status'] ?? '')) {
                    'completed' => 'completed',
                    'on going'  => 'ongoing',
                    'pending'   => 'pending',
                    default     => ''
                };
            ?>
            <li>
                <div class="repair-info">
                    <strong>Pole <?php echo htmlspecialchars($repair_details['pole_number']); ?></strong>
                    <?php echo htmlspecialchars($repair_details['date_of_repair']); ?> —
                    <?php echo htmlspecialchars($repair_details['action_done']); ?>
                    <span class="status-badge <?php echo $statusClass; ?>">
                        <?php echo htmlspecialchars($repair_details['status'] ?? 'N/A'); ?>
                    </span>
                </div>
                <div class="btn-group">
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="repair_index" value="<?php echo $index; ?>">
                        <button type="submit" name="restore_repair" class="restore-btn">Restore</button>
                    </form>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Permanently delete this repair record?');">
                        <input type="hidden" name="repair_index" value="<?php echo $index; ?>">
                        <button type="submit" name="delete_permanently_repair" class="perm-del-btn">Delete Permanently</button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a href="../admin/admin_lightpost_details.php?area=<?php echo urlencode($area); ?>&pole_number=<?php echo urlencode($pole_number); ?>"
       class="back-link">← Back to Lightpost</a>
</div>
</body>
</html>
