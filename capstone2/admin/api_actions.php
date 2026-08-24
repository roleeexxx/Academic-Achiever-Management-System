<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';
require_once '../includes/mailer.php';

header('Content-Type: application/json');

/* ========================
   BULK MODE (POST JSON)
   ======================== */
$input = json_decode(file_get_contents("php://input"), true);
if (is_array($input)) {
  $action = $input['action'] ?? '';
  $ids    = $input['ids'] ?? [];
  if (!in_array($action, ['approve','reject','delete'], true) || empty($ids)) {
    echo json_encode(['success'=>false,'message'=>'Invalid bulk request']);
    exit;
  }

  $ids = array_map('intval', $ids);
  $successCount = 0;

  foreach ($ids as $slip_id) {
    if ($action === 'delete') {
      $stmt = $conn->prepare("UPDATE grade_slips SET is_deleted=1 WHERE slip_id=?");
      $stmt->bind_param("i", $slip_id);
      $stmt->execute();
      if ($stmt->affected_rows > 0) $successCount++;
      $stmt->close();
      continue;
    }

    $status = $action === 'approve' ? 'approved' : 'rejected';
    $stmt = $conn->prepare("UPDATE grade_slips SET status=? WHERE slip_id=?");
    $stmt->bind_param("si", $status, $slip_id);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    $stmt->close();
    if (!$ok) continue;

    // fetch slip + user (WITH department + course)
    $res = $conn->prepare("
      SELECT u.user_id, u.email, u.name,
             gs.gpa, gs.semester_id, gs.school_year,
             s.fullname, c.course_id, c.course_name,
             d.dept_id, d.dept_name,
             sem.semester_name
      FROM grade_slips gs
      JOIN users u ON gs.user_id = u.user_id
      LEFT JOIN students s ON u.user_id = s.user_id
      LEFT JOIN course c ON s.course_id = c.course_id
      LEFT JOIN department d ON c.dept_id = d.dept_id
      LEFT JOIN semester sem ON sem.semester_id = gs.semester_id
      WHERE gs.slip_id = ?
    ");
    $res->bind_param("i", $slip_id);
    $res->execute();
    $user = $res->get_result()->fetch_assoc();
    $res->close();
    if (!$user) continue;

    $user_id      = (int)$user['user_id'];
    $email        = $user['email'];
    $student_name = $user['fullname'] ?? $user['name'];
    $gpa          = (float)$user['gpa'];
    $course_id    = (int)$user['course_id'];
    $course       = $user['course_name'] ?? 'N/A';
    $dept_id      = isset($user['dept_id']) ? (int)$user['dept_id'] : null;
    $department   = $user['dept_name'] ?? 'N/A';
    $semester_id  = (int)$user['semester_id'];
    $semester     = $user['semester_name'] ?? 'Unknown';
    $school_year  = $user['school_year'];

    $recognition_type = ''; // define early for safe use in notifications

    if ($status === 'approved') {
      // check if recognition already exists
      $chk = $conn->prepare("SELECT COUNT(*) FROM recognition WHERE user_id=? AND semester_id=? AND school_year=?");
      $chk->bind_param("iis", $user_id, $semester_id, $school_year);
      $chk->execute();
      $chk->bind_result($exists);
      $chk->fetch();
      $chk->close();

      if ((int)$exists === 0) {
        // recognition type by GPA
        if ($gpa <= 1.50)       $recognition_type = "Academic Scholar";
        elseif ($gpa <= 1.75)   $recognition_type = "Dean's Lister";

        if ($recognition_type !== '') {
          $ins = $conn->prepare("
            INSERT INTO recognition
              (user_id, gpa, recognition_type, semester_id, school_year, course_id, dept_id, status, generated_at)
            VALUES (?,?,?,?,?,?,?, 'active', NOW())
          ");
          $ins->bind_param("idsisii", $user_id, $gpa, $recognition_type, $semester_id, $school_year, $course_id, $dept_id);
          $ins->execute();
          $ins->close();
        }
      }

      // Notification
      $notif_text = "Your grade slip has been approved.\n".
                    "GPA: $gpa\n".
                    "Semester: $semester\n".
                    "School Year: $school_year\n".
                    "Department: $department\n".
                    "Course: $course\n".
                    "Recognition: $recognition_type";
      add_notification($user_id, $notif_text);

      // Email
      $msg_text = "
        <div style='font-family: Arial, sans-serif; color: #000; font-size: 14px; line-height: 1.5;'>
          <p>Dear <strong>$student_name</strong>,</p>
          <p>Your grade slip has been <strong>approved</strong>.</p>
          <p>
            <strong>GPA:</strong> $gpa<br>
            <strong>Semester:</strong> $semester<br>
            <strong>School Year:</strong> $school_year<br>
            <strong>Department:</strong> $department<br>
            <strong>Course:</strong> $course<br>
            <strong>Recognition:</strong> $recognition_type
          </p>
          <p>Regards,<br><strong>Trimex Colleges Academic Achiever Management System</strong></p>
          <p style='font-size: 12px; color: #555;'>This is an automated message, please do not reply.</p>
        </div>";
      send_email($email, 'Grade Slip Approved', $msg_text, $student_name);

    } else {
      add_notification($user_id, "Your grade slip has been rejected.");

      $msg_text = "
        <div style='font-family: Arial, sans-serif; color: #000; font-size: 14px; line-height: 1.5;'>
          <p>Dear <strong>$student_name</strong>,</p>
          <p>We regret to inform you that your grade slip has been <strong>rejected</strong>.</p>
          <p>Regards,<br><strong>Trimex Colleges Academic Achiever Management System</strong></p>
          <p style='font-size: 12px; color: #555;'>This is an automated message, please do not reply.</p>
        </div>";
      send_email($email, 'Grade Slip Rejected', $msg_text, $student_name);
    }

    $successCount++;
  }

  echo json_encode(['success'=>true,'message'=>"Bulk $action completed for $successCount slips."]);
  exit;
}

/* ========================
   SINGLE MODE (GET)
   ======================== */
$slip_id = (int)($_GET['slip_id'] ?? 0);
$action  = $_GET['action'] ?? '';
if (!$slip_id || !in_array($action, ['approve','reject','delete'], true)) {
  echo json_encode(['success'=>false,'message'=>'Invalid single request']);
  exit;
}

if ($action === 'delete') {
  $stmt = $conn->prepare("UPDATE grade_slips SET is_deleted=1 WHERE slip_id=?");
  $stmt->bind_param("i", $slip_id);
  $stmt->execute();
  $ok = $stmt->affected_rows > 0;
  $stmt->close();
  echo json_encode(['success'=>$ok,'message'=>$ok?'Slip deleted.':'Delete failed.']);
  exit;
}

$status = $action === 'approve' ? 'approved' : 'rejected';
$stmt = $conn->prepare("UPDATE grade_slips SET status=? WHERE slip_id=?");
$stmt->bind_param("si", $status, $slip_id);
$stmt->execute();
$stmt->close();

// fetch slip + user (WITH department + course)
$res = $conn->prepare("
  SELECT u.user_id, u.email, u.name,
         gs.gpa, gs.semester_id, gs.school_year,
         s.fullname, c.course_id, c.course_name,
         d.dept_id, d.dept_name,
         sem.semester_name
  FROM grade_slips gs
  JOIN users u ON gs.user_id = u.user_id
  LEFT JOIN students s ON u.user_id = s.user_id
  LEFT JOIN course c ON s.course_id = c.course_id
  LEFT JOIN department d ON c.dept_id = d.dept_id
  LEFT JOIN semester sem ON sem.semester_id = gs.semester_id
  WHERE gs.slip_id = ?
");
$res->bind_param("i", $slip_id);
$res->execute();
$user = $res->get_result()->fetch_assoc();
$res->close();

if ($user) {
  $user_id      = (int)$user['user_id'];
  $email        = $user['email'];
  $student_name = $user['fullname'] ?? $user['name'];
  $gpa          = (float)$user['gpa'];
  $course_id    = (int)$user['course_id'];
  $course       = $user['course_name'] ?? 'N/A';
  $dept_id      = isset($user['dept_id']) ? (int)$user['dept_id'] : null;
  $department   = $user['dept_name'] ?? 'N/A';
  $semester_id  = (int)$user['semester_id'];
  $semester     = $user['semester_name'] ?? 'Unknown';
  $school_year  = $user['school_year'];

  $recognition_type = ''; // define early

  if ($status === 'approved') {
    // duplication check
    $chk = $conn->prepare("SELECT COUNT(*) FROM recognition WHERE user_id=? AND semester_id=? AND school_year=?");
    $chk->bind_param("iis", $user_id, $semester_id, $school_year);
    $chk->execute();
    $chk->bind_result($exists);
    $chk->fetch();
    $chk->close();

    if ((int)$exists > 0) {
      echo json_encode(['success'=>false,'message'=>'Already recognized for this semester and school year.']);
      exit;
    }

    if ($gpa <= 1.50)       $recognition_type = "Academic Scholar";
    elseif ($gpa <= 1.75)   $recognition_type = "Dean's Lister";

    if ($recognition_type !== '') {
      $ins = $conn->prepare("
        INSERT INTO recognition
          (user_id, gpa, recognition_type, semester_id, school_year, course_id, dept_id, status, generated_at)
        VALUES (?,?,?,?,?,?,?, 'active', NOW())
      ");
      $ins->bind_param("idsisii", $user_id, $gpa, $recognition_type, $semester_id, $school_year, $course_id, $dept_id);
      $ins->execute();
      $ins->close();
    }

    $notif_text = "Your grade slip has been approved.\n".
                  "GPA: $gpa\n".
                  "Semester: $semester\n".
                  "School Year: $school_year\n".
                  "Department: $department\n".
                  "Course: $course\n".
                  "Recognition: $recognition_type";
    add_notification($user_id, $notif_text);

    $msg_text = "
      <div style='font-family: Arial, sans-serif; color: #000; font-size: 14px; line-height: 1.5;'>
        <p>Dear <strong>$student_name</strong>,</p>
        <p>Your grade slip has been <strong>approved</strong>.</p>
        <p>
          <strong>GPA:</strong> $gpa<br>
          <strong>Semester:</strong> $semester<br>
          <strong>School Year:</strong> $school_year<br>
          <strong>Department:</strong> $department<br>
          <strong>Course:</strong> $course<br>
          <strong>Recognition:</strong> $recognition_type
        </p>
        <p>Regards,<br><strong>Trimex Colleges Academic Achiever Management System</strong></p>
        <p style='font-size: 12px; color: #555;'>This is an automated message, please do not reply.</p>
      </div>";
    send_email($email, 'Grade Slip Approved', $msg_text, $student_name);

    echo json_encode(['success'=>true,'message'=>'Slip approved and recognition processed.']);
    exit;

  } else {
    add_notification($user_id, "Your grade slip has been rejected.");

    $msg_text = "
      <div style='font-family: Arial, sans-serif; color: #000; font-size: 14px; line-height: 1.5;'>
        <p>Dear <strong>$student_name</strong>,</p>
        <p>We regret to inform you that your grade slip has been <strong>rejected</strong>.</p>
        <p>Regards,<br><strong>Trimex Colleges Academic Achiever Management System</strong></p>
        <p style='font-size: 12px; color: #555;'>This is an automated message, please do not reply.</p>
      </div>";
    send_email($email, 'Grade Slip Rejected', $msg_text, $student_name);

    echo json_encode(['success'=>true,'message'=>'Slip rejected successfully.']);
    exit;
  }
}

echo json_encode(['success'=>false,'message'=>"Slip $status but user not found."]);
