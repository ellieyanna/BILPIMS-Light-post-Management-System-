<?php
// Command line only. Gives an account a new random password.
//   php reset_password.php someone@example.com
//   php reset_password.php someone@example.com --create-admin   (creates the admin if missing)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/db_connect.php';

$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Usage: php reset_password.php <email> [--create-admin]\n");
}

$newPassword = 'Lp-' . bin2hex(random_bytes(6));
$hash        = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $conn->prepare("SELECT uid FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user) {
    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE uid = ?");
    $stmt->bind_param("ss", $hash, $user['uid']);
    $stmt->execute();
    echo "Password reset.\n";
} elseif (in_array('--create-admin', $argv, true)) {
    $uid  = bin2hex(random_bytes(16));
    $stmt = $conn->prepare("INSERT INTO users (uid, email, password_hash, first_name, last_name, role, email_verified) VALUES (?, ?, ?, 'System', 'Admin', 'admin', 'verified')");
    $stmt->bind_param("sss", $uid, $email, $hash);
    $stmt->execute();
    echo "Admin account created.\n";
} else {
    exit("No account uses that email.\n");
}

echo "Email:    $email\nPassword: $newPassword\n";
