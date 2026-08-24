<?php
session_start();
require_once '../includes/db_connect.php';

if ($_SESSION['role'] !== 'faculty') { 
  http_response_code(403);
  exit('unauthorized');
}

$slipId = (int)($_POST['slip_id'] ?? 0);
$newGpa = (float)($_POST['gpa'] ?? 0);
$facultyId = $_SESSION['user_id'];

if ($slipId <= 0 || $newGpa < 1 || $newGpa > 5) {
  exit('invalid');
}

// Insert a pending grade change request
$stmt = $conn->prepare("
  INSERT INTO grade_change_requests (slip_id, new_gpa, reason, requested_by, status, requested_at)
  VALUES (?, ?, 'Faculty update', ?, 'pending', NOW())
");
$stmt->bind_param('idi', $slipId, $newGpa, $facultyId);
if ($stmt->execute()) {
  echo 'success';  // JS expects this
} else {
  echo 'error';
}
$stmt->close();
