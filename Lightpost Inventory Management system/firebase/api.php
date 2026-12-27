<?php
// Local replacement for the Firebase services the project used to call.
// Accounts are stored in the `users` table of the bilpims database.
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');

function reply($data) {
    echo json_encode(['ok' => true, 'data' => $data]);
    exit;
}

function fail($code, $message, $status = 400) {
    http_response_code($status);
    echo json_encode(['ok' => false, 'code' => $code, 'message' => $message]);
    exit;
}

// The custom header keeps other websites from calling this with the user's session.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'lightpost') {
    fail('invalid-request', 'Invalid request.');
}

require __DIR__ . '/database/db_connect.php';

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];

function text($key) {
    global $input;
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

// Passwords must not be trimmed.
function rawPassword($key = 'password') {
    global $input;
    return is_string($input[$key] ?? null) ? $input[$key] : '';
}

function findUser($column, $value) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE $column = ?"); // $column is never user input
    $stmt->bind_param("s", $value);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function isApproved($user) {
    return $user['role'] === 'admin' || $user['email_verified'] === 'verified';
}

function publicUser($user) {
    return ['uid' => $user['uid'], 'email' => $user['email']];
}

// Same field names the pages read from the old Firebase database. Never includes the password hash.
function toRecord($user) {
    $record = [
        'firstName'     => $user['first_name'],
        'lastName'      => $user['last_name'],
        'email'         => $user['email'],
        'role'          => $user['role'],
        'contactNumber' => $user['contact_number'],
        'emailVerified' => $user['email_verified'],
    ];
    if ($user['photo_url'] !== '') $record['photoURL'] = $user['photo_url'];
    return $record;
}

function signOutSession() {
    $_SESSION = [];
    session_regenerate_id(true);
}

// Only approved accounts get $_SESSION['uid'], which is what the pages check.
// Others get 'pending_uid', which can only read and fill in their own record.
function startUserSession($user) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION[isApproved($user) ? 'uid' : 'pending_uid'] = $user['uid'];
}

function requireUser($allowPending = false) {
    $uid = $_SESSION['uid'] ?? ($allowPending ? ($_SESSION['pending_uid'] ?? '') : '');
    $me  = $uid ? findUser('uid', $uid) : null;
    if (!$me || (!$allowPending && !isApproved($me))) {
        fail('auth/not-signed-in', 'You are not logged in.', 401);
    }
    return $me;
}

function requireRecentPassword() {
    if (time() - ($_SESSION['reauth_at'] ?? 0) > 300) {
        fail('auth/requires-recent-login', 'Please enter your current password again.', 401);
    }
}

