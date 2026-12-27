<?php
session_start();
include '../database/db_connect.php';

if (empty($_SESSION['uid'])) {
    header("Location: ../index.php");
    exit();
}

// Remove debug output in production
error_reporting(0);
ini_set('display_errors', 0);

$area           = trim($_GET['area'] ?? '');
$isNewLightpost = isset($_GET['new']) && $_GET['new'] === '1';

if ($isNewLightpost) {
    $row = [
        'pole_number'      => '',
        'sticker_number'   => '',
        'wattage'          => '',
        'kwh'              => '',
        'location'         => '',
        'person_in_charge' => '',
        'status'           => 'Set Status'
    ];
    $pole_number        = '';
    $installation_dates = [];
    $contact_numbers    = [];
} else {
    $pole_number = trim($_GET['pole_number'] ?? $_POST['pole_number'] ?? '');

    if (empty($pole_number)) {
        $stmt = $conn->prepare("SELECT pole_number FROM lightposts WHERE area = ? AND deleted_at IS NULL ORDER BY pole_number LIMIT 1");
        $stmt->bind_param("s", $area);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $pole_number = $result->fetch_assoc()['pole_number'];
        } else {
            echo "No lightposts found.";
            exit();
        }
        $stmt->close();
    }

    // Fetch lightpost row — filter by area too for safety
    $stmt = $conn->prepare("SELECT * FROM lightposts WHERE pole_number = ? AND area = ?");
    $stmt->bind_param("ss", $pole_number, $area);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!($row = $result->fetch_assoc())) {
        echo "Lightpost not found: " . htmlspecialchars($pole_number);
        exit();
    }
    $stmt->close();

    $stmt = $conn->prepare("SELECT date_installed FROM lightpost_installation_dates WHERE pole_number = ? ORDER BY date_installed");
    $stmt->bind_param("s", $pole_number);
    $stmt->execute();
    $installation_dates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $conn->prepare("SELECT contact_number FROM lightpost_contact_numbers WHERE pole_number = ?");
    $stmt->bind_param("s", $pole_number);
    $stmt->execute();
    $contact_numbers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM repair_records WHERE pole_number = ? ORDER BY date_of_repair DESC");
    $stmt->bind_param("s", $pole_number);
    $stmt->execute();
    $result_repair = $stmt->get_result();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pole_number      = trim($_POST['pole_number']      ?? '');
    $sticker_number   = trim($_POST['sticker_number']   ?? '');
    $wattage          = (float)($_POST['wattage']        ?? 0);
    $kwh              = (float)($_POST['kwh']            ?? 0);
    $location         = trim($_POST['location']         ?? '');
    $person_in_charge = trim($_POST['person_in_charge'] ?? '');
    $status           = trim($_POST['status']           ?? 'Set Status');
    $date_installed   = $_POST['date_installed']        ?? [];
    $contact_number   = $_POST['contact_number']        ?? [];

    // Whitelist status
    $allowed = ['Active', 'Inactive', 'Set Status'];
    if (!in_array($status, $allowed, true)) $status = 'Set Status';

    if ($isNewLightpost) {
        $stmt = $conn->prepare("INSERT INTO lightposts (pole_number, sticker_number, wattage, kwh, location, person_in_charge, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssidsss", $pole_number, $sticker_number, $wattage, $kwh, $location, $person_in_charge, $status);
    } else {
        $stmt = $conn->prepare("UPDATE lightposts SET sticker_number=?, wattage=?, kwh=?, location=?, person_in_charge=?, status=? WHERE pole_number=? AND area=?");
        $stmt->bind_param("sidssss" . "s", $sticker_number, $wattage, $kwh, $location, $person_in_charge, $status, $pole_number, $area);
    }

    if ($stmt->execute()) {
        $stmt->close();

        // Dates
        $d = $conn->prepare("DELETE FROM lightpost_installation_dates WHERE pole_number = ?");
        $d->bind_param("s", $pole_number); $d->execute(); $d->close();
        $ins = $conn->prepare("INSERT INTO lightpost_installation_dates (pole_number, date_installed) VALUES (?, ?)");
        foreach ($date_installed as $date) {
            if (!empty($date)) { $ins->bind_param("ss", $pole_number, $date); $ins->execute(); }
        }
        $ins->close();

        // Contacts
        $d = $conn->prepare("DELETE FROM lightpost_contact_numbers WHERE pole_number = ?");
        $d->bind_param("s", $pole_number); $d->execute(); $d->close();
        $ins = $conn->prepare("INSERT INTO lightpost_contact_numbers (pole_number, contact_number) VALUES (?, ?)");
        foreach ($contact_number as $contact) {
            if (!empty($contact)) { $ins->bind_param("ss", $pole_number, $contact); $ins->execute(); }
        }
        $ins->close();

        $_SESSION['update_message'] = $isNewLightpost ? "New lightpost added successfully." : "Details updated successfully.";
        header("Location: committee_lightpost_details.php?pole_number=" . urlencode($pole_number) . "&area=" . urlencode($area));
        exit();
    } else {
        error_log('committee_lightpost_details.php DB error: ' . $conn->error);
        $updateMessage = "Error " . ($isNewLightpost ? "adding" : "updating") . " lightpost. Please try again.";
    }
}

