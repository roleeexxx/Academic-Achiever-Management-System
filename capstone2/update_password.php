<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

if (!is_logged_in()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];   // student | faculty | admin
$name    = $_SESSION['name'];   // or fullname if you set it

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';

    // Fetch current hashed password
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($hashedPassword);
    $stmt->fetch();
    $stmt->close();

    if ($hashedPassword && password_verify($current, $hashedPassword)) {
        // Hash new password
        $newHash = password_hash($new, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param("si", $newHash, $user_id);
        if ($stmt->execute()) {
            $msg = "✅ Password updated successfully!";
        } else {
            $msg = "❌ Error updating password.";
        }
        $stmt->close();
    } else {
        $msg = "❌ Current password is incorrect.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Update Password</title>

  <!-- CSS -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/sidebar.css">

  <!-- Bootstrap -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
<div class="layout has-sidebar fixed-sidebar fixed-header">


  <aside class="sidebar">
    <div class="sidebar-layout">

      <!-- Sidebar Header -->
      <div class="sidebar-header">
        <input id="toggleChecker" type="checkbox">
        <label id="togglerLable" for="toggleChecker">
          <div class="checkboxtoggler">
            <div class="line-1"></div>
            <div class="line-2"></div>
            <div class="line-3"></div>
          </div>
        </label>
      </div>

      <!-- Sidebar Menu -->
      <div class="sidebar-content">
        <nav class="menu">
          <ul>
            <?php if ($role === 'admin'): ?>
              <li class="menu-item"><a href="admin/dashboard.php"><span class="menu-icon"><i class="fas fa-home"></i></span><span class="menu-title">Dashboard</span></a></li>
            <?php elseif ($role === 'faculty'): ?>
              <li class="menu-item"><a href="faculty/dashboard.php"><span class="menu-icon"><i class="fas fa-home"></i></span><span class="menu-title">Dashboard</span></a></li>
            <?php else: ?>
              <li class="menu-item"><a href="student/dashboard.php"><span class="menu-icon"><i class="fas fa-home"></i></span><span class="menu-title">Dashboard</span></a></li>
            <?php endif; ?>

            <li class="menu-item active"><a href="update_password.php"><span class="menu-icon"><i class="fas fa-key"></i></span><span class="menu-title">Update Password</span></a></li>
            <li class="menu-item"><a href="logout.php"><span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span><span class="menu-title">Logout</span></a></li>
          </ul>
        </nav>
      </div>

      <!-- Sidebar Footer -->
      <div class="sidebar-footer">
        <div class="footer-box">
          <img src="assets/images/trimex_logo.png" class="react-logo" alt="logo">
          <a href="#">Trimex Colleges</a>
          <span><?= ucfirst($role) ?> Portal</span>
        </div>
      </div>

    </div>
  </aside>

  <!-- ✅ Overlay (for mobile) -->
  <div id="overlay" class="overlay"></div>

  <!-- ✅ Main Content -->
  <main class="main-content">
    <div class="container py-5">
      <div class="card shadow-sm p-4 mx-auto" style="max-width: 500px;">
        <h2 class="text-center mb-4">Update Password</h2>

        <?php if ($msg): ?>
          <div class="alert <?= strpos($msg, '✅') !== false ? 'alert-success' : 'alert-danger' ?>">
            <?= htmlspecialchars($msg) ?>
          </div>
        <?php endif; ?>

        <form method="post">
          <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" class="form-control" required>
          </div>
          <div class="text-center">
            <button type="submit" class="btn btn-danger">Update Password</button>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/sidebar.js"></script>
</body>
</html>
