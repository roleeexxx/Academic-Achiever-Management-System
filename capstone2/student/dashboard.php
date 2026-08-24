<?php
require_once '../includes/auth.php';
require_role('student');
require_once '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];

// Ensure student has a profile
$check = $conn->prepare("SELECT 1 FROM students WHERE user_id = ?");
$check->bind_param("i", $user_id);
$check->execute();
$checkRes = $check->get_result();
if ($checkRes->num_rows === 0) {
    header("Location: student_profile_form.php");
    exit;
}

// Get latest recognition record
$sql = "
    SELECT 
        r.gpa,
        r.recognition_type,
        r.school_year,
        r.status,
        r.generated_at,
        s.semester_name,
        st.fullname
    FROM recognition r
    LEFT JOIN semester s ON r.semester_id = s.semester_id
    LEFT JOIN students st ON r.user_id = st.user_id
    WHERE r.user_id = ?
    ORDER BY r.generated_at DESC
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recog = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Portal - Trimex Colleges</title>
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
              <a href="#upload-grades"><span class="menu-icon"><i class="fas fa-upload"></i></span><span class="menu-title">Upload Grade Slip</span></a>
            </li>
            <li class="menu-item">
              <a href="#status"><span class="menu-icon"><i class="fas fa-award"></i></span><span class="menu-title">Recognition Status</span></a>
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
          <span>Student Portal</span>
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
      <p>Welcome, <b><?= htmlspecialchars($recog['fullname'] ?? $_SESSION['name']); ?></b>!</p>
    </section>

    <!-- Upload Grades -->
    <section id="upload-grades">
      <h2>Upload Grade Slip</h2>
      <?php include 'upload_slip.php'; ?>
    </section>

    <!-- Recognition Status -->
    <section id="status">
      <h2>Recognition Status</h2>
      <?php if ($recog): ?>
        <table class="table table-striped table-bordered table-hover">
          <thead>
            <tr>
              <th>Semester</th>
              <th>School Year</th>
              <th>GPA</th>
              <th>Recognition</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><?= htmlspecialchars($recog['semester_name'] ?? 'Unknown') ?></td>
              <td><?= htmlspecialchars($recog['school_year'] ?? '') ?></td>
              <td><?= htmlspecialchars(number_format((float)$recog['gpa'], 2)) ?></td>
              <td><?= htmlspecialchars($recog['recognition_type'] ?? 'None') ?></td>
              <td><?= htmlspecialchars(ucfirst($recog['status'] ?? '—')) ?></td>
            </tr>
          </tbody>
        </table>
      <?php else: ?>
        <div class="alert alert-warning">
          No recognition records found. Please upload your grade slip first.
        </div>
      <?php endif; ?>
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
