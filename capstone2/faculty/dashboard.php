<?php
require_once '../includes/auth.php';
require_role('faculty');
require_once '../includes/db_connect.php';

// Faculty ID
$faculty_id = $_SESSION['user_id'] ?? 0;

// Stats
$total_students = $conn->query("SELECT COUNT(*) FROM students")->fetch_row()[0];
$pending_slips  = $conn->query("SELECT COUNT(*) FROM grade_slips WHERE status='pending'")->fetch_row()[0];
$active_recogs  = $conn->query("SELECT COUNT(*) FROM recognition WHERE status='active'")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Faculty Dashboard - Trimex Colleges</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- CSS -->
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/sidebar.css">

  <!-- Bootstrap -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
<div class="layout has-sidebar fixed-sidebar fixed-header">

  <!-- ✅ Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-layout">

      <!-- Sidebar Header -->
      <div class="sidebar-header">
        <!-- Toggle Button -->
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
            <li class="menu-item">
              <a href="#overview"><span class="menu-icon"><i class="fas fa-home"></i></span><span class="menu-title">Overview</span></a>
            </li>
            <li class="menu-item">
              <a href="#generate-reports"><span class="menu-icon"><i class="fas fa-file-alt"></i></span><span class="menu-title">Generate Reports</span></a>
            </li>
            <li class="menu-item">
              <a href="#update-grades"><span class="menu-icon"><i class="fas fa-edit"></i></span><span class="menu-title">Update Grades</span></a>
            </li>
            <li class="menu-item">
              <a href="#account-settings"><span class="menu-icon"><i class="fas fa-user-cog"></i></span><span class="menu-title">Account Settings</span></a>
            </li>
            <li class="menu-item">
              <a href="../logout.php"><span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span><span class="menu-title">Logout</span></a>
            </li>
          </ul>
        </nav>
      </div>

      <!-- Footer -->
      <div class="sidebar-footer">
        <div class="footer-box">
          <img src="../assets/images/trimex_logo.png" class="react-logo" alt="logo">
          <a href="#">Trimex Colleges</a>
          <span>Faculty Dashboard</span>
        </div>
      </div>
    </div>
  </aside>

  <!-- ✅ Mobile Overlay -->
  <div id="overlay" class="overlay"></div>

  <!-- ✅ Main Content -->
  <main class="main-content">
    <!-- Overview -->
    <section id="overview">
      <h2>Overview</h2>
      <p>Welcome, <b><?= htmlspecialchars($_SESSION['name'] ?? 'Faculty'); ?></b>!</p>
      <div class="stats-grid">
        <div class="stat-box"><h3><?= $total_students; ?></h3><p>Students</p></div>
        <div class="stat-box"><h3><?= $pending_slips; ?></h3><p>Pending Slips</p></div>
        <div class="stat-box"><h3><?= $active_recogs; ?></h3><p>Active Recognitions</p></div>
      </div>
    </section>

    <!-- Reports -->
    <section id="generate-reports">
      <h2>Generate Reports</h2>
      <?php include 'generate_reports.php'; ?>
    </section>

    <!-- Update Grades -->
    <section id="update-grades">
      <h2>Update Grades</h2>
      <?php include 'update_grades.php'; ?>
    </section>

    <!-- Account Settings -->
    <section id="account-settings">
      <h2>Account Settings</h2>
      <a href="../update_password.php">Change Password</a>
    </section>
  </main>
</div>

<?php include '../partials/modals.php'; ?>

<!-- 🔹 Loading Overlay -->
<div id="loadingOverlay">
  <div class="loader"></div>
  <p>Processing, please wait...</p>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sidebar.js"></script>
</body>
</html>
