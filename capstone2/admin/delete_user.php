<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';
session_start();

if (isset($_GET['id'])) {
    $user_id = (int) $_GET['id'];

    // prevent deleting yourself
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account!";
        header("Location: users.php");
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "User deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting user.";
    }
    $stmt->close();
}
header("Location: users.php");
exit;
