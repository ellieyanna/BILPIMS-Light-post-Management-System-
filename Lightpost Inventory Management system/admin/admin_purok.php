<?php
session_start();
include '../firebase/database/db_connect.php';

if (empty($_SESSION['uid'])) {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['area'])) {
    header("Location: admin_home.php");
    exit();
}

$area = trim($_GET['area']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Add pole ──────────────────────────────────────────────────────────────
    if (isset($_POST['add'])) {
        $new_pole = trim($_POST['new_pole'] ?? '');
        if (empty($new_pole)) {
            $_SESSION['error_message'] = "Pole number cannot be empty.";
        } else {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM lightposts WHERE pole_number = ? AND area = ?");
            $stmt->bind_param("ss", $new_pole, $area);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();

            if ($count > 0) {
                $_SESSION['error_message'] = "Pole '" . htmlspecialchars($new_pole) . "' already exists.";
            } else {
                $stmt = $conn->prepare("INSERT INTO lightposts (pole_number, area) VALUES (?, ?)");
                $stmt->bind_param("ss", $new_pole, $area);
                $stmt->execute();
                $stmt->close();
                $_SESSION['success_message'] = "Pole '" . htmlspecialchars($new_pole) . "' added successfully.";
            }
        }
        header("Location: admin_purok.php?area=" . urlencode($area));
        exit();
    }

    // ── Delete pole ───────────────────────────────────────────────────────────
    if (isset($_POST['delete'])) {
        $pole = trim($_POST['pole'] ?? '');
        if (empty($pole)) {
            $_SESSION['error_message'] = "No pole specified for deletion.";
            header("Location: admin_purok.php?area=" . urlencode($area));
            exit();
        }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("SELECT * FROM lightposts WHERE pole_number = ? AND area = ?");
            $stmt->bind_param("ss", $pole, $area);
            $stmt->execute();
            $pole_details = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$pole_details) throw new Exception("Pole not found");

            $stmt = $conn->prepare("SELECT * FROM lightpost_contact_numbers WHERE pole_number = ?");
            $stmt->bind_param("s", $pole);
            $stmt->execute();
            $pole_details['contact_numbers'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $stmt = $conn->prepare("SELECT * FROM lightpost_installation_dates WHERE pole_number = ?");
            $stmt->bind_param("s", $pole);
            $stmt->execute();
            $pole_details['installation_dates'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $stmt = $conn->prepare("SELECT * FROM repair_records WHERE pole_number = ?");
            $stmt->bind_param("s", $pole);
            $stmt->execute();
            $pole_details['repair_records'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            // Save to JSON outside the web root
            $file_path = dirname(__DIR__, 3) . '/bilpims_data/deleted_poles.json';
            $dir = dirname($file_path);
            if (!is_dir($dir)) mkdir($dir, 0750, true);
            $deleted   = file_exists($file_path) ? (json_decode(file_get_contents($file_path), true) ?? []) : [];
            $deleted[] = $pole_details;
            file_put_contents($file_path, json_encode($deleted, JSON_PRETTY_PRINT));

            foreach ([
                "DELETE FROM lightpost_contact_numbers WHERE pole_number = ?",
                "DELETE FROM lightpost_installation_dates WHERE pole_number = ?",
                "DELETE FROM repair_records WHERE pole_number = ?"
            ] as $sql) {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $pole);
                $stmt->execute();
                $stmt->close();
            }

            $stmt = $conn->prepare("DELETE FROM lightposts WHERE pole_number = ? AND area = ?");
            $stmt->bind_param("ss", $pole, $area);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $_SESSION['success_message'] = "Pole deleted successfully.";
        } catch (Exception $e) {
            $conn->rollback();
            error_log('admin_purok.php delete error: ' . $e->getMessage());
            $_SESSION['error_message'] = "Error deleting pole. Please try again.";
        }

        header("Location: admin_purok.php?area=" . urlencode($area));
        exit();
    }
}

