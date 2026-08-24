<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';
require_once '../includes/mailer.php';

/* 🔹 Summary Counts */
$total_slips    = $conn->query("SELECT COUNT(*) AS c FROM grade_slips WHERE is_deleted=0")->fetch_assoc()['c'];
$pending_slips  = $conn->query("SELECT COUNT(*) AS c FROM grade_slips WHERE is_deleted=0 AND status='pending'")->fetch_assoc()['c'];
$approved_slips = $conn->query("SELECT COUNT(*) AS c FROM grade_slips WHERE is_deleted=0 AND status='approved'")->fetch_assoc()['c'];
$rejected_slips = $conn->query("SELECT COUNT(*) AS c FROM grade_slips WHERE is_deleted=0 AND status='rejected'")->fetch_assoc()['c'];

/* 🔹 Filtering + Pagination */
$where = "gs.is_deleted=0";
$params = [];
$types  = "";

if (!empty($_GET['status'])) {
    $where .= " AND gs.status=?";
    $params[] = $_GET['status'];
    $types   .= "s";
}
if (!empty($_GET['q'])) {
    $where .= " AND (u.name LIKE CONCAT('%',?,'%') OR s.fullname LIKE CONCAT('%',?,'%'))";
    $params[] = $_GET['q'];
    $params[] = $_GET['q'];
    $types   .= "ss";
}
if (isset($_GET['action'], $_GET['slip_id'])) {
    $slip_id = (int) $_GET['slip_id'];
    $action  = $_GET['action'];

}


$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$sql = "SELECT gs.*, COALESCE(s.fullname, u.name) AS student_name
        FROM grade_slips gs
        JOIN users u ON gs.user_id = u.user_id
        LEFT JOIN students s ON s.user_id = u.user_id
        WHERE $where
        ORDER BY gs.upload_date DESC
        LIMIT $perPage OFFSET $offset";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$slips = $stmt->get_result();
?>

<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1.0">


<!-- 🔹 Summary Cards -->
<div class="row text-center mb-3">
  <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
    <h4 class="mb-0 text-primary"><?= $total_slips ?></h4><small>Total Slips</small>
  </div></div></div>
  <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
    <h4 class="mb-0 text-warning"><?= $pending_slips ?></h4><small>Pending</small>
  </div></div></div>
  <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
    <h4 class="mb-0 text-success"><?= $approved_slips ?></h4><small>Approved</small>
  </div></div></div>
  <div class="col-md-3"><div class="card shadow-sm"><div class="card-body">
    <h4 class="mb-0 text-danger"><?= $rejected_slips ?></h4><small>Rejected</small>
  </div></div></div>
</div>

<!-- 🔹 Filters -->
<form class="form-inline mb-3" method="get">
  <input type="text" name="q" class="form-control mr-2" placeholder="Search student…" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
  <select name="status" class="form-control mr-2">
    <option value="">All Status</option>
    <option value="pending"   <?= ($_GET['status'] ?? '')==='pending'?'selected':'' ?>>Pending</option>
    <option value="approved"  <?= ($_GET['status'] ?? '')==='approved'?'selected':'' ?>>Approved</option>
    <option value="rejected"  <?= ($_GET['status'] ?? '')==='rejected'?'selected':'' ?>>Rejected</option>
  </select>
  <button type="submit" class="btn btn-danger">Filter</button>
</form>

<!-- 🔹 Table -->
<div class="table-responsive">
  <table>
  <thead class="thead-dark">
    <tr>
      <th>Student</th>
      <th>File</th>
      <th>Date</th>
      <th>Status</th>
      <th>Action</th>
      <th>GPA</th>
      <th>
  <label class="checkbox-container">
    <input type="checkbox" id="selectAll">
    <span class="checkmark"></span>
  </label>
</th>

    </tr>
  </thead>
  <tbody>
    <?php if ($slips->num_rows === 0): ?>
      <tr>
        <td colspan="7" class="text-center text-muted">No grade slips found.</td>
      </tr>
    <?php else: ?>
      <?php while($row = $slips->fetch_assoc()): ?>
        <tr class="<?= $row['status']==='pending' ? 'table-warning' : '' ?>">
          <td><?= htmlspecialchars($row['student_name']) ?></td>
          <td>
            <button type="button" class="btn btn-sm btn-view view-file" 
              data-file="/capstone2/<?= htmlspecialchars($row['file_path']) ?>" 
              data-gpa="<?= htmlspecialchars($row['gpa']) ?>">
              View
            </button>
          </td>
          <td><?= htmlspecialchars($row['upload_date']) ?></td>
          <td>
            <span class="badge badge-<?= $row['status'] === 'approved' ? 'success' : ($row['status'] === 'rejected' ? 'danger' : 'secondary') ?>">
              <?= ucfirst($row['status']) ?>
            </span>
          </td>
         <td>
            <?php if ($row['status'] === 'pending'): ?>
              <button class="btn btn-approve btn-sm single-action" data-id="<?= (int)$row['slip_id'] ?>" data-action="approve">Approve</button>
              <button class="btn btn-reject btn-sm single-action" data-id="<?= (int)$row['slip_id'] ?>" data-action="reject">Reject</button>
            <?php endif; ?>
            <button class="btn btn-delete btn-sm single-action" data-id="<?= (int)$row['slip_id'] ?>" data-action="delete">Delete</button>
        </td>

          <td>
            <span id="gpa-<?= $row['slip_id'] ?>"><?= htmlspecialchars($row['gpa']) ?></span>
            <button type="button" class="btn btn-edit btn-sm btn-edit-gpa" 
              data-slip-id="<?= $row['slip_id'] ?>" 
              data-current-gpa="<?= $row['gpa'] ?>">
              Edit
            </button>
          </td>
          <td>
        <label class="checkbox-container">
          <input type="checkbox" class="selectRow" value="<?= $row['slip_id'] ?>">
          <span class="checkmark"></span>
        </label>
      </td>

        </tr>
      <?php endwhile; ?>
    <?php endif; ?>
  </tbody>
</table>
<div class="mb-3">
  <button type="button" class="btn btn-approve btn-sm" id="bulkApprove">Approve all</button>
  <button type="button" class="btn btn-reject btn-sm" id="bulkReject">Reject all</button>
  <button type="button" class="btn btn-delete btn-sm" id="bulkDelete">Delete all</button>
</div>


</div>

<!-- 🔹 Pagination -->
<nav aria-label="Page navigation">
  <ul class="pagination justify-content-center">
    <li class="page-item <?= $page<=1?'disabled':'' ?>">
      <a class="page-link" href="?page=<?= $page-1 ?>&status=<?= urlencode($_GET['status'] ?? '') ?>&q=<?= urlencode($_GET['q'] ?? '') ?>">Previous</a>
    </li>
    <li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>&status=<?= urlencode($_GET['status'] ?? '') ?>&q=<?= urlencode($_GET['q'] ?? '') ?>">Next</a></li>
  </ul>
</nav>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/admin_js/approve_grades.js"></script>


</body>
</html>
