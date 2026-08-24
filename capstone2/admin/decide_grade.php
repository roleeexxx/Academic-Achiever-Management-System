<?php
session_start();
require_once '../includes/db_connect.php';
if ($_SESSION['role'] !== 'admin') { exit('unauthorized'); }

$id = (int)($_POST['id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$adminId = $_SESSION['user_id'];

if ($id <= 0 || !in_array($decision, ['approve','reject'])) exit('invalid');

$status = $decision === 'approve' ? 'approved' : 'rejected';

// Fetch slip + new GPA
$stmt = $conn->prepare("SELECT slip_id, new_gpa FROM grade_change_requests WHERE request_id=? AND status='pending'");
$stmt->bind_param('i',$id);
$stmt->execute();
$stmt->bind_result($slipId,$newGpa);
if(!$stmt->fetch()){ 
    $_SESSION['error'] = "Request not found or already processed.";
    header("Location: dashboard.php");
    exit;
}
$stmt->close();

// Update grade_change_requests
$stmt = $conn->prepare("UPDATE grade_change_requests SET status=?, reviewer_id=?, reviewed_at=NOW() WHERE request_id=?");
$stmt->bind_param('sii',$status,$adminId,$id);
$stmt->execute();
$stmt->close();

if ($status === 'approved') {
  // 1. Update grade_slips GPA
  $stmt = $conn->prepare("UPDATE grade_slips SET gpa=? WHERE slip_id=?");
  $stmt->bind_param('di', $newGpa, $slipId);
  $stmt->execute();
  $stmt->close();

  $sql = "SELECT 
          gs.user_id, gs.gpa, gs.semester_id, gs.school_year,
          s.fullname, c.course_id, c.course_name, u.email, u.name, sem.semester_name
        FROM grade_slips gs
        JOIN users u ON gs.user_id = u.user_id
        LEFT JOIN students s ON s.user_id = gs.user_id
        LEFT JOIN course c ON s.course_id = c.course_id
        LEFT JOIN semester sem ON sem.semester_id = gs.semester_id
        WHERE gs.slip_id=?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL error (fetch slip+user): " . $conn->error);
}
$stmt->bind_param("i", $slipId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();


  if ($user) {
    $user_id   = $user['user_id'];
    $gpa       = floatval($user['gpa']);
    $semester  = $user['semester'];
    $semId     = $user['semester_id'];
    $school_year = $user['school_year'];

    // 3. Decide recognition type
    $recognition_type = '';
    if ($gpa <= 1.50) {
      $recognition_type = "Academic Scholar";
    } elseif ($gpa <= 1.75) {
      $recognition_type = "Dean's Lister";
    }

    // 4. Update recognition only (no insert)
   if (!empty($recognition_type)) {
  $stmt = $conn->prepare("UPDATE recognition 
                            SET gpa=?, recognition_type=?, status='active', generated_at=NOW()
                          WHERE user_id=? AND semester_id=? AND school_year=?");
    if (!$stmt) {
        die("SQL error (update recognition): " . $conn->error);
    }
    $stmt->bind_param("dsiis", $gpa, $recognition_type, $user_id, $semId, $school_year);
    $stmt->execute();
    $stmt->close();
  }

  }
}



header("Location: dashboard.php");
exit;