// Fetch poles
$stmt = $conn->prepare("SELECT pole_number FROM lightposts WHERE area = ? AND deleted_at IS NULL ORDER BY pole_number");
$stmt->bind_param("s", $area);
$stmt->execute();
$result     = $stmt->get_result();
$lightposts = [];
while ($row = $result->fetch_assoc()) {
    $lightposts[] = $row['pole_number'];
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($area); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family: 'Grenze', serif; }
        .lightpost-grid { display: grid; grid-template-columns: repeat(6,1fr); gap: 10px; padding: 20px; }
        .search-bar { position: absolute; top: 60px; right: 250px; }
        .search-bar input { padding: 6px 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        .header-logo { width: 220px; height: 120px; margin: 0 -40px 0 0; }
        .header-back-btn { width: 40px; height: 40px; margin-left: 30px; margin-right: -30px; }
    </style>
</head>
<body class="page-bg">

<div class="site-header">
    <a href="admin_home.php">
        <img src="../styles/images/back_icon.png" alt="Back" class="header-back-btn">
    </a>
    <img src="../styles/images/barangay_irisan_logo.png" alt="Logo" class="header-logo">
    <h1><?php echo htmlspecialchars($area); ?></h1>
    <div class="search-bar">
        <input type="text" id="searchInput" placeholder="Search..." oninput="filterPoles()">
    </div>
    <div class="icons" style="margin-left:auto; display:flex; align-items:center; gap:12px;">
        <div class="profile-button" onclick="toggleProfileModal()">
            <img id="profilePhoto" src="../styles/images/default_profile.png" alt="Profile">
        </div>
        <button class="deleted-files-btn" onclick="goToTrashbin()">
            <i class="fas fa-trash-restore"></i> Deleted Files
        </button>
    </div>
</div>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="toast show"><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['success_message'])): ?>
    <div class="toast show"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
<?php endif; ?>

<div class="lightpost-grid">
    <?php foreach ($lightposts as $post): ?>
    <div class="lightpost-container">
        <button class="lightpost-btn"
                onclick="goToLightpostDetails('<?php echo urlencode($post); ?>')">
            <?php echo htmlspecialchars($post); ?>
        </button>
        <div class="edit-delete-buttons">
            <button class="delete-button"
                    onclick="showDeleteModal('<?php echo htmlspecialchars(addslashes($post)); ?>')">Delete</button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<button class="lightpost-btn add-btn"
        onclick="document.getElementById('addModal').style.display='block'">+</button>

<!-- Add modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="document.getElementById('addModal').style.display='none'">&times;</span>
        <h2>Add New Pole</h2>
        <form method="post">
            <input type="text" name="new_pole" required placeholder="Pole number" style="width:100%;padding:8px;margin:10px 0;">
            <button type="submit" name="add" class="btn btn-primary btn-full">Add</button>
        </form>
    </div>
</div>

<!-- Delete confirm modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="document.getElementById('deleteModal').style.display='none'">&times;</span>
        <h2>Delete Pole</h2>
        <form method="post">
            <input type="hidden" id="deletePole" name="pole">
            <p>Are you sure you want to delete this pole?</p>
            <button type="submit" name="delete" class="btn btn-danger btn-full">Delete</button>
        </form>
    </div>
</div>

