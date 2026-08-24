<?php
require_once '../includes/db_connect.php';
if ($_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }

$res = $conn->query("
  SELECT r.request_id, r.slip_id, r.new_gpa, r.reason, r.requested_at,
         u.name AS faculty_name, gs.gpa AS current_gpa, s.fullname AS student_name
  FROM grade_change_requests r
  JOIN users u ON u.user_id = r.requested_by
  JOIN grade_slips gs ON gs.slip_id = r.slip_id
  JOIN students s ON s.user_id = gs.user_id
  WHERE r.status='pending'
");
?>
<div class="table-responsive">
<table class="table table-striped">
  <thead>
    <tr>
      <th>Student</th>
      <th>Slip</th>
      <th>Current GPA</th>
      <th>Requested GPA</th>
      <th>Requested by</th>
      <th>Reason</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
  <?php if ($res->num_rows === 0): ?>
    <tr>
      <td colspan="7" class="text-center text-muted">No pending grade change requests.</td>
    </tr>
  <?php else: ?>
    <?php while($row = $res->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($row['student_name']) ?></td>
        <td><?= htmlspecialchars($row['slip_id']) ?></td>
        <td><?= htmlspecialchars($row['current_gpa']) ?></td>
        <td><?= htmlspecialchars($row['new_gpa']) ?></td>
        <td><?= htmlspecialchars($row['faculty_name']) ?></td>
        <td><?= htmlspecialchars($row['reason']) ?></td>
        <td>
          <form method="post" action="decide_grade.php" style="display:inline">
            <input type="hidden" name="id" value="<?= $row['request_id'] ?>">
            <input type="hidden" name="decision" value="approve">
            <button class="btn btn-success btn-sm">Approve</button>
          </form>
          <form method="post" action="decide_grade.php" style="display:inline">
            <input type="hidden" name="id" value="<?= $row['request_id'] ?>">
            <input type="hidden" name="decision" value="reject">
            <button class="btn btn-danger btn-sm">Reject</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
  <?php endif; ?>
  </tbody>
</table>
</div>


