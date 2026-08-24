<?php
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';
require_role('admin');

/* ===== Department Actions ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dept_name'])) {
    $dept_name = trim($_POST['dept_name']);
    if ($dept_name !== '') {
        $stmt = $conn->prepare("INSERT INTO department (dept_name) VALUES (?)");
        $stmt->bind_param("s", $dept_name);
        $stmt->execute();
    }
}

if (isset($_GET['delete_dept'])) {
    $id = intval($_GET['delete_dept']);
    $conn->query("DELETE FROM department WHERE dept_id=$id");
}

/* ===== Course Actions ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_name'], $_POST['dept_id'])) {
    $course_name = trim($_POST['course_name']);
    $dept_id = intval($_POST['dept_id']);
    if ($course_name !== '' && $dept_id > 0) {
        $stmt = $conn->prepare("INSERT INTO course (course_name, dept_id) VALUES (?, ?)");
        $stmt->bind_param("si", $course_name, $dept_id);
        $stmt->execute();
    }
}

if (isset($_GET['delete_course'])) {
    $id = intval($_GET['delete_course']);
    $conn->query("DELETE FROM course WHERE course_id=$id");
}

/* ===== Fetch Data ===== */
$departments = $conn->query("SELECT * FROM department ORDER BY dept_name ASC");
$courses = $conn->query("
  SELECT c.course_id, c.course_name, d.dept_name, d.dept_id
  FROM course c 
  LEFT JOIN department d ON c.dept_id = d.dept_id
  ORDER BY d.dept_name, c.course_name
");
?>

<div class="row">
  <!-- Departments -->
  <div class="col-md-5">
    <div class="card mb-4">
      <div class="card-header bg-dark text-white">Departments</div>
      <div class="card-body">
        <form method="post" class="form-inline mb-3">
          <input type="text" name="dept_name" class="form-control mr-2" placeholder="New Department" required>
          <button type="submit" class="btn btn-danger">Add</button>
        </form>
        <table class="table table-sm table-bordered">
          <thead>
            <tr><th>ID</th><th>Name</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php while($d = $departments->fetch_assoc()): ?>
              <tr>
                <td><?= $d['dept_id'] ?></td>
                <td><?= htmlspecialchars($d['dept_name']) ?></td>
                <td>
                  <a href="?delete_dept=<?= $d['dept_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this department? Courses under it will be unassigned.')">Delete</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Courses -->
  <div class="col-md-7">
    <div class="card mb-4">
      <div class="card-header bg-danger text-white">Courses</div>
      <div class="card-body">
        <form method="post" class="form-inline mb-3">
          <input type="text" name="course_name" class="form-control mr-2" placeholder="New Course" required>
          <select name="dept_id" class="form-control mr-2" required>
            <option value="">Select Department</option>
            <?php
            $deptRes = $conn->query("SELECT * FROM department ORDER BY dept_name ASC");
            while($d = $deptRes->fetch_assoc()):
            ?>
              <option value="<?= $d['dept_id'] ?>"><?= htmlspecialchars($d['dept_name']) ?></option>
            <?php endwhile; ?>
          </select>
          <button type="submit" class="btn btn-dark">Add</button>
        </form>
        <table class="table table-sm table-bordered">
          <thead>
            <tr><th>ID</th><th>Course</th><th>Department</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php while($c = $courses->fetch_assoc()): ?>
              <tr>
                <td><?= $c['course_id'] ?></td>
                <td><?= htmlspecialchars($c['course_name']) ?></td>
                <td><?= htmlspecialchars($c['dept_name'] ?? 'Unassigned') ?></td>
                <td>
                  <a href="?delete_course=<?= $c['course_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this course?')">Delete</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