function adminCount() {
    global $conn;
    return (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetch_row()[0];
}

function deletePhotoFile($url) {
    if (preg_match('~^\.\./firebase/uploads/profile_photos/([a-f0-9]+\.(?:jpg|png|gif|webp))$~', $url, $m)) {
        $file = __DIR__ . '/uploads/profile_photos/' . $m[1];
        if (is_file($file)) unlink($file);
    }
}

function deleteAccount($user) {
    global $conn;
    if ($user['role'] === 'admin' && adminCount() <= 1) {
        fail('last-admin', 'The only admin account cannot be deleted.', 403);
    }
    $stmt = $conn->prepare("DELETE FROM users WHERE uid = ?");
    $stmt->bind_param("s", $user['uid']);
    $stmt->execute();
    deletePhotoFile($user['photo_url']);
}

try {
    switch ($action) {

        case 'me':
            $uid  = $_SESSION['uid'] ?? '';
            $user = $uid ? findUser('uid', $uid) : null;
            if ($uid && (!$user || !isApproved($user))) signOutSession(); // deleted or un-verified by the admin
            reply($user && isApproved($user) ? publicUser($user) : null);

        case 'login':
            $user = findUser('email', strtolower(text('email')));
            if (!$user || !password_verify(rawPassword(), $user['password_hash'])) {
                fail('auth/invalid-credential', 'Wrong email or password.', 401);
            }
            startUserSession($user);
            reply(publicUser($user));

        case 'logout':
            signOutSession();
            reply(null);

        case 'email_methods':
            reply(findUser('email', strtolower(text('email'))) ? ['password'] : []);

        case 'signup':
            $email = strtolower(text('email'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('auth/invalid-email', 'Please enter a valid email.');
            if (strlen(rawPassword()) < 8) fail('auth/weak-password', 'Password must be at least 8 characters.');
            if (findUser('email', $email)) fail('auth/email-already-in-use', 'An account with this email already exists.');
            $uid  = bin2hex(random_bytes(16));
            $hash = password_hash(rawPassword(), PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (uid, email, password_hash) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $uid, $email, $hash);
            $stmt->execute();
            $user = findUser('uid', $uid);
            startUserSession($user);
            reply(publicUser($user));

        case 'reauth':
            $me = requireUser();
            if (!password_verify(rawPassword(), $me['password_hash'])) {
                fail('auth/wrong-password', 'The current password is incorrect.', 401);
            }
            $_SESSION['reauth_at'] = time();
            reply(null);

        case 'change_password':
            $me = requireUser();
            requireRecentPassword();
            if (strlen(rawPassword()) < 8) fail('auth/weak-password', 'Password must be at least 8 characters.');
            $hash = password_hash(rawPassword(), PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE uid = ?");
            $stmt->bind_param("ss", $hash, $me['uid']);
            $stmt->execute();
            unset($_SESSION['reauth_at']);
            reply(null);

        case 'change_email':
            $me = requireUser();
            requireRecentPassword();
            $email = strtolower(text('email'));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('auth/invalid-email', 'Please enter a valid email.');
            $other = findUser('email', $email);
            if ($other && $other['uid'] !== $me['uid']) fail('auth/email-already-in-use', 'This email is already in use.');
            $stmt = $conn->prepare("UPDATE users SET email = ? WHERE uid = ?");
            $stmt->bind_param("ss", $email, $me['uid']);
            $stmt->execute();
            unset($_SESSION['reauth_at']);
            reply(['email' => $email]);

        // Paths used by the pages: users, users/{uid}, users/{uid}/{field}
        case 'db_get':
            $me    = requireUser(true);
            $parts = explode('/', trim(text('path'), '/'));
            if ($parts[0] !== 'users' || count($parts) > 3) fail('invalid-path', 'Unknown path.');
            $approved = isApproved($me) && !empty($_SESSION['uid']);

            if (count($parts) === 1) {
                if (!$approved) fail('permission-denied', 'Permission denied.', 403);
                $users = [];
                foreach ($conn->query("SELECT * FROM users ORDER BY created_at")->fetch_all(MYSQLI_ASSOC) as $u) {
                    if ($me['role'] === 'admin' || isApproved($u)) $users[$u['uid']] = toRecord($u);
                }
                reply($users ?: null);
            }

            if ($parts[1] !== $me['uid'] && $me['role'] !== 'admin') fail('permission-denied', 'Permission denied.', 403);
            $user   = findUser('uid', $parts[1]);
            $record = $user ? toRecord($user) : null;
            reply(count($parts) === 3 ? ($record[$parts[2]] ?? null) : $record);

        case 'db_update':
            $me     = requireUser(true);
            $parts  = explode('/', trim(text('path'), '/'));
            $values = is_array($input['values'] ?? null) ? $input['values'] : [];
            if ($parts[0] !== 'users' || count($parts) !== 2) fail('invalid-path', 'Unknown path.');
            $isAdmin = $me['role'] === 'admin' && !empty($_SESSION['uid']);
            if ($parts[1] !== $me['uid'] && !$isAdmin) fail('permission-denied', 'Permission denied.', 403);
            $target = findUser('uid', $parts[1]);
            if (!$target) fail('not-found', 'User not found.', 404);

            // Only an admin may approve accounts or set roles. Email and photo have their own actions.
            $columns = ['firstName' => 'first_name', 'lastName' => 'last_name', 'contactNumber' => 'contact_number'];
            if ($isAdmin) $columns += ['role' => 'role', 'emailVerified' => 'email_verified'];

            if ($isAdmin && $target['role'] === 'admin' && isset($values['role']) && $values['role'] !== 'admin' && adminCount() <= 1) {
                fail('last-admin', 'The only admin account must stay an admin.', 403);
            }
            foreach ($columns as $field => $column) {
                if (!is_string($values[$field] ?? null)) continue;
                $value = trim($values[$field]);
                if ($field === 'emailVerified' && $value !== 'verified') $value = 'not yet verified';
                $stmt = $conn->prepare("UPDATE users SET $column = ? WHERE uid = ?");
                $stmt->bind_param("ss", $value, $target['uid']);
                $stmt->execute();
            }
            reply(null);

        case 'db_remove':
            $me    = requireUser();
            $parts = explode('/', trim(text('path'), '/'));
            if ($parts[0] !== 'users' || count($parts) !== 2) fail('invalid-path', 'Unknown path.');
            if ($parts[1] !== $me['uid'] && $me['role'] !== 'admin') fail('permission-denied', 'Permission denied.', 403);
            $target = findUser('uid', $parts[1]);
            if ($target) deleteAccount($target);
            reply(null);

        case 'upload_photo':
            $me   = requireUser();
            $file = $_FILES['photo'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) fail('upload-failed', 'The photo could not be uploaded.');
            if ($file['size'] > 5 * 1024 * 1024) fail('upload-too-large', 'The photo must be smaller than 5 MB.');
            $info = getimagesize($file['tmp_name']);
            $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
            if (!$ext) fail('upload-invalid', 'Please choose a JPG, PNG, GIF or WEBP image.');
            $dir = __DIR__ . '/uploads/profile_photos';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = bin2hex(random_bytes(16)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) fail('upload-failed', 'The photo could not be saved.', 500);
            $url  = "../firebase/uploads/profile_photos/$name";
            $stmt = $conn->prepare("UPDATE users SET photo_url = ? WHERE uid = ?");
            $stmt->bind_param("ss", $url, $me['uid']);
            $stmt->execute();
            deletePhotoFile($me['photo_url']);
            reply(['url' => $url]);

        default:
            fail('invalid-request', 'Unknown action.');
    }
} catch (mysqli_sql_exception $e) {
    error_log('firebase/api.php: ' . $e->getMessage());
    fail('server-error', 'A database error occurred.', 500);
}
