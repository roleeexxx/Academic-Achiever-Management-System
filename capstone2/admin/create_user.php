<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role     = trim($_POST['role']);

    // Validate input
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: dashboard.php#create-user");
        exit;
    }

    // Hash the password (use bcrypt instead of md5 for better security)
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Check if email exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $_SESSION['error'] = "Email already exists!";
        header("Location: dashboard.php#create-user");
        exit;
    }
    $stmt->close();

    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

    if ($stmt->execute()) {
        $_SESSION['success'] = "User account created successfully.";
    } else {
        $_SESSION['error'] = "Error creating user: " . $conn->error;
    }
    $stmt->close();

    header("Location: dashboard.php#create-user");
    exit;
}
?>