<!-- Profile modal -->
<div id="profileModal" class="profile-modal">
    <div class="profile-header">
        <div class="profile-photo-container">
            <img id="profilePhotoLarge" src="../styles/images/default_profile.png" alt="Profile Photo" class="profile-photo">
            <button class="change-photo-btn" onclick="document.getElementById('photoInput').click()">+</button>
        </div>
        <div class="profile-name">
            <h2 id="fullNameDisplay"></h2>
            <p id="emailDisplay"></p>
        </div>
    </div>
    <button class="close-btn" onclick="closeProfileModal()">&times;</button>
    <div class="profile-body">
        <input type="file" id="photoInput" accept="image/*" onchange="handlePhotoUpload(event)" style="display:none;">
        <button onclick="showEditForm()">Edit Name</button>
        <form id="editForm" class="edit-form">
            <input type="text" id="firstName" placeholder="First Name">
            <input type="text" id="lastName" placeholder="Last Name">
            <div class="form-buttons">
                <button type="button" onclick="hideEditForm()" class="back-button">Back</button>
                <button type="submit" class="update-button">Update Profile</button>
            </div>
        </form>
        <button onclick="showChangePasswordForm()">Change Password</button>
        <form id="changePasswordForm" class="change-password-form">
            <div class="password-input-wrapper">
                <input type="password" id="currentPassword" placeholder="Current Password">
                <div class="show-password-container" onclick="togglePassword('currentPassword')">
                    <img src="../styles/images/closed-eye-icon.png" alt="Show Password">
                </div>
            </div>
            <div class="password-input-wrapper">
                <input type="password" id="newPassword" placeholder="New Password">
                <div class="show-password-container" onclick="togglePassword('newPassword')">
                    <img src="../styles/images/closed-eye-icon.png" alt="Show Password">
                </div>
            </div>
            <div class="password-input-wrapper">
                <input type="password" id="confirmPassword" placeholder="Confirm New Password">
                <div class="show-password-container" onclick="togglePassword('confirmPassword')">
                    <img src="../styles/images/closed-eye-icon.png" alt="Show Password">
                </div>
            </div>
            <div class="form-buttons">
                <button type="button" onclick="hideChangePasswordForm()" class="back-button">Back</button>
                <button type="submit" class="update-button">Change Password</button>
            </div>
        </form>
        <button onclick="showChangeEmailForm()">Change Email Address</button>
        <form id="changeEmailForm" class="change-email-form" style="display:none;">
            <div class="password-input-wrapper">
                <input type="password" id="currentPasswordEmail" placeholder="Current Password">
                <div class="show-password-container" onclick="togglePassword('currentPasswordEmail')">
                    <img src="../styles/images/closed-eye-icon.png" alt="Show Password">
                </div>
            </div>
            <div class="password-input-wrapper">
                <input type="email" id="newEmail" placeholder="New Email Address">
            </div>
            <div class="form-buttons">
                <button type="button" onclick="hideChangeEmailForm()" class="back-button">Back</button>
                <button type="submit" class="update-button">Change Email</button>
            </div>
        </form>
        <div class="button-group">
            <button onclick="logout()" class="logout-btn">Logout</button>
            <button onclick="showManageUsersModal()" class="manage-accounts-btn">Manage Committee</button>
        </div>
    </div>
</div>

<!-- Manage Committee modal -->
<div id="manageUsersModal" class="modal">
    <div class="modal-content" style="position:absolute;overflow-y:auto;top:20%;left:50%;transform:translate(-50%,-50%);width:90%;height:80%;max-width:1000px;background-color:var(--color-modal-bg);">
        <button class="modal-close-x" onclick="closeManageUsersModal()">&times;</button>
        <h2>Manage Committee</h2>
        <div id="userList"></div>
    </div>
</div>

<!-- Generic confirm modal -->
<div id="customModal" class="modal">
    <div class="modal-content">
        <p id="modalText"></p>
        <input type="text" id="modalInput">
        <button id="modalConfirm">OK</button>
        <button id="modalCancel">Cancel</button>
    </div>
</div>

<!-- Message overlay -->
<div id="messageOverlay" class="message-overlay">
    <div class="message-box"><p id="messageText"></p></div>
</div>

