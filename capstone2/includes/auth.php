<?php
session_start();
require_once 'db_connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function login($email, $password) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // ✅ Check using password_verify (bcrypt / password_hash)
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            return true;
        }
    }
    return false;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_role($role) {
    if (!is_logged_in() || $_SESSION['role'] !== $role) {
        header("Location: /capstone2/login.php");
        exit();
    }
}

function logout() {
    session_unset();
    session_destroy();
}
?>
