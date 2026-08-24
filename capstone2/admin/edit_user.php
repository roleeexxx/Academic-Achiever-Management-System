<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

$user_id = (int)($_POST['user_id'] ?? 0);
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$role    = trim($_POST['role'] ?? '');
$pass    = trim($_POST['password'] ?? '');

// Basic validation
if (!$user_id || $name === '' || $email === '' || !in_array($role, ['student','faculty','admin'], true)) {
    $_SESSION['error'] = 'Please complete all required fields.';
    header('Location: users.php');
    exit;
}

// Optional: email format sanity check
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Please provide a valid email address.';
    header('Location: users.php');
    exit;
}

// Ensure email is unique for other users
$chk = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?");
if (!$chk) {
    $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
    header('Location: users.php');
    exit;
}
$chk->bind_param('si', $email, $user_id);
$chk->execute();
$chk->bind_result($cnt);
$chk->fetch();
$chk->close();

if ($cnt > 0) {
    $_SESSION['error'] = 'Email is already in use by another account.';
    header('Location: users.php');
    exit;
}

if ($pass !== '') {
    // ✅ Secure password hashing
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE user_id = ?");
    if (!$stmt) {
        $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
        header('Location: users.php');
        exit;
    }
    $stmt->bind_param('ssssi', $name, $email, $role, $hash, $user_id);
} else {
    $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE user_id = ?");
    if (!$stmt) {
        $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
        header('Location: users.php');
        exit;
    }
    $stmt->bind_param('sssi', $name, $email, $role, $user_id);
}

if ($stmt->execute()) {
    $_SESSION['success'] = 'User updated successfully.';
} else {
    $_SESSION['error'] = 'Update failed: ' . $stmt->error;
}
$stmt->close();

header('Location: users.php');
exit;