$conn->close();
$updateMessage = $_SESSION['update_message'] ?? '';
unset($_SESSION['update_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isNewLightpost ? "New Lightpost" : "Lightpost " . htmlspecialchars($pole_number); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family: Arial, sans-serif; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px; background: #fff;
            padding: 10px 20px; border-radius: 8px; box-shadow: var(--shadow-sm);
        }
        .page-header-actions { display: flex; align-items: center; gap: 12px; }
        .back-btn { width: 40px; height: 40px; background: none; border: none; cursor: pointer; padding: 0; }
        .back-btn img { width: 40px; height: 40px; }

        .details-container, .repairs-container {
            background-color: #e8f5e9; padding: 30px;
            border-radius: 8px; box-shadow: var(--shadow-sm); margin-bottom: 20px;
        }
        .section-title { font-size: 24px; color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; margin-bottom: 20px; }
        .details-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        .form-group input, .form-group select {
            width: 100%; padding: 8px; border: 1px solid var(--color-border);
            border-radius: 4px; font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4CAF50; box-shadow: 0 0 0 2px rgba(76,175,80,0.2); }
        .error-message { color: #F44336; font-size: 12px; margin-top: 5px; }
        .error { border-color: #F44336 !important; }
        .save-btn {
            padding: 10px 15px; border: none; border-radius: 5px;
            background-color: #4CAF50; color: #fff; cursor: pointer;
            font-size: 16px; transition: background-color var(--transition);
        }
        .save-btn:hover { background-color: #45a049; }

        .status-indicator {
            display: inline-block; padding: 5px 10px; border-radius: 20px;
            font-weight: bold; cursor: pointer; margin-left: auto; white-space: nowrap;
        }
        .status-active   { background-color: #4CAF50; color: #fff; }
        .status-inactive { background-color: #F44336; color: #fff; }
        .status-set      { background-color: var(--color-accent-yellow); color: #000; }
        .details-header  { display: flex; align-items: center; margin-bottom: 20px; }

        table { width: 100%; border-collapse: collapse; margin-top: 20px; background-color: #FFFFE0; }
        table, th, td { border: 1px solid var(--color-primary); }
        th, td { padding: 12px; text-align: left; }
        th { background-color: var(--color-accent-yellow); font-weight: bold; }
        .icon-button { background: none; border: none; cursor: pointer; padding: 5px; }
        .icon-button img { width: 30px; height: 30px; }
        .action-icons { display: flex; justify-content: flex-end; gap: 10px; }
        .action-icons img { width: 20px; height: 20px; }

        .status-select option[value="Completed"] { background-color: #90EE90; }
        .status-select option[value="On going"]  { background-color: #FFA500; }
        .status-select option[value="Pending"]   { background-color: #FF6347; }

        .search-and-print {
            display: flex; justify-content: space-between; align-items: center; margin: 30px 0 10px;
        }
        .search-bar, .print-options { display: flex; gap: 10px; align-items: center; }
        .search-and-print input[type="date"], .search-and-print select, .search-and-print button { padding: 5px; }
        .search-and-print button {
            padding: 5px 10px; background-color: #4CAF50; color: #fff;
            border: none; cursor: pointer; transition: background-color 0.3s;
        }
        .search-and-print button:hover { background-color: #45a049; }

        .update-toast, .repair-toast {
            display: none; position: fixed; top: 20px; right: 20px;
            padding: 10px; border-radius: 5px; z-index: var(--z-modal);
            opacity: 0; transition: opacity 0.3s ease-in-out;
        }
        .update-toast.show, .repair-toast.show { opacity: 1; }

        /* Committee: no delete-account button in same colour as admin */
        .delete-account-btn  { background-color: var(--color-danger) !important; }
        .delete-account-btn:hover { background-color: var(--color-danger-dark) !important; }
        .view-committee-btn  { background-color: var(--color-accent-blue) !important; }
        .view-committee-btn:hover { background-color: #007B9A !important; }
    </style>
</head>
<body class="page-bg">

<div id="update-toast" class="update-toast"></div>
<div id="repair-toast"  class="repair-toast"></div>

<div class="container">
    <div class="page-header">
        <button class="back-btn" onclick="goBack()">
            <img src="../assets/images/back_icon.png" alt="Back">
        </button>
        <h1><?php echo $isNewLightpost ? "New Lightpost" : htmlspecialchars($pole_number); ?></h1>
        <div class="page-header-actions">
            <div class="profile-button" onclick="toggleProfileModal()">
                <img id="profilePhoto" src="../assets/images/default_profile.png" alt="Profile">
            </div>
        </div>
    </div>

    <!-- Profile modal (committee — no name edit, no email change) -->
    <div id="profileModal" class="profile-modal">
        <div class="profile-header">
            <div class="profile-photo-container">
                <img id="profilePhotoLarge" src="../assets/images/default_profile.png" alt="Profile Photo" class="profile-photo">
                <button class="change-photo-btn" onclick="document.getElementById('photoInput').click()">+</button>
            </div>
            <div class="profile-name">
                <h2 id="fullNameDisplay"></h2>
                <p id="emailDisplay"></p>
                <p id="roleDisplay"></p>
            </div>
        </div>
        <button class="close-btn" onclick="closeProfileModal()">&times;</button>
        <div class="profile-body">
            <input type="file" id="photoInput" accept="image/*" onchange="handlePhotoUpload(event)" style="display:none;">
            <button onclick="showChangePasswordForm()">Change Password</button>
            <form id="changePasswordForm" class="change-password-form">
                <div class="password-input-wrapper">
                    <input type="password" id="currentPassword" placeholder="Current Password">
                    <div class="show-password-container" onclick="togglePassword('currentPassword')">
                        <img src="../assets/images/closed-eye-icon.png" alt="Show Password">
                    </div>
                </div>
                <div class="password-input-wrapper">
                    <input type="password" id="newPassword" placeholder="New Password">
                    <div class="show-password-container" onclick="togglePassword('newPassword')">
                        <img src="../assets/images/closed-eye-icon.png" alt="Show Password">
                    </div>
                </div>
                <div class="password-input-wrapper">
                    <input type="password" id="confirmPassword" placeholder="Confirm New Password">
                    <div class="show-password-container" onclick="togglePassword('confirmPassword')">
                        <img src="../assets/images/closed-eye-icon.png" alt="Show Password">
                    </div>
                </div>
                <div class="form-buttons">
                    <button type="button" onclick="hideChangePasswordForm()" class="back-button">Back</button>
                    <button type="submit" class="update-button">Change Password</button>
                </div>
            </form>
            <button onclick="showDeleteAccountConfirmation()" class="delete-account-btn">Delete Account</button>
            <div class="button-group">
                <button onclick="logout()" class="logout-btn">Logout</button>
                <button onclick="showViewCommitteeModal()" class="view-committee-btn">View Committee</button>
            </div>
        </div>
    </div>

    <!-- View Committee modal -->
    <div id="viewCommitteeModal" class="modal">
        <div class="modal-content" style="position:absolute;overflow-y:auto;top:20%;left:50%;transform:translate(-50%,-50%);width:90%;height:80%;max-width:1000px;background-color:var(--color-modal-bg);">
            <button class="modal-close-x" onclick="closeViewCommitteeModal()">&times;</button>
            <h2>Committee Members</h2>
            <div id="userList"></div>
        </div>
    </div>

    <!-- Generic confirm modal -->
    <div id="customModal" class="modal">
        <div class="modal-content">
            <p id="modalText"></p>
            <input type="text" id="modalInput" style="display:none;">
            <button id="modalConfirm">OK</button>
            <button id="modalCancel">Cancel</button>
        </div>
    </div>

    <!-- Message overlay -->
    <div id="messageOverlay" class="message-overlay">
        <div class="message-box"><p id="messageText"></p></div>
    </div>

    <!-- Lightpost details form -->
    <div class="details-container">
        <h2 class="section-title">Details</h2>
        <div class="details-header">
            <div id="status-toggle"
                 class="status-indicator <?php
                    if ($isNewLightpost) echo 'status-set';
                    elseif (($row['status'] ?? '') === 'Active') echo 'status-active';
                    else echo 'status-inactive';
                 ?>"
                 onclick="toggleStatus()">
                <?php echo $isNewLightpost ? 'Set Status' : htmlspecialchars($row['status'] ?? 'Set Status'); ?>
            </div>
        </div>
        <form id="update-lightpost-form" method="POST" action="">
            <input type="hidden" id="status-input" name="status"
                   value="<?php echo $isNewLightpost ? 'Set Status' : htmlspecialchars($row['status'] ?? 'Set Status'); ?>">
            <div class="details-grid">
                <div class="form-group">
                    <label>Pole Number</label>
                    <input type="text" id="pole_number" name="pole_number"
                           value="<?php echo htmlspecialchars($row['pole_number'] ?? ''); ?>"
                           <?php echo $isNewLightpost ? '' : 'readonly'; ?>>
                </div>
                <div class="form-group">
                    <label>Person in Charge</label>
                    <input type="text" name="person_in_charge"
                           value="<?php echo htmlspecialchars($row['person_in_charge'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Sticker Number</label>
                    <input type="text" name="sticker_number"
                           value="<?php echo htmlspecialchars($row['sticker_number'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Contact Number(s)</label>
                    <div id="contact_number_container">
                        <?php
                        $contacts = !empty($contact_numbers) ? $contact_numbers : [['contact_number' => '']];
                        foreach ($contacts as $c): ?>
                        <div class="input-group">
                            <input type="text" name="contact_number[]"
                                   value="<?php echo htmlspecialchars($c['contact_number']); ?>"
                                   pattern="[0-9]{4}-[0-9]{3}-[0-9]{4}" placeholder="0000-000-0000">
                            <button type="button" class="delete-btn" onclick="deleteInput(this)">
                                <img src="../assets/images/delete_icon.png" alt="Delete">
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" onclick="addContactInput()">Add Another Contact</button>
                </div>
                <div class="form-group">
                    <label>Date(s) Installed</label>
                    <div id="date_installed_container">
                        <?php
                        $dates = !empty($installation_dates) ? $installation_dates : [['date_installed' => '']];
                        foreach ($dates as $d): ?>
                        <div class="input-group">
                            <input type="date" name="date_installed[]"
                                   value="<?php echo htmlspecialchars($d['date_installed']); ?>">
                            <button type="button" class="delete-btn" onclick="deleteInput(this)">
                                <img src="../assets/images/delete_icon.png" alt="Delete">
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" onclick="addDateInput()">Add Another Date</button>
                </div>
                <div class="form-group">
                    <label>Wattage</label>
                    <input type="number" name="wattage" value="<?php echo htmlspecialchars($row['wattage'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($row['location'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>KWH@14BH</label>
                    <input type="number" step="0.01" name="kwh" value="<?php echo htmlspecialchars($row['kwh'] ?? ''); ?>">
                </div>
            </div>
            <button type="submit" class="save-btn">
                <?php echo $isNewLightpost ? 'Add Lightpost' : 'Update Lightpost Details'; ?>
            </button>
        </form>
    </div>

    <!-- Repair records -->
    <?php if (!$isNewLightpost): ?>
    <div class="repairs-container">
        <h2 class="section-title">Records</h2>
        <form id="add-repair-form">
            <input type="hidden" name="pole_number" value="<?php echo htmlspecialchars($pole_number); ?>">
            <div class="form-group">
                <label>Date</label>
                <input type="date" id="date_of_repair_new" name="date_of_repair" required>
                <div class="error-message" id="date-error"></div>
            </div>
            <div class="form-group">
                <label>Action Done</label>
                <input type="text" id="action_done_new" name="action_done" required>
                <div class="error-message" id="action-error"></div>
            </div>
            <button type="button" class="save-btn" onclick="addRepair()">Add Record</button>
        </form>

        <div class="search-and-print no-print">
            <div class="search-bar">
                <input type="date" id="startDate">
                <input type="date" id="endDate">
                <select id="statusFilter">
                    <option value="">All Statuses</option>
                    <option value="Completed">Completed</option>
                    <option value="Pending">Pending</option>
                    <option value="On going">On going</option>
                </select>
                <button onclick="searchRepairs()">Search</button>
            </div>
            <div class="print-options">
                <select id="printSelector">
                    <option value="all">All Content</option>
                    <option value="details">Lightpost Details</option>
                    <option value="allRepairs">All Repairs</option>
                    <option value="filteredRepairs">Filtered Repairs</option>
                    <option value="detailsAndFiltered">Details and Filtered Repairs</option>
                </select>
                <button onclick="printSelected()">Print</button>
            </div>
        </div>

        <table>
            <thead>
                <tr><th>Date</th><th>Action Done</th><th>Status</th><th></th></tr>
            </thead>
            <tbody id="repair-records">
            <?php while ($repair = $result_repair->fetch_assoc()):
                $statusColor = match($repair['status']) {
                    'Completed' => '#90EE90',
                    'On going'  => '#FFA500',
                    'Pending'   => '#FF6347',
                    default     => ''
                };
            ?>
                <tr data-id="<?php echo (int)$repair['id']; ?>">
                    <td class="repair-date"
                        data-original-date="<?php echo htmlspecialchars($repair['date_of_repair']); ?>">
                        <?php echo htmlspecialchars($repair['date_of_repair']); ?>
                    </td>
                    <td class="repair-action"
                        data-original-action="<?php echo htmlspecialchars($repair['action_done']); ?>">
                        <?php echo htmlspecialchars($repair['action_done']); ?>
                    </td>
                    <td class="repair-status">
                        <select class="status-select"
                                onchange="updateStatus(<?php echo (int)$repair['id']; ?>, this.value)"
                                style="background-color:<?php echo $statusColor; ?>;">
                            <option value="Completed" <?php echo $repair['status']==='Completed'?'selected':''; ?>>Completed</option>
                            <option value="On going"  <?php echo $repair['status']==='On going' ?'selected':''; ?>>On going</option>
                            <option value="Pending"   <?php echo $repair['status']==='Pending'  ?'selected':''; ?>>Pending</option>
                        </select>
                    </td>
                    <td>
                        <div class="action-icons">
                            <button class="icon-button" onclick="editRepair(<?php echo (int)$repair['id']; ?>)">
                                <img src="../assets/images/edit_icon.png" alt="Edit">
                            </button>
                            <button class="icon-button" onclick="deleteRepair(<?php echo (int)$repair['id']; ?>)">
                                <img src="../assets/images/delete_icon.png" alt="Delete">
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Firebase module -->
<script type="module">
    import { auth, db, storage } from '../firebase/firebase-config.js';
    import {
        signOut, reauthenticateWithCredential, EmailAuthProvider, updatePassword, deleteUser
    } from '../firebase/firebase-auth.js';
    import { ref as dbRef, get, update, remove } from '../firebase/firebase-database.js';
    import { ref as storageRef, uploadBytesResumable, getDownloadURL } from '../firebase/firebase-storage.js';

    // ── Auth guard ────────────────────────────────────────────────────────────
    auth.onAuthStateChanged(async (user) => {
        if (!user) { window.location.href = '../index.php'; return; }
        fetchUserProfile();
    });

    // ── Profile ───────────────────────────────────────────────────────────────
    window.toggleProfileModal = () => {
        const m = document.getElementById('profileModal');
        m.style.display = m.style.display === 'block' ? 'none' : 'block';
        if (m.style.display === 'block') fetchUserProfile();
    };
    window.closeProfileModal = () => { document.getElementById('profileModal').style.display = 'none'; };

    async function fetchUserProfile() {
        const user = auth.currentUser;
        if (!user) return;
        const snap = await get(dbRef(db, 'users/' + user.uid));
        const data = snap.val();
        if (data) {
            document.getElementById('fullNameDisplay').textContent = `${data.firstName||''} ${data.lastName||''}`.trim();
            document.getElementById('emailDisplay').textContent    = user.email || '';
            document.getElementById('roleDisplay').textContent     = data.role  || '';
            if (data.photoURL) {
                document.getElementById('profilePhoto').src      = data.photoURL;
                document.getElementById('profilePhotoLarge').src = data.photoURL;
            }
        }
    }

    window.showChangePasswordForm = () => { document.getElementById('changePasswordForm').style.display = 'block'; };
    window.hideChangePasswordForm = () => { document.getElementById('changePasswordForm').style.display = 'none'; };

    document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const user    = auth.currentUser;
        const cur     = document.getElementById('currentPassword').value;
        const newPw   = document.getElementById('newPassword').value;
        const confirm = document.getElementById('confirmPassword').value;
        const regex   = /^(?=.*[a-zA-Z])(?=.*[\d_\-+@$!%*?&#])[A-Za-z\d_\-+@$!%*?&#]{8,}$/;
        if (newPw !== confirm)  { showMessage('Passwords do not match.'); return; }
        if (!regex.test(newPw)) { showMessage('Password must be 8+ chars with letters and digits or special chars.'); return; }
        try {
            await reauthenticateWithCredential(user, EmailAuthProvider.credential(user.email, cur));
            await updatePassword(user, newPw);
            showMessage('Password changed successfully.'); hideChangePasswordForm();
        } catch (err) {
            if (err.code === 'auth/wrong-password' || err.code === 'auth/invalid-credential') showMessage('Current password is incorrect.');
            else showMessage('Error: ' + err.message);
        }
    });

    window.showDeleteAccountConfirmation = () => {
        showCustomModal('Delete your account? This cannot be undone.', async () => {
            try {
                const user = auth.currentUser;
                await remove(dbRef(db, 'users/' + user.uid));
                await deleteUser(user);
                window.location.href = '../index.php';
            } catch (err) { showMessage('Error: ' + err.message); }
        });
    };

    window.handlePhotoUpload = (event) => {
        const file = event.target.files[0];
        const user = auth.currentUser;
        if (!file || !user) return;
        const task = uploadBytesResumable(storageRef(storage, 'profile_photos/' + user.uid + '/profile.jpg'), file);
        task.on('state_changed', null,
            (err) => showMessage('Upload error: ' + err.message),
            async () => {
                const url = await getDownloadURL(task.snapshot.ref);
                document.getElementById('profilePhoto').src = url;
                document.getElementById('profilePhotoLarge').src = url;
                await update(dbRef(db, 'users/' + user.uid), { photoURL: url });
                showMessage('Photo updated!');
            }
        );
    };

    window.logout = async () => {
        try { await signOut(auth); window.location.href = '../index.php'; }
        catch (err) { showMessage('Error: ' + err.message); }
    };

    // ── View Committee (read-only) ─────────────────────────────────────────────
    window.showViewCommitteeModal  = () => { document.getElementById('viewCommitteeModal').style.display = 'block'; loadCommittee(); };
    window.closeViewCommitteeModal = () => { document.getElementById('viewCommitteeModal').style.display = 'none'; };

    async function loadCommittee() {
        const ul = document.getElementById('userList');
        ul.innerHTML = 'Loading...';
        const snap  = await get(dbRef(db, 'users'));
        const users = snap.val();
        if (!users) { ul.innerHTML = 'No members found.'; return; }
        let html = '<table><tr><th>Photo</th><th>Name</th><th>Email</th><th>Role</th><th>Contact</th></tr>';
        Object.values(users)
            .filter(u => u.emailVerified === 'verified' || u.role === 'admin')
            .sort((a,b) => {
                if (a.role==='admin' && b.role!=='admin') return -1;
                if (a.role!=='admin' && b.role==='admin') return  1;
                return `${a.firstName} ${a.lastName}`.localeCompare(`${b.firstName} ${b.lastName}`);
            })
            .forEach(u => {
                const isAdmin = u.role === 'admin';
                html += `<tr style="${isAdmin ? 'background:pink;' : 'background:lightblue;'}">
                    <td><img src="${u.photoURL||'../assets/images/default_profile.png'}" class="user-photo" alt=""></td>
                    <td>${esc(u.firstName)} ${esc(u.lastName)}</td>
                    <td>${esc(u.email)}</td><td>${esc(u.role)}</td>
                    <td>${esc(u.contactNumber||'N/A')}</td>
                </tr>`;
            });
        ul.innerHTML = html + '</table>';
    }

    function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    window.togglePassword = (id) => {
        const input = document.getElementById(id);
        const icon  = input.nextElementSibling.querySelector('img');
        const show  = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.src   = show ? '../assets/images/open-eye-icon.png' : '../assets/images/closed-eye-icon.png';
    };

    // ── Custom confirm modal ──────────────────────────────────────────────────
    let _cb = null;
    window.showCustomModal = (text, cb) => {
        document.getElementById('modalText').textContent = text;
        document.getElementById('customModal').style.display = 'block';
        _cb = cb;
    };
    document.getElementById('modalConfirm').addEventListener('click', () => {
        document.getElementById('customModal').style.display = 'none';
        if (_cb) _cb(); _cb = null;
    });
    document.getElementById('modalCancel').addEventListener('click', () => {
        document.getElementById('customModal').style.display = 'none'; _cb = null;
    });

    // ── Messages ──────────────────────────────────────────────────────────────
    window.showMessage = (msg) => {
        document.getElementById('messageText').textContent = msg;
        const el = document.getElementById('messageOverlay');
        el.style.display = 'block';
        setTimeout(() => { el.style.display = 'none'; }, 2000);
    };
</script>

<!-- Page-specific JS (repair CRUD, status toggle, print) — no Firebase needed -->
<script>
    const isNewLightpost = <?php echo $isNewLightpost ? 'true' : 'false'; ?>;

    // ── Status toggle ─────────────────────────────────────────────────────────
    function toggleStatus() {
        const toggle = document.getElementById('status-toggle');
        const input  = document.getElementById('status-input');
        const makeActive = toggle.classList.contains('status-set') || toggle.classList.contains('status-inactive');
        toggle.className   = 'status-indicator ' + (makeActive ? 'status-active' : 'status-inactive');
        toggle.textContent = makeActive ? 'Active' : 'Inactive';
        input.value        = makeActive ? 'Active' : 'Inactive';
        if (!isNewLightpost) document.getElementById('update-lightpost-form').submit();
    }

    // ── Dynamic inputs ────────────────────────────────────────────────────────
    function createInputRow(type, name, pattern, placeholder) {
        const group = document.createElement('div');
        group.className = 'input-group';
        const input = Object.assign(document.createElement('input'), { type, name, pattern, placeholder });
        const btn   = document.createElement('button');
        btn.type = 'button'; btn.className = 'delete-btn';
        btn.onclick = () => group.remove();
        const icon = Object.assign(document.createElement('img'), { src: '../assets/images/delete_icon.png', alt: 'Delete' });
        btn.appendChild(icon); group.appendChild(input); group.appendChild(btn);
        return group;
    }
    function addDateInput()    { document.getElementById('date_installed_container').appendChild(createInputRow('date','date_installed[]','','')); }
    function addContactInput() { document.getElementById('contact_number_container').appendChild(createInputRow('text','contact_number[]','[0-9]{4}-[0-9]{3}-[0-9]{4}','0000-000-0000')); }
    function deleteInput(btn)  { btn.parentElement.remove(); }

    // ── Repair CRUD — all fetch to ../CRUD - light poles/ ────────────────────
    function addRepair() {
        const dateInput   = document.getElementById('date_of_repair_new');
        const actionInput = document.getElementById('action_done_new');
        let err = false;
        dateInput.classList.remove('error'); actionInput.classList.remove('error');
        document.getElementById('date-error').textContent = '';
        document.getElementById('action-error').textContent = '';
        if (!dateInput.value)   { dateInput.classList.add('error');   document.getElementById('date-error').textContent   = 'Please enter a date.';   err = true; }
        if (!actionInput.value) { actionInput.classList.add('error'); document.getElementById('action-error').textContent = 'Please enter an action.'; err = true; }
        if (err) return;
        fetch('../CRUD - light poles/add_repair.php', {
            method: 'POST', body: new FormData(document.getElementById('add-repair-form'))
        })
        .then(r => r.json())
        .then(d => { if (d.success) { showRepairToast('Record added.'); location.reload(); } else showRepairToast('Error: ' + d.message, true); })
        .catch(() => showRepairToast('An error occurred.', true));
    }

    function editRepair(id) {
        const row        = document.querySelector(`tr[data-id="${id}"]`);
        const dateCell   = row.querySelector('.repair-date');
        const actionCell = row.querySelector('.repair-action');
        const statusCell = row.querySelector('.repair-status');
        const di = Object.assign(document.createElement('input'), { type: 'date', value: dateCell.dataset.originalDate });
        const ai = Object.assign(document.createElement('input'), { type: 'text', value: actionCell.dataset.originalAction });
        const ss = statusCell.querySelector('select').cloneNode(true);
        dateCell.innerHTML = '';   dateCell.appendChild(di);
        actionCell.innerHTML = ''; actionCell.appendChild(ai);
        statusCell.innerHTML = ''; statusCell.appendChild(ss);
        const wrap      = document.createElement('div');
        const saveBtn   = Object.assign(document.createElement('button'), { textContent: 'Save' });
        saveBtn.onclick = () => saveRepair(id, di.value, ai.value, ss.value);
        const cancelBtn = Object.assign(document.createElement('button'), { textContent: 'Cancel' });
        cancelBtn.onclick = () => location.reload();
        wrap.appendChild(saveBtn); wrap.appendChild(cancelBtn);
        actionCell.appendChild(wrap);
    }

    function saveRepair(id, date, action, status) {
        fetch('../CRUD - light poles/edit_repair.php', {
            method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${encodeURIComponent(id)}&date=${encodeURIComponent(date)}&action=${encodeURIComponent(action)}&status=${encodeURIComponent(status)}`
        })
        .then(r => r.json())
        .then(d => { if (d.success) { showRepairToast('Record updated.'); location.reload(); } else showRepairToast('Error: ' + d.message, true); })
        .catch(() => showRepairToast('An error occurred.', true));
    }

    function deleteRepair(id) {
        showCustomModal('Delete this repair record?', () => {
            fetch('../CRUD - light poles/delete_repair.php', {
                method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}`
            })
            .then(r => r.json())
            .then(d => { if (d.success) location.reload(); else showMessage('Error: ' + d.message); })
            .catch(() => showMessage('An error occurred.'));
        });
    }

    function updateStatus(id, newStatus) {
        fetch('../CRUD - light poles/update_repair_status.php', {
            method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${encodeURIComponent(id)}&status=${encodeURIComponent(newStatus)}`
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                showRepairToast('Status updated.');
                const sel = document.querySelector(`tr[data-id="${id}"] .status-select`);
                if (sel) sel.style.backgroundColor = newStatus==='Completed' ? '#90EE90' : newStatus==='On going' ? '#FFA500' : '#FF6347';
            } else showRepairToast('Error: ' + d.message, true);
        })
        .catch(() => showRepairToast('An error occurred.', true));
    }

    // ── Search ────────────────────────────────────────────────────────────────
    function searchRepairs() {
        const start  = document.getElementById('startDate').value;
        const end    = document.getElementById('endDate').value;
        const status = document.getElementById('statusFilter').value;
        document.querySelectorAll('#repair-records tr').forEach(row => {
            const date      = new Date(row.querySelector('.repair-date').textContent.trim());
            const rowStatus = row.querySelector('.repair-status select').value;
            const dateOk    = (!start || date >= new Date(start)) && (!end || date <= new Date(end));
            row.style.display = (dateOk && (!status || rowStatus === status)) ? '' : 'none';
        });
    }

    // ── Print ─────────────────────────────────────────────────────────────────
    function printSelected() {
        const opt     = document.getElementById('printSelector').value;
        const content = document.createElement('div');
        if (opt === 'all' || opt === 'details' || opt === 'detailsAndFiltered') content.appendChild(formatDetailsForPrint());
        if (opt === 'all' || opt === 'allRepairs')     content.appendChild(formatRepairsForPrint(false));
        if (opt === 'filteredRepairs' || opt === 'detailsAndFiltered') content.appendChild(formatRepairsForPrint(true));
        printContent(content);
    }

    function formatDetailsForPrint() {
        const div  = document.createElement('div');
        const list = document.createElement('ul');
        [['pole_number','Pole Number'],['sticker_number','Sticker Number'],['wattage','Wattage'],['kwh','KWH@14BH'],['location','Location'],['person_in_charge','Person in Charge']].forEach(([id, label]) => {
            const li = document.createElement('li');
            li.textContent = `${label}: ${(document.getElementById(id)||{}).value || 'N/A'}`;
            list.appendChild(li);
        });
        const liS = document.createElement('li');
        liS.textContent = 'Status: ' + document.getElementById('status-toggle').textContent.trim();
        list.appendChild(liS);
        div.appendChild(list);
        return div;
    }

    function formatRepairsForPrint(filtered) {
        const div = document.createElement('div');
        div.innerHTML = '<h2>Repair Records</h2>';
        const table = document.createElement('table');
        table.innerHTML = '<thead><tr><th>Date</th><th>Action Done</th><th>Status</th></tr></thead><tbody></tbody>';
        document.querySelectorAll('#repair-records tr').forEach(row => {
            if (!filtered || row.style.display !== 'none') {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${row.querySelector('.repair-date').textContent.trim()}</td>
                                <td>${row.querySelector('.repair-action').textContent.trim()}</td>
                                <td>${row.querySelector('.repair-status select').value}</td>`;
                table.querySelector('tbody').appendChild(tr);
            }
        });
        div.appendChild(table);
        return div;
    }

    function printContent(content) {
        const title = document.querySelector('h1').textContent;
        const w = window.open('', '_blank');
        w.document.write(`<!DOCTYPE html><html><head><title>Print - ${title}</title>
        <style>@page{margin:2cm}body{font-family:Arial,sans-serif}.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border-bottom:2px solid #000;padding-bottom:10px}.logo{width:200px}table{border-collapse:collapse;width:100%;margin-top:20px}th,td{border:1px solid #000;padding:8px;text-align:left}th{background:#f2f2f2}</style>
        </head><body>
        <div class="header"><h2>${title}</h2><img src="../assets/images/barangay_irisan_logo.png" class="logo" alt="Logo"></div>
        ${content.innerHTML}</body></html>`);
        w.document.close();
        w.onload = () => { w.focus(); w.print(); w.onafterprint = () => w.close(); };
    }

    // ── Toast helpers ─────────────────────────────────────────────────────────
    function showRepairToast(msg, isError = false) {
        const el = document.getElementById('repair-toast');
        el.textContent = msg;
        el.style.backgroundColor = isError ? '#f8d7da' : '#d4edda';
        el.style.color           = isError ? '#721c24' : '#155724';
        el.style.display = 'block'; el.classList.add('show');
        setTimeout(() => { el.classList.remove('show'); setTimeout(() => { el.style.display = 'none'; }, 300); }, 1500);
    }
    function showUpdateToast(msg) {
        const el = document.getElementById('update-toast');
        el.textContent = msg;
        el.style.backgroundColor = '#d4edda'; el.style.color = '#155724';
        el.style.display = 'block'; el.classList.add('show');
        setTimeout(() => { el.classList.remove('show'); setTimeout(() => { el.style.display = 'none'; }, 300); }, 2000);
    }
    <?php if ($updateMessage): ?>
    document.addEventListener('DOMContentLoaded', () => showUpdateToast(<?php echo json_encode($updateMessage); ?>));
    <?php endif; ?>

    // ── Navigation ────────────────────────────────────────────────────────────
    function goBack() { window.location.href = 'committee_purok.php?area=<?php echo urlencode($area); ?>'; }
</script>
</body>
</html>
