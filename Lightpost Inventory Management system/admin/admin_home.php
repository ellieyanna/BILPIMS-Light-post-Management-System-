<?php
session_start();
include '../firebase/database/db_connect.php';

if (empty($_SESSION['uid'])) {
    header("Location: ../index.php");
    exit();
}

function getUniqueAreas($conn) {
    $sql    = "SELECT DISTINCT area FROM lightposts WHERE deleted_at IS NULL ORDER BY area";
    $result = $conn->query($sql);
    $areas  = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $areas[] = $row['area'];
        }
    }
    return $areas;
}

$buttons = getUniqueAreas($conn);
$_SESSION['buttons'] = $buttons;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['new_button_name'])) {
        $newButtonName = trim($_POST['new_button_name']);
        if (!empty($newButtonName)) {
            $stmt = $conn->prepare("SELECT * FROM lightposts WHERE area = ?");
            $stmt->bind_param("s", $newButtonName);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                if ($row['deleted_at'] !== null) {
                    $stmt2 = $conn->prepare("UPDATE lightposts SET deleted_at = NULL WHERE area = ?");
                    $stmt2->bind_param("s", $newButtonName);
                    $stmt2->execute();
                    $stmt2->close();
                }
            } else {
                $stmt2 = $conn->prepare("INSERT INTO lightposts (area) VALUES (?)");
                $stmt2->bind_param("s", $newButtonName);
                $stmt2->execute();
                $stmt2->close();
            }
            $stmt->close();
            $_SESSION['buttons'] = getUniqueAreas($conn);
        }
    }

    if (isset($_POST['edit_button'])) {
        $index   = (int) $_POST['button_index'];
        $newName = trim($_POST['new_name']);
        $oldName = $_SESSION['buttons'][$index] ?? '';
        if (!empty($newName) && !empty($oldName)) {
            $stmt = $conn->prepare("UPDATE lightposts SET area = ? WHERE area = ?");
            $stmt->bind_param("ss", $newName, $oldName);
            $stmt->execute();
            $stmt->close();
            $_SESSION['buttons'] = getUniqueAreas($conn);
        }
    }

    if (isset($_POST['delete_button'])) {
        $index        = (int) $_POST['button_index'];
        $areaToDelete = $_SESSION['buttons'][$index] ?? '';
        if (!empty($areaToDelete)) {
            $stmt = $conn->prepare("UPDATE lightposts SET deleted_at = NOW() WHERE area = ?");
            $stmt->bind_param("s", $areaToDelete);
            $stmt->execute();
            $stmt->close();
            $_SESSION['buttons'] = getUniqueAreas($conn);
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Home</title>
    <link href="https://fonts.googleapis.com/css2?family=Grenze:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family: 'Grenze', serif; }
        .home-page { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
        .title h1, .title h2 {
            font-size: 50px; font-weight: 700; text-transform: uppercase;
            color: var(--color-black); margin: 70px 0 0 10px; line-height: 1;
        }
        .title h2 { font-size: 50px; margin-top: 10px; }
        .logo { width: 450px; height: 250px; margin-right: -110px; }
        .search-bar { margin-bottom: 20px; margin-left: 750px; display: flex; justify-content: center; }
        .button-container { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; }
        .button-wrapper { width: calc(50% - 20px); }
        /* Custom modal (add/edit area) */
        .custom-modal { display: none; position: fixed; z-index: var(--z-modal); left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); }
        .custom-modal-content { font-family: 'Times New Roman', serif; background-color: var(--color-modal-bg); margin: 15% auto; padding: 20px; border: 1px solid #888; width: 300px; border-radius: var(--radius-lg); }
        .custom-modal input { width: 100%; padding: 10px; margin: 10px 0; box-sizing: border-box; }
        .custom-modal-buttons { text-align: right; margin-top: 20px; }
        .custom-modal-buttons button { margin-left: 10px; }
    </style>
</head>
<body class="page-bg">
<div class="home-page">
    <div class="header">
        <div class="title">
            <h1>Barangay Irisan's</h1>
            <h2>Light Posts</h2>
        </div>
        <img src="../styles/images/barangay_irisan_logo.png" alt="Barangay Irisan Logo" class="logo"
             onerror="this.onerror=null; this.src='../styles/images/default_logo.png';">
        <div class="icons">
            <div class="profile-button" onclick="toggleProfileModal()">
                <img id="profilePhoto" src="../styles/images/default_profile.png" alt="Profile">
            </div>
        </div>
    </div>

    <div class="search-bar">
        <input type="text" id="searchInput" class="search-input" placeholder="Search">
    </div>

    <div class="button-container" id="buttonContainer">
        <?php foreach ($buttons as $index => $buttonName): ?>
        <div class="button-wrapper">
            <button class="purok-button"
                    onclick="location.href='admin_purok.php?area=<?php echo urlencode($buttonName); ?>'">
                <?php echo htmlspecialchars($buttonName); ?>
            </button>
            <div class="edit-delete-buttons">
                <button class="edit-button" onclick="editButtonHandler(<?php echo $index; ?>)">Edit</button>
            </div>
        </div>
        <?php endforeach; ?>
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

<!-- Custom confirm/input modal -->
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
        ref as dbRef, get, update, remove, set, onValue
    } from '../firebase/firebase-database.js';
    import {
        ref as storageRef, uploadBytesResumable, getDownloadURL
    } from '../firebase/firebase-storage.js';

    // ── Search ────────────────────────────────────────────────────────────────
    document.getElementById('searchInput').addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('.button-wrapper').forEach(btn => {
            const text = btn.querySelector('.purok-button').innerText.toLowerCase();
            btn.style.display = text.includes(q) ? 'block' : 'none';
        });
    });

    // ── Custom modal ──────────────────────────────────────────────────────────
    let modalCallback = null;

    function showCustomModal(text, inputValue = '', callback, isConfirmation = false) {
        document.getElementById('modalText').textContent = text;
        const modalInput = document.getElementById('modalInput');
        modalInput.style.display = isConfirmation ? 'none' : 'block';
        if (!isConfirmation) modalInput.value = inputValue;
        document.getElementById('customModal').style.display = 'block';
        modalCallback = callback;
    }

    function closeCustomModal() {
        document.getElementById('customModal').style.display = 'none';
    }

    document.getElementById('modalConfirm').addEventListener('click', () => {
        if (modalCallback) modalCallback(document.getElementById('modalInput').value);
        closeCustomModal();
    });
    document.getElementById('modalCancel').addEventListener('click', closeCustomModal);

    // ── Profile modal ─────────────────────────────────────────────────────────
    window.toggleProfileModal = function () {
        const modal = document.getElementById('profileModal');
        if (modal.style.display === 'block') { modal.style.display = 'none'; return; }
        modal.style.display = 'block';
        fetchUserProfile();
    };
    window.closeProfileModal = function () {
        document.getElementById('profileModal').style.display = 'none';
    };

    // ── Form toggles ──────────────────────────────────────────────────────────
    window.showEditForm = function () {
        document.getElementById('editForm').style.display = 'block';
        document.getElementById('changePasswordForm').style.display = 'none';
        document.getElementById('changeEmailForm').style.display = 'none';
    };
    window.hideEditForm = function () { document.getElementById('editForm').style.display = 'none'; };

    window.showChangePasswordForm = function () {
        document.getElementById('changePasswordForm').style.display = 'block';
        document.getElementById('editForm').style.display = 'none';
        document.getElementById('changeEmailForm').style.display = 'none';
    };
    window.hideChangePasswordForm = function () { document.getElementById('changePasswordForm').style.display = 'none'; };

    window.showChangeEmailForm = function () {
        document.getElementById('changeEmailForm').style.display = 'block';
        document.getElementById('changePasswordForm').style.display = 'none';
        document.getElementById('editForm').style.display = 'none';
    };
    window.hideChangeEmailForm = function () { document.getElementById('changeEmailForm').style.display = 'none'; };

    // ── Fetch profile ─────────────────────────────────────────────────────────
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
            showMessage('Profile updated successfully!');
            fetchUserProfile();
            hideEditForm();
        } catch (err) { showMessage('Error updating profile: ' + err.message); }
    });

    // ── Change password ───────────────────────────────────────────────────────
    document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const user            = auth.currentUser;
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword     = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const passwordRegex   = /^(?=.*[a-zA-Z])(?=.*[\d_\-+@$!%*?&#])[A-Za-z\d_\-+@$!%*?&#]{8,}$/;
        if (newPassword !== confirmPassword) { showMessage('New passwords do not match.'); return; }
        if (!passwordRegex.test(newPassword)) {
            showMessageLonger('Password must be at least 8 characters with a mix of letters and digits or special characters.');
            return;
        }
        try {
            await reauthenticateWithCredential(user, EmailAuthProvider.credential(user.email, currentPassword));
            await updatePassword(user, newPassword);
            showMessage('Password changed successfully.');
            hideChangePasswordForm();
        } catch (err) {
            if (err.code === 'auth/wrong-password' || err.code === 'auth/invalid-credential') {
                showMessageLonger('The current password you entered is incorrect.');
            } else {
                showMessage('Error changing password: ' + err.message);
            }
        }
    });

    // ── Change email ──────────────────────────────────────────────────────────
    document.getElementById('changeEmailForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const currentPw  = document.getElementById('currentPasswordEmail').value.trim();
        const newEmail   = document.getElementById('newEmail').value.trim();
        if (!currentPw || !newEmail) { showMessage('Please fill in both fields.'); return; }
        const user = auth.currentUser;
        try {
            const snap  = await get(dbRef(db, 'users'));
            const users = snap.val();
            if (Object.values(users).some(u => u.email === newEmail)) throw new Error('EMAIL_EXISTS');
            await reauthenticateWithCredential(user, EmailAuthProvider.credential(user.email, currentPw));
            await set(dbRef(db, 'users/' + user.uid + '/pendingEmail'), newEmail);
            await verifyBeforeUpdateEmail(user, newEmail, { url: 'https://bilpms.000.pe', handleCodeInApp: true });
            showMessageLonger('Email changed to ' + newEmail + '. Use it the next time you log in.');
            hideChangeEmailForm();
        } catch (err) {
            if (err.message === 'EMAIL_EXISTS') showMessage('This email is already in use.');
            else if (err.code === 'auth/wrong-password' || err.code === 'auth/invalid-credential') showMessage('The current password is incorrect.');
            else showMessage('Error changing email: ' + err.message);
        }
    });

    // ── Photo upload ──────────────────────────────────────────────────────────
    window.handlePhotoUpload = function (event) {
        const file = event.target.files[0];
        const user = auth.currentUser;
        if (!file || !user) return;
        const sRef       = storageRef(storage, 'profile_photos/' + user.uid + '/profile.jpg');
        const uploadTask = uploadBytesResumable(sRef, file);
        uploadTask.on('state_changed', null,
            (err) => showMessage('Error uploading photo: ' + err.message),
            async () => {
                const url = await getDownloadURL(uploadTask.snapshot.ref);
                document.getElementById('profilePhoto').src = url;
                document.getElementById('profilePhotoLarge').src = url;
                await update(dbRef(db, 'users/' + user.uid), { photoURL: url });
                showMessage('Profile photo updated successfully!');
            }
        );
    };

    // ── Manage Committee ──────────────────────────────────────────────────────
    window.showManageUsersModal = function () {
        document.getElementById('manageUsersModal').style.display = 'block';
        loadUsers();
    };
    window.closeManageUsersModal = function () {
        document.getElementById('manageUsersModal').style.display = 'none';
    };

    async function loadUsers() {
        const userList    = document.getElementById('userList');
        userList.innerHTML = 'Loading users...';
        const currentUser = auth.currentUser;
        if (!currentUser) { userList.innerHTML = 'Error: Not logged in.'; return; }
        const roleSnap = await get(dbRef(db, 'users/' + currentUser.uid + '/role'));
        if (roleSnap.val() !== 'admin') { userList.innerHTML = 'Error: Permission denied.'; return; }
        const snap  = await get(dbRef(db, 'users'));
        const users = snap.val();
        if (!users) { userList.innerHTML = 'No users found.'; return; }

        let adminUsers = [], regularUsers = [];
        for (let uid in users) {
            const u = { ...users[uid], uid };
            u.role === 'admin' ? adminUsers.push(u) : regularUsers.push(u);
        }
        regularUsers.sort((a, b) => `${a.firstName} ${a.lastName}`.localeCompare(`${b.firstName} ${b.lastName}`));
        const sorted = [...adminUsers, ...regularUsers];

        let html = '<table><tr><th>Photo</th><th>Name</th><th>Email</th><th>Role</th><th>Contact</th><th>Verified</th><th>Actions</th></tr>';
        sorted.forEach(u => {
            const isAdmin    = u.role === 'admin';
            const isVerified = isAdmin || u.emailVerified === 'verified';
            const rowStyle   = isAdmin ? 'style="background-color:pink;"' : isVerified ? 'style="background-color:lightblue;"' : '';
            html += `<tr ${rowStyle}>
                <td><img src="${u.photoURL || '../styles/images/default_profile.png'}" class="user-photo" alt=""></td>
                <td>${htmlEsc(u.firstName)} ${htmlEsc(u.lastName)}</td>
                <td>${htmlEsc(u.email)}</td>
                <td>${htmlEsc(u.role)}</td>
                <td>${htmlEsc(u.contactNumber || 'N/A')}</td>
                <td>${isAdmin ? 'verified' : (u.emailVerified || 'not yet verified')}</td>
                <td>
                    <button class="details-btn" onclick="showUserDetails('${u.uid}')">Details</button>
                    ${isAdmin ? '' : `<button class="delete-btn" onclick="confirmDeleteUser('${u.uid}')">Delete</button>`}
                </td>
            </tr>`;
        });
        html += '</table>';
        userList.innerHTML = html;
    }

    function htmlEsc(str) {
        return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    window.showUserDetails = async function (uid) {
        const snap = await get(dbRef(db, 'users/' + uid));
        const u    = snap.val();
        if (!u) { showMessage('User not found.'); return; }
        const isAdmin = u.role === 'admin';
        const div     = document.createElement('div');
        div.id        = 'userDetailsModal';
        div.innerHTML = `
            <button class="close-btn" onclick="closeUserDetails()">Close</button>
            <h3>User Details</h3>
            <img src="${u.photoURL || '../styles/images/default_profile.png'}" style="width:100px;height:100px;border-radius:50%;object-fit:cover;" alt="">
            <p><strong>Name:</strong>
                <input type="text" id="userFirstName" value="${htmlEsc(u.firstName)}">
                <input type="text" id="userLastName"  value="${htmlEsc(u.lastName)}">
            </p>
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
            <button class="save-btn" onclick="updateUserDetails('${uid}')">Save Changes</button>
        `;
        document.body.appendChild(div);
    };

    window.updateUserDetails = async function (uid) {
        const newRole         = document.getElementById('userRole').value;
        const newEmailVerified = newRole === 'admin' ? 'verified' : (document.getElementById('userEmailVerified')?.value || 'not yet verified');
        try {
            await update(dbRef(db, 'users/' + uid), {
                firstName:     document.getElementById('userFirstName').value,
                lastName:      document.getElementById('userLastName').value,
                role:          newRole,
                contactNumber: document.getElementById('userContactNumber').value,
                emailVerified: newEmailVerified
            });
            showMessage('User updated successfully.');
            loadUsers();
            closeUserDetails();
        } catch (err) { showMessage('Error updating user: ' + err.message); }
    };

    window.closeUserDetails = function () { document.getElementById('userDetailsModal')?.remove(); };

    window.confirmDeleteUser = function (uid) {
        showCustomModal('Are you sure you want to delete this user? This cannot be undone.', '', async () => {
            try {
                await remove(dbRef(db, 'users/' + uid));
                showMessage('User deleted successfully.');
                loadUsers();
                closeUserDetails();
            } catch (err) { showMessage('Error deleting user: ' + err.message); }
        }, true);
    };

    // ── Logout ────────────────────────────────────────────────────────────────
    window.logout = async function () {
        try {
            await signOut(auth);
            window.location.href = '../index.php';
        } catch (err) { showMessage('Error logging out: ' + err.message); }
    };

    // ── Area button edit ──────────────────────────────────────────────────────
    window.editButtonHandler = function (index) {
        showCustomModal('Enter the new name for this area:', '', function (newName) {
            if (newName) sendRequest('edit_button=true&button_index=' + index + '&new_name=' + encodeURIComponent(newName));
        });
    };

    window.deleteButtonHandler = function (index) {
        showCustomModal('Are you sure you want to delete this area?', '', function () {
            sendRequest('delete_button=true&button_index=' + index);
        }, true);
    };

    function sendRequest(params) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'admin_home.php', true);
        xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4 && xhr.status === 200) location.reload();
        };
        xhr.send(params);
    }

    // ── Password toggle ───────────────────────────────────────────────────────
    window.togglePassword = function (inputId) {
        const input = document.getElementById(inputId);
        const icon  = input.nextElementSibling.querySelector('img');
        const show  = input.type === 'password';
        input.type  = show ? 'text'     : 'password';
        icon.src    = show ? '../styles/images/open-eye-icon.png' : '../styles/images/closed-eye-icon.png';
    };

    // ── Messages ──────────────────────────────────────────────────────────────
    window.showMessage = function (msg) {
        const overlay = document.getElementById('messageOverlay');
        document.getElementById('messageText').textContent = msg;
        overlay.style.display = 'block';
        setTimeout(() => { overlay.style.display = 'none'; }, 1500);
    };
    window.showMessageLonger = function (msg) {
        const overlay = document.getElementById('messageOverlay');
        document.getElementById('messageText').textContent = msg;
        overlay.style.display = 'block';
        setTimeout(() => { overlay.style.display = 'none'; }, 3000);
    };

    // ── Auth guard ────────────────────────────────────────────────────────────
    auth.onAuthStateChanged(async (user) => {
        if (!user) { window.location.href = '../index.php'; return; }
        if (user.emailVerified) {
            await update(dbRef(db, 'users/' + user.uid), { email: user.email }).catch(console.error);
        }
    });
</script>
</body>
</html>