<script type="module">
    import { auth, db, storage } from '../firebase/firebase-config.js';
    import {
        signOut, reauthenticateWithCredential, EmailAuthProvider,
        updatePassword, verifyBeforeUpdateEmail
    } from '../firebase/firebase-auth.js';
    import {
        ref as dbRef, get, update, remove, set
    } from '../firebase/firebase-database.js';
    import {
        ref as storageRef, uploadBytesResumable, getDownloadURL
    } from '../firebase/firebase-storage.js';

    // ── Auth guard ────────────────────────────────────────────────────────────
    auth.onAuthStateChanged((user) => {
        if (!user) { window.location.href = '../index.php'; return; }
        fetchUserProfile();
    });

    // ── Profile ───────────────────────────────────────────────────────────────
    window.toggleProfileModal = function () {
        const modal = document.getElementById('profileModal');
        modal.style.display = modal.style.display === 'block' ? 'none' : 'block';
        if (modal.style.display === 'block') fetchUserProfile();
    };
    window.closeProfileModal = function () { document.getElementById('profileModal').style.display = 'none'; };

    async function fetchUserProfile() {
        const user = auth.currentUser;
        if (!user) return;
        const snap = await get(dbRef(db, 'users/' + user.uid));
        const data = snap.val();
        if (data) {
            document.getElementById('fullNameDisplay').textContent = `${data.firstName || ''} ${data.lastName || ''}`.trim() || 'Admin';
            document.getElementById('emailDisplay').textContent = user.email || '';
            if (data.photoURL) {
                document.getElementById('profilePhoto').src = data.photoURL;
                document.getElementById('profilePhotoLarge').src = data.photoURL;
            }
        }
    }

    // ── Form toggles ──────────────────────────────────────────────────────────
    window.showEditForm = () => {
        document.getElementById('editForm').style.display = 'block';
        document.getElementById('changePasswordForm').style.display = 'none';
        document.getElementById('changeEmailForm').style.display = 'none';
    };
    window.hideEditForm = () => { document.getElementById('editForm').style.display = 'none'; };
    window.showChangePasswordForm = () => {
        document.getElementById('changePasswordForm').style.display = 'block';
        document.getElementById('editForm').style.display = 'none';
        document.getElementById('changeEmailForm').style.display = 'none';
    };
    window.hideChangePasswordForm = () => { document.getElementById('changePasswordForm').style.display = 'none'; };
    window.showChangeEmailForm = () => {
        document.getElementById('changeEmailForm').style.display = 'block';
        document.getElementById('changePasswordForm').style.display = 'none';
        document.getElementById('editForm').style.display = 'none';
    };
    window.hideChangeEmailForm = () => { document.getElementById('changeEmailForm').style.display = 'none'; };

    // ── Update name ───────────────────────────────────────────────────────────
    document.getElementById('editForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const user = auth.currentUser;
        if (!user) return;
        try {
            await update(dbRef(db, 'users/' + user.uid), {
                firstName: document.getElementById('firstName').value,
                lastName:  document.getElementById('lastName').value
            });
            showMessage('Profile updated!');
            fetchUserProfile();
            hideEditForm();
        } catch (err) { showMessage('Error: ' + err.message); }
    });

    // ── Change password ───────────────────────────────────────────────────────
    document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const user     = auth.currentUser;
        const cur      = document.getElementById('currentPassword').value;
        const newPw    = document.getElementById('newPassword').value;
        const confirm  = document.getElementById('confirmPassword').value;
        const regex    = /^(?=.*[a-zA-Z])(?=.*[\d_\-+@$!%*?&#])[A-Za-z\d_\-+@$!%*?&#]{8,}$/;
        if (newPw !== confirm)       { showMessage('Passwords do not match.'); return; }
        if (!regex.test(newPw))      { showMessageLonger('Password must be 8+ chars with letters and digits/special chars.'); return; }
        try {
            await reauthenticateWithCredential(user, EmailAuthProvider.credential(user.email, cur));
            await updatePassword(user, newPw);
            showMessage('Password changed successfully.');
            hideChangePasswordForm();
        } catch (err) {
            if (err.code === 'auth/wrong-password' || err.code === 'auth/invalid-credential') showMessageLonger('Current password is incorrect.');
            else showMessage('Error: ' + err.message);
        }
    });

    // ── Change email ──────────────────────────────────────────────────────────
    document.getElementById('changeEmailForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const curPw  = document.getElementById('currentPasswordEmail').value.trim();
        const newEm  = document.getElementById('newEmail').value.trim();
        if (!curPw || !newEm) { showMessage('Please fill in both fields.'); return; }
        const user = auth.currentUser;
        try {
            const snap  = await get(dbRef(db, 'users'));
            if (Object.values(snap.val() || {}).some(u => u.email === newEm)) throw new Error('EMAIL_EXISTS');
            await reauthenticateWithCredential(user, EmailAuthProvider.credential(user.email, curPw));
            await set(dbRef(db, 'users/' + user.uid + '/pendingEmail'), newEm);
            await verifyBeforeUpdateEmail(user, newEm, { url: 'https://bilpms.000.pe', handleCodeInApp: true });
            showMessageLonger('Email changed to ' + newEm + '. Use it the next time you log in.');
            hideChangeEmailForm();
        } catch (err) {
            if (err.message === 'EMAIL_EXISTS') showMessage('Email already in use.');
            else if (err.code === 'auth/wrong-password' || err.code === 'auth/invalid-credential') showMessage('Current password is incorrect.');
            else showMessage('Error: ' + err.message);
        }
    });

    // ── Photo upload ──────────────────────────────────────────────────────────
    window.handlePhotoUpload = function (event) {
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

    // ── Logout ────────────────────────────────────────────────────────────────
    window.logout = async () => {
        try { await signOut(auth); window.location.href = '../index.php'; }
        catch (err) { showMessage('Error: ' + err.message); }
    };

    // ── Manage users ──────────────────────────────────────────────────────────
    window.showManageUsersModal = () => { document.getElementById('manageUsersModal').style.display = 'block'; loadUsers(); };
    window.closeManageUsersModal = () => { document.getElementById('manageUsersModal').style.display = 'none'; };

    function htmlEsc(str) {
        return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    async function loadUsers() {
        const ul = document.getElementById('userList');
        ul.innerHTML = 'Loading...';
        const currentUser = auth.currentUser;
        if (!currentUser) { ul.innerHTML = 'Not logged in.'; return; }
        const roleSnap = await get(dbRef(db, 'users/' + currentUser.uid + '/role'));
        if (roleSnap.val() !== 'admin') { ul.innerHTML = 'Permission denied.'; return; }
        const snap  = await get(dbRef(db, 'users'));
        const users = snap.val();
        if (!users) { ul.innerHTML = 'No users found.'; return; }
        let admins = [], regulars = [];
        for (let uid in users) { const u = {...users[uid], uid}; u.role === 'admin' ? admins.push(u) : regulars.push(u); }
        regulars.sort((a,b) => `${a.firstName} ${a.lastName}`.localeCompare(`${b.firstName} ${b.lastName}`));
        const sorted = [...admins, ...regulars];
        let html = '<table><tr><th>Photo</th><th>Name</th><th>Email</th><th>Role</th><th>Contact</th><th>Verified</th><th>Actions</th></tr>';
        sorted.forEach(u => {
            const isAdmin    = u.role === 'admin';
            const isVerified = isAdmin || u.emailVerified === 'verified';
            const rowStyle   = isAdmin ? 'style="background-color:pink;"' : isVerified ? 'style="background-color:lightblue;"' : '';
            html += `<tr ${rowStyle}>
                <td><img src="${u.photoURL || '../styles/images/default_profile.png'}" class="user-photo" alt=""></td>
                <td>${htmlEsc(u.firstName)} ${htmlEsc(u.lastName)}</td>
                <td>${htmlEsc(u.email)}</td><td>${htmlEsc(u.role)}</td>
                <td>${htmlEsc(u.contactNumber || 'N/A')}</td>
                <td>${isAdmin ? 'verified' : (u.emailVerified || 'not yet verified')}</td>
                <td>
                    <button class="details-btn" onclick="showUserDetails('${u.uid}')">Details</button>
                    ${isAdmin ? '' : `<button class="delete-btn" onclick="confirmDeleteUser('${u.uid}')">Delete</button>`}
                </td>
            </tr>`;
        });
        ul.innerHTML = html + '</table>';
    }

    window.showUserDetails = async (uid) => {
        const snap = await get(dbRef(db, 'users/' + uid));
        const u    = snap.val();
        if (!u) { showMessage('User not found.'); return; }
        const isAdmin = u.role === 'admin';
        const div = Object.assign(document.createElement('div'), { id: 'userDetailsModal' });
        div.innerHTML = `
            <button class="close-btn" onclick="closeUserDetails()">Close</button>
            <h3>User Details</h3>
            <img src="${u.photoURL || '../styles/images/default_profile.png'}" style="width:100px;height:100px;border-radius:50%;object-fit:cover;" alt="">
            <p><strong>Name:</strong> <input type="text" id="userFirstName" value="${htmlEsc(u.firstName)}"> <input type="text" id="userLastName" value="${htmlEsc(u.lastName)}"></p>
            <p><strong>Email:</strong> ${htmlEsc(u.email)}</p>
            <p><strong>Role:</strong> <input type="text" id="userRole" value="${htmlEsc(u.role)}" ${isAdmin ? 'readonly' : ''}></p>
            <p><strong>Contact:</strong> <input type="text" id="userContactNumber" value="${htmlEsc(u.contactNumber || '')}"></p>
            <p><strong>Verification:</strong>
                ${isAdmin ? '<span>verified</span>' : `
                <select id="userEmailVerified">
                    <option value="verified" ${u.emailVerified === 'verified' ? 'selected' : ''}>Verified</option>
                    <option value="not yet verified" ${u.emailVerified !== 'verified' ? 'selected' : ''}>Not yet verified</option>
                </select>`}
            </p>
            <button class="save-btn" onclick="updateUserDetails('${uid}')">Save Changes</button>`;
        document.body.appendChild(div);
    };

    window.updateUserDetails = async (uid) => {
        const newRole = document.getElementById('userRole').value;
        const newVer  = newRole === 'admin' ? 'verified' : (document.getElementById('userEmailVerified')?.value || 'not yet verified');
        try {
            await update(dbRef(db, 'users/' + uid), {
                firstName: document.getElementById('userFirstName').value,
                lastName:  document.getElementById('userLastName').value,
                role: newRole, contactNumber: document.getElementById('userContactNumber').value,
                emailVerified: newVer
            });
            showMessage('User updated.'); loadUsers(); closeUserDetails();
        } catch (err) { showMessage('Error: ' + err.message); }
    };

    window.closeUserDetails = () => document.getElementById('userDetailsModal')?.remove();

    window.confirmDeleteUser = (uid) => {
        showCustomModal('Delete this user? This cannot be undone.', '', async () => {
            try { await remove(dbRef(db, 'users/' + uid)); showMessage('User deleted.'); loadUsers(); closeUserDetails(); }
            catch (err) { showMessage('Error: ' + err.message); }
        }, true);
    };

    // ── Shared helpers ────────────────────────────────────────────────────────
    window.showMessage = (msg) => {
        const el = document.getElementById('messageOverlay');
        document.getElementById('messageText').textContent = msg;
        el.style.display = 'block';
        setTimeout(() => { el.style.display = 'none'; }, 1500);
    };
    window.showMessageLonger = (msg) => {
        const el = document.getElementById('messageOverlay');
        document.getElementById('messageText').textContent = msg;
        el.style.display = 'block';
        setTimeout(() => { el.style.display = 'none'; }, 3000);
    };
    window.togglePassword = (inputId) => {
        const input = document.getElementById(inputId);
        const icon  = input.nextElementSibling.querySelector('img');
        const show  = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.src   = show ? '../styles/images/open-eye-icon.png' : '../styles/images/closed-eye-icon.png';
    };
</script>

<script>
    function goToLightpostDetails(pole) {
        window.location.href = 'admin_lightpost_details.php?pole_number=' + pole + '&area=<?php echo urlencode($area); ?>';
    }
    function goToTrashbin() {
        window.location.href = '../trashbin/trashbin_poles.php?area=<?php echo urlencode($area); ?>';
    }
    function showDeleteModal(pole) {
        document.getElementById('deletePole').value = pole;
        document.getElementById('deleteModal').style.display = 'block';
    }
    function filterPoles() {
        const filter = document.getElementById('searchInput').value.toUpperCase();
        document.querySelectorAll('.lightpost-btn').forEach(btn => {
            btn.parentNode.style.display = (btn.textContent || btn.innerText).toUpperCase().includes(filter) ? '' : 'none';
        });
    }

    let modalCallback = null;
    function showCustomModal(text, inputValue, callback, isConfirmation) {
        document.getElementById('modalText').textContent = text;
        const mi = document.getElementById('modalInput');
        mi.style.display = isConfirmation ? 'none' : 'block';
        if (!isConfirmation) mi.value = inputValue;
        document.getElementById('customModal').style.display = 'block';
        modalCallback = callback;
    }
    document.getElementById('modalConfirm').addEventListener('click', () => {
        document.getElementById('customModal').style.display = 'none';
        if (modalCallback) modalCallback(true);
        modalCallback = null;
    });
    document.getElementById('modalCancel').addEventListener('click', () => {
        document.getElementById('customModal').style.display = 'none';
        modalCallback = null;
    });
    window.addEventListener('click', (e) => {
        ['addModal','deleteModal'].forEach(id => {
            const m = document.getElementById(id);
            if (e.target === m) m.style.display = 'none';
        });
    });
</script>
</body>
</html>
