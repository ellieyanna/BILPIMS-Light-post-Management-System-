<?php
// This page is the redirect target after a user verifies their new email address.
// Firebase sends the user here after clicking the verification link.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Updated</title>
</head>
<body>
<p id="status-message">Verifying your email change, please wait...</p>

<script type="module">
    import { auth, db } from './firebase/firebase-config.js';
    import { onAuthStateChanged } from './firebase/firebase-auth.js';
    import { ref, update } from './firebase/firebase-database.js';

    const statusEl = document.getElementById('status-message');

    onAuthStateChanged(auth, async (user) => {
        if (user) {
            try {
                // Sync the new verified email into the Realtime Database
                await update(ref(db, 'users/' + user.uid), {
                    email: user.email,
                    pendingEmail: null
                });
                statusEl.textContent = 'Email changed successfully to ' + user.email + '. Redirecting...';
                setTimeout(() => {
                    window.location.href = 'admin/admin_home.php';
                }, 2000);
            } catch (error) {
                console.error('Error updating email in database:', error);
                statusEl.textContent = 'Error updating email record. Please contact support.';
            }
        } else {
            statusEl.textContent = 'No user is signed in. Redirecting to login...';
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 2000);
        }
    });
</script>
</body>
</html>
