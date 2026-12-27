<?php
session_start();
include '../firebase/database/db_connect.php';

if (empty($_SESSION['uid'])) {
    header("Location: ../index.php");
    exit();
}

function getDeletedAreas($conn) {
    $stmt = $conn->prepare("SELECT id, area FROM lightposts WHERE deleted_at IS NOT NULL ORDER BY area");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['area_id'] ?? 0);
    if ($id > 0) {
        if (isset($_POST['restore_area'])) {
            $stmt = $conn->prepare("UPDATE lightposts SET deleted_at = NULL WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        } elseif (isset($_POST['delete_permanently_area'])) {
            $stmt = $conn->prepare("DELETE FROM lightposts WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: trashbin_home.php");
    exit();
}

$deleted_areas = getDeletedAreas($conn);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trash Bin – Areas</title>
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family: Arial, sans-serif; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; }
        .container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: var(--shadow-md); width: 90%; max-width: 600px; }
        h1 { font-size: 24px; margin-bottom: 20px; text-align: center; color: #333; }
        p  { text-align: center; color: #666; }
        ul { list-style: none; padding: 0; }
        li { display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid var(--color-border); }
        li:last-child { border-bottom: none; }
        .btn-group { display: flex; gap: 10px; }
        .restore-btn { background-color: #28a745; color: #fff; border: none; padding: 8px 14px; border-radius: 4px; cursor: pointer; transition: background-color var(--transition); }
        .restore-btn:hover { background-color: #218838; }
        .perm-del-btn { background-color: var(--color-danger); color: #fff; border: none; padding: 8px 14px; border-radius: 4px; cursor: pointer; transition: background-color var(--transition); }
        .perm-del-btn:hover { background-color: var(--color-danger-dark); }
        .back-link { display: block; margin-top: 20px; text-align: center; color: var(--color-accent-blue); text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body class="page-bg">
<div class="container">
    <h1>🗑️ Trash Bin – Areas</h1>
    <?php if (empty($deleted_areas)): ?>
        <p>No deleted areas.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($deleted_areas as $area): ?>
            <li>
                <span><?php echo htmlspecialchars($area['area']); ?></span>
                <div class="btn-group">
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="area_id" value="<?php echo (int)$area['id']; ?>">
                        <button type="submit" name="restore_area" class="restore-btn">Restore</button>
                    </form>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Permanently delete this area?');">
                        <input type="hidden" name="area_id" value="<?php echo (int)$area['id']; ?>">
                        <button type="submit" name="delete_permanently_area" class="perm-del-btn">Delete Permanently</button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a href="../admin/admin_home.php" class="back-link">← Back to Areas</a>
</div>
</body>
</html>
