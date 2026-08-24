<?php
require_once '../includes/auth.php';
require_role('student');
require_once '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$msg = '';
$msg_type = 'success'; // default


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['grade_slip'])) {
    // Always read POST safely
    $gpa         = isset($_POST['gpa']) ? floatval($_POST['gpa']) : null;
    $semester    = trim($_POST['semester'] ?? '');
    $school_year = trim($_POST['school_year'] ?? '');

    // Server-side required field checks
    if ($gpa === null || $semester === '' || $school_year === '') {
        $msg = 'Please complete GPA, Semester, and School Year.';
        $msg_type = 'danger';
    } elseif (!preg_match('/^\d{4}-\d{4}$/', $school_year)) {
        $msg = 'Invalid school year format. Use YYYY-YYYY.';
        $msg_type = 'danger';
    } else {
        // Proceed with file validation & upload
        $file    = $_FILES['grade_slip'];
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed, true) && $file['size'] < 5 * 1024 * 1024) {
            $filename    = uniqid('slip_') . '.' . $ext;
            $target_path = 'uploads/' . $filename;
            $full_path   = '../' . $target_path;

            @mkdir(dirname($full_path), 0775, true);

            if (move_uploaded_file($file['tmp_name'], $full_path)) {
                // Look up semester_id safely
                $semester_stmt = $conn->prepare("SELECT semester_id FROM semester WHERE semester_name = ?");
                $semester_stmt->bind_param("s", $semester);
                $semester_stmt->execute();
                $semester_data = $semester_stmt->get_result()->fetch_assoc();
                $semester_stmt->close();

                if (!$semester_data) {
                    $msg = 'Invalid semester selected.';
                    $msg_type = 'danger';
                } else {
                    $semester_id = (int)$semester_data['semester_id'];

                    // 🔍 Duplicate check with status
                    $check = $conn->prepare("
                        SELECT slip_id, status, file_path 
                        FROM grade_slips
                        WHERE user_id = ? AND semester_id = ? AND school_year = ?
                          AND IFNULL(is_deleted,0) = 0
                        ORDER BY upload_date DESC
                        LIMIT 1
                    ");
                    $check->bind_param("iis", $user_id, $semester_id, $school_year);
                    $check->execute();
                    $dup = $check->get_result()->fetch_assoc();
                    $check->close();

                    if ($dup) {
                        if ($dup['status'] === 'approved') {
                            // 🔒 Already approved → block new submission
                            unlink($full_path);
                            $msg = "You already have an <strong>approved</strong> grade slip for <strong>$semester</strong>, <strong>$school_year</strong>. Uploading another is not allowed.";
                            $msg_type = 'danger';

                        } elseif ($dup['status'] === 'pending') {
                            // 🕒 Still pending → block until admin reviews
                            unlink($full_path);
                            $msg = "You already submitted a grade slip for <strong>$semester</strong>, <strong>$school_year</strong>. Please wait for admin review.";
                            $msg_type = 'danger';

                        } elseif ($dup['status'] === 'rejected') {
                            // 🗑 Delete old rejected file if it exists
                            $oldFilePath = '../' . $dup['file_path'];
                            if (is_file($oldFilePath)) {
                                unlink($oldFilePath);
                            }

                            // Mark old rejected slip as deleted
                            $upd = $conn->prepare("UPDATE grade_slips SET is_deleted = 1 WHERE slip_id = ?");
                            $upd->bind_param("i", $dup['slip_id']);
                            $upd->execute();
                            $upd->close();

                            // ✅ Insert new slip
                            $sql = "INSERT INTO grade_slips
                                    (user_id, file_path, gpa, semester_id, school_year, status)
                                    VALUES (?, ?, ?, ?, ?, 'pending')";
                            $stmt = $conn->prepare($sql);
                            if ($stmt) {
                                $stmt->bind_param('isdis', $user_id, $target_path, $gpa, $semester_id, $school_year);
                                $stmt->execute();
                                $stmt->close();
                                $msg = 'Your previous slip was rejected. New grade slip submitted successfully! <a href="/capstone2/' . htmlspecialchars($target_path) . '" target="_blank">View file</a>';
                                $msg_type = 'success';
                            } else {
                                unlink($full_path);
                                $msg = 'Database error: ' . $conn->error;
                                $msg_type = 'danger';
                            }
                        }

                    } else {
                        // ✅ No duplicate → insert new slip
                        $sql = "INSERT INTO grade_slips
                                (user_id, file_path, gpa, semester_id, school_year, status)
                                VALUES (?, ?, ?, ?, ?, 'pending')";
                        $stmt = $conn->prepare($sql);
                        if ($stmt) {
                            $stmt->bind_param('isdis', $user_id, $target_path, $gpa, $semester_id, $school_year);
                            $stmt->execute();
                            $stmt->close();
                            $msg = 'Grade slip submitted successfully! <a href="/capstone2/' . htmlspecialchars($target_path) . '" target="_blank">View file</a>';
                            $msg_type = 'success';
                        } else {
                            unlink($full_path);
                            $msg = 'Database error: ' . $conn->error;
                            $msg_type = 'danger';
                        }
                    }
                }
            } else {
                $msg = 'Error uploading file.';
                $msg_type = 'danger';
            }
        } else {
            $msg = 'Invalid file type or size (max 5MB).';
            $msg_type = 'danger';
        }
    }
}

