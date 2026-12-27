<?php
session_start();
include '../firebase/database/db_connect.php';

if (empty($_SESSION['uid'])) {
    header("Location: ../index.php");
    exit();
}

$current_area = trim($_GET['area'] ?? '');

// JSON stored OUTSIDE the web root (set same path as admin_purok.php uses)
$file_path = dirname(__DIR__, 3) . '/bilpims_data/deleted_poles.json';

function getDeletedPoles($file_path) {
    if (!file_exists($file_path)) return [];
    return json_decode(file_get_contents($file_path), true) ?? [];
}

function saveDeletedPoles($file_path, $poles) {
    $dir = dirname($file_path);
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    file_put_contents($file_path, json_encode(array_values($poles), JSON_PRETTY_PRINT));
}

$deleted_poles = getDeletedPoles($file_path);

// ── Restore pole ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_pole'])) {
    $index        = (int)($_POST['pole_index'] ?? -1);
    $pole_details = $deleted_poles[$index] ?? null;

    if (!$pole_details) {
        $_SESSION['error_message'] = "Invalid pole index.";
        header("Location: trashbin_poles.php?area=" . urlencode($current_area));
        exit();
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO lightposts (pole_number, sticker_number, wattage, kwh, location, person_in_charge, status, area) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssidssss",
            $pole_details['pole_number'], $pole_details['sticker_number'],
            $pole_details['wattage'],     $pole_details['kwh'],
            $pole_details['location'],    $pole_details['person_in_charge'],
            $pole_details['status'],      $pole_details['area']
        );
        if (!$stmt->execute()) throw new Exception("Error restoring pole: " . $stmt->error);
        $stmt->close();

        if (!empty($pole_details['contact_numbers'])) {
            $stmt = $conn->prepare("INSERT INTO lightpost_contact_numbers (pole_number, contact_number) VALUES (?, ?)");
            foreach ($pole_details['contact_numbers'] as $c) {
                $stmt->bind_param("ss", $pole_details['pole_number'], $c['contact_number']);
                if (!$stmt->execute()) throw new Exception("Error restoring contacts: " . $stmt->error);
            }
            $stmt->close();
        }

        if (!empty($pole_details['installation_dates'])) {
            $stmt = $conn->prepare("INSERT INTO lightpost_installation_dates (pole_number, date_installed) VALUES (?, ?)");
            foreach ($pole_details['installation_dates'] as $d) {
                $stmt->bind_param("ss", $pole_details['pole_number'], $d['date_installed']);
                if (!$stmt->execute()) throw new Exception("Error restoring dates: " . $stmt->error);
            }
            $stmt->close();
        }

        if (!empty($pole_details['repair_records'])) {
            $stmt = $conn->prepare("INSERT INTO repair_records (pole_number, date_of_repair, action_done) VALUES (?, ?, ?)");
            foreach ($pole_details['repair_records'] as $r) {
                $stmt->bind_param("sss", $pole_details['pole_number'], $r['date_of_repair'], $r['action_done']);
                if (!$stmt->execute()) throw new Exception("Error restoring repairs: " . $stmt->error);
            }
            $stmt->close();
        }

        unset($deleted_poles[$index]);
        saveDeletedPoles($file_path, $deleted_poles);
        $conn->commit();

        header("Location: ../admin/admin_purok.php?area=" . urlencode($pole_details['area']));
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        error_log('trashbin_poles restore error: ' . $e->getMessage());
        $_SESSION['error_message'] = "Error restoring pole. Please try again.";
        header("Location: trashbin_poles.php?area=" . urlencode($current_area));
        exit();
    }
}

// ── Permanent delete ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_permanently_pole'])) {
    $index = (int)($_POST['pole_index'] ?? -1);
    if (isset($deleted_poles[$index])) {
        unset($deleted_poles[$index]);
        saveDeletedPoles($file_path, $deleted_poles);
    }
    header("Location: trashbin_poles.php?area=" . urlencode($current_area));
    exit();
}

// Fallback area
if (empty($current_area)) {
    $stmt = $conn->prepare("SELECT DISTINCT area FROM lightposts LIMIT 1");
    $stmt->execute();
    $r = $stmt->get_result();
    if ($row = $r->fetch_assoc()) $current_area = $row['area'];
    $stmt->close();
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
    <title>Trash Bin – Poles</title>
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family: Arial, sans-serif; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; }
        .container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: var(--shadow-md); width: 90%; max-width: 700px; }
        h1 { font-size: 24px; margin-bottom: 20px; text-align: center; color: #333; }
        p  { text-align: center; color: #666; }
        ul { list-style: none; padding: 0; }
        li { display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid var(--color-border); gap: 10px; }
        li:last-child { border-bottom: none; }
        .pole-info { flex: 1; }
        .btn-group { display: flex; gap: 8px; flex-shrink: 0; }
        .restore-btn { background-color: #28a745; color: #fff; border: none; padding: 7px 12px; border-radius: 4px; cursor: pointer; transition: background-color var(--transition); }
        .restore-btn:hover { background-color: #218838; }
        .perm-del-btn { background-color: var(--color-danger); color: #fff; border: none; padding: 7px 12px; border-radius: 4px; cursor: pointer; transition: background-color var(--transition); }
        .perm-del-btn:hover { background-color: var(--color-danger-dark); }
        .back-link { display: block; margin-top: 20px; text-align: center; color: var(--color-accent-blue); text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .error-banner { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; }
    </style>
</head>
<body class="page-bg">
<div class="container">
    <h1>🗑️ Trash Bin – Poles</h1>
    <?php if ($error_message): ?>
        <div class="error-banner"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    <?php if (empty($deleted_poles)): ?>
        <p>No deleted poles.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($deleted_poles as $index => $pole_details): ?>
            <li>
                <div class="pole-info">
                    <strong><?php echo htmlspecialchars($pole_details['pole_number']); ?></strong>
                    <span style="color:#666;"> — <?php echo htmlspecialchars($pole_details['area'] ?? ''); ?></span>
                </div>
                <div class="btn-group">
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="pole_index" value="<?php echo $index; ?>">
                        <button type="submit" name="restore_pole" class="restore-btn">Restore</button>
                    </form>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Permanently delete this pole and all its data?');">
                        <input type="hidden" name="pole_index" value="<?php echo $index; ?>">
                        <button type="submit" name="delete_permanently_pole" class="perm-del-btn">Delete Permanently</button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a href="../admin/admin_purok.php?area=<?php echo urlencode($current_area); ?>" class="back-link">← Back to Light Posts</a>
</div>
</body>
</html>
