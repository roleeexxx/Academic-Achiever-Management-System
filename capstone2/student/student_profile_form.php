<?php
require_once '../includes/auth.php';
require_role('student');
require_once '../includes/db_connect.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

$user_id = $_SESSION['user_id'];

// Check if student info exists
$check = $conn->query("SELECT * FROM students WHERE user_id = $user_id");
if (!$check) {
    die("SQL Error on SELECT students: " . $conn->error);
}
$has_info = $check->num_rows > 0;

// Fetch course list from database
$courses = $conn->query("SELECT course_id, course_name FROM course ORDER BY course_name ASC");
if (!$courses) {
    die("SQL Error on SELECT course: " . $conn->error);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$has_info) {
    $fullname = $_POST['fullname'];
    $course_id = $_POST['course']; // course_id from dropdown
    $birthday = $_POST['birthday'];
    $gender = $_POST['gender'];
    $age = date_diff(date_create($birthday), date_create('today'))->y;

    // Use correct column names
    $stmt = $conn->prepare("INSERT INTO students (`user_id`, `fullname`, `course_id`, `birthday`, `gender`, `age`) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        die("SQL Prepare Error: " . $conn->error);
    }

    if (!$stmt->bind_param("isissi", $user_id, $fullname, $course_id, $birthday, $gender, $age)) {
        die("Bind Param Error: " . $stmt->error);
    }

    if (!$stmt->execute()) {
        die("Execute Error: " . $stmt->error);
    }

    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Complete Your Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow-sm">
        <div class="card-header bg-danger text-white">
            <h4 class="mb-0">Student Basic Information</h4>
        </div>
        <div class="card-body">
            <?php if ($has_info): ?>
                <div class="alert alert-success">
                    You have already submitted your profile information.
                    <a href="dashboard.php" class="btn btn-sm btn-primary ml-2">Go to Dashboard</a>
                </div>
            <?php else: ?>
                <form method="post" class="filter-form">
                    <div class="row align-items-end g-2">

                        <!-- Full Name -->
                        <div class="col-md-4">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="fullname" class="form-control" required>
                        </div>

                        <!-- Course -->
                        <div class="col-md-3">
                            <label class="form-label">Course</label>
                            <select name="course" class="form-control" required>
                                <option value="">-- Select Course --</option>
                                <?php while ($row = $courses->fetch_assoc()): ?>
                                    <option value="<?= htmlspecialchars($row['course_id']) ?>">
                                        <?= htmlspecialchars($row['course_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <!-- Birthday -->
                        <div class="col-md-2">
                            <label class="form-label">Birthday</label>
                            <input type="date" name="birthday" class="form-control" required>
                        </div>

                        <!-- Gender -->
                        <div class="col-md-2">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-control" required>
                                <option value="">--Select--</option>
                                <option>Male</option>
                                <option>Female</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <!-- Submit Button -->
                        <div class="col-md-1 d-flex">
                            <button type="submit" class="btn btn-primary w-100">Save</button>
                        </div>

                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