// Securely fetch submitted slips with semester name
$stmt = $conn->prepare("
    SELECT gs.slip_id, gs.file_path, gs.gpa, gs.semester_id, gs.school_year,
           gs.status, gs.upload_date, s.semester_name
    FROM grade_slips gs
    LEFT JOIN semester s ON gs.semester_id = s.semester_id
    WHERE gs.user_id = ? AND IFNULL(gs.is_deleted, 0) = 0
    ORDER BY gs.upload_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$slips = $stmt->get_result();
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Grade Slip</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body class="bg-light">
<div class="container mt-5">

    <?php if ($msg): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
    <?php endif; ?>


    <form method="post" enctype="multipart/form-data" class="p-4 bg-white rounded shadow-sm mb-4">
        <div class="form-group">
            <label for="grade_slip">Select Grade Slip File (PDF, JPG, PNG):</label>
            <input type="file" name="grade_slip" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png" id="grade_slip" required>
        </div>
        <div class="form-group">
            <label for="gpa">Computed GPA:</label>
            <input type="number" name="gpa" step="0.01" min="1.00" max="5.00" class="form-control" placeholder="e.g. 1.75" required>
            <small class="form-text text-muted">Minimum GPA for Academic Scholar: ≤ 1.50, Dean's List: ≤ 1.75</small>
        </div>
        <div class="form-group">
            <label for="semester">Semester:</label>
            <select name="semester" class="form-control" required>
                <option value="">-- Select Semester --</option>
                <?php
                $sem_res = $conn->query("SELECT semester_name FROM semester ORDER BY semester_id ASC");
                while ($sem = $sem_res->fetch_assoc()):
                ?>
                <option value="<?= htmlspecialchars($sem['semester_name']) ?>">
                    <?= htmlspecialchars($sem['semester_name']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="school_year">School Year:</label>
            <input type="text" name="school_year" class="form-control" placeholder="e.g. 2024-2025" required>
        </div>
        <button type="submit" class="btn-approve">Upload Slip</button>
    </form>

    <!-- Preview container for file -->
    <div class="preview-container" id="filePreview"></div>

    <h4 class="mb-3">Your Submitted Slips</h4>
    <table class="table table-bordered table-striped table-hover bg-white">
        <thead>
            <tr>
                <th>Slip</th>
                <th>GPA</th>
                <th>Semester</th>
                <th>School Year</th>
                <th>Status</th>
                <th>Date Uploaded</th>
            </tr>
        </thead>
       <tbody>
<?php if ($slips->num_rows === 0): ?>
    <tr>
        <td colspan="6" class="text-muted text-center">No grade slips yet.</td>
    </tr>
<?php else: ?>
    <?php while ($row = $slips->fetch_assoc()): ?>
        <?php
          $status = $row['status'] ?: 'pending'; // normalize empty -> pending
          $badge  = $status === 'approved' ? 'success' : ($status === 'rejected' ? 'danger' : 'secondary');
        ?>
        <tr>
            <td>
                <a href="/capstone2/<?= htmlspecialchars($row['file_path']) ?>" target="_blank">View</a>
            </td>
            <td><?= $row['gpa'] !== null ? number_format((float)$row['gpa'], 2) : '<span class="text-muted">—</span>' ?></td>
            <td><?= htmlspecialchars($row['semester_name'] ?? 'Unknown') ?></td>
            <td><?= htmlspecialchars($row['school_year'] ?? '') ?></td>
            <td>
                <span class="badge badge-<?= $badge ?>">
                    <?= ucfirst($status) ?>
                </span>
            </td>
            <td><?= htmlspecialchars(date('Y-m-d', strtotime($row['upload_date']))) ?></td>
        </tr>
    <?php endwhile; ?>
<?php endif; ?>
</tbody>

    </table>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/student_js/upload_slip.js"></script>

</body>
</html>
