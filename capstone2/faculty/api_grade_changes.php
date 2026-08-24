<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
  echo json_encode([]);
  exit;
}

$uid   = $_SESSION['user_id'];
$role  = $_SESSION['role'] ?? '';

$action = $_GET['action'] ?? '';

// Faculty: list only their own requests
if ($action === 'list_mine' && $role === 'faculty') {
  $sql = "SELECT r.request_id, r.slip_id, r.new_gpa, r.reason, r.status, r.requested_at,
                 s.fullname AS student_name
          FROM grade_change_requests r
          JOIN grade_slips gs ON gs.slip_id = r.slip_id
          JOIN students s ON s.user_id = gs.user_id
          WHERE r.requested_by = ?
          ORDER BY r.requested_at DESC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $uid);
  $stmt->execute();
  $result = $stmt->get_result();
  $rows = [];
  while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
  }
  echo json_encode($rows);
  exit;
}

// Faculty submitting a new grade change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'faculty') {
  $slipId = (int)($_POST['slip_id'] ?? 0);
  $newGpa = (float)($_POST['new_gpa'] ?? 0);
  $reason = trim($_POST['reason'] ?? '');

  if ($slipId <= 0 || $newGpa < 1.00 || $newGpa > 5.00 || $reason === '') {
    echo json_encode(['success'=>false, 'message'=>'Invalid input']);
    exit;
  }

  $stmt = $conn->prepare("
    INSERT INTO grade_change_requests (slip_id, new_gpa, reason, requested_by, status, requested_at)
    VALUES (?, ?, ?, ?, 'pending', NOW())
  ");
  $stmt->bind_param('idsi', $slipId, $newGpa, $reason, $uid);
  if ($stmt->execute()) {
    echo json_encode(['success'=>true, 'message'=>'Request submitted for admin approval']);
  } else {
    echo json_encode(['success'=>false, 'message'=>'Database error']);
  }
  $stmt->close();
  exit;
}

// Default
echo json_encode([]);
