<?php
ob_start();
require_once '../includes/auth.php';
require_role('faculty');
require_once '../includes/db_connect.php';

// Department + Course list for filters
$dept_list = $conn->query("SELECT * FROM department ORDER BY dept_name ASC");
$course_list = $conn->query("
    SELECT c.course_id, c.course_name, d.dept_name 
    FROM course c 
    LEFT JOIN department d ON c.dept_id = d.dept_id
    ORDER BY d.dept_name, c.course_name ASC
");

$filter_sql = "WHERE 1"; 
$filters = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['export_csv'])) {
    if (!empty($_REQUEST['semester_id'])) {
        $filters[] = "r.semester_id=" . intval($_REQUEST['semester_id']);
    }
    if (!empty($_REQUEST['recognition_type'])) {
        $filters[] = "r.recognition_type='" . $conn->real_escape_string($_REQUEST['recognition_type']) . "'";
    }
    if (!empty($_REQUEST['min_gpa'])) {
        $filters[] = "r.gpa <= " . floatval($_REQUEST['min_gpa']);
    }  
    if (!empty($_REQUEST['dept_id'])) {
        $filters[] = "c.dept_id = " . intval($_REQUEST['dept_id']);
    }
    if (!empty($_REQUEST['course_id'])) {
        $filters[] = "r.course_id = " . intval($_REQUEST['course_id']);
    }
    if (!empty($_REQUEST['school_year'])) {
        $filters[] = "r.school_year = '" . $conn->real_escape_string($_REQUEST['school_year']) . "'";
    }

    if ($filters) {
        $filter_sql = "WHERE " . implode(' AND ', $filters);
    }
}

// Main query for the report
$report_sql = "
    SELECT 
        r.*, 
        u.name, 
        c.course_name,
        d.dept_name,
        s.semester_name
    FROM recognition r 
    JOIN users u ON r.user_id = u.user_id
    LEFT JOIN course c ON r.course_id = c.course_id
    LEFT JOIN department d ON c.dept_id = d.dept_id
    LEFT JOIN semester s ON r.semester_id = s.semester_id
    $filter_sql 
    ORDER BY r.generated_at DESC";

$results = $conn->query($report_sql);

// CSV Export logic
if (isset($_GET['export_csv'])) {
   $export_sql = "
    SELECT 
        st.fullname AS student_name,
        r.gpa,
        r.recognition_type,
        d.dept_name,
        c.course_name,
        s.semester_name,
        r.school_year,
        r.status
    FROM recognition r 
    JOIN users u ON r.user_id = u.user_id
    JOIN students st ON u.user_id = st.user_id
    LEFT JOIN course c ON r.course_id = c.course_id
    LEFT JOIN department d ON c.dept_id = d.dept_id
    LEFT JOIN semester s ON r.semester_id = s.semester_id
    $filter_sql
    ORDER BY r.generated_at DESC";

    $export_results = $conn->query($export_sql);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="report.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student', 'GPA', 'Recognition', 'Department', 'Course', 'Semester', 'School Year', 'Status']);

    if ($export_results) {
        while ($row = $export_results->fetch_assoc()) {
            $recognition = $row['recognition_type'] ?: 
                (($row['gpa'] <= 1.50) ? 'Academic Scholar' : 
                (($row['gpa'] <= 1.75) ? "Dean's Lister" : 'None'));
            fputcsv($out, [
                $row['student_name'],
                $row['gpa'],
                $recognition,
                $row['dept_name'],
                $row['course_name'],
                $row['semester_name'],
                $row['school_year'],
                $row['status']
            ]);
        }
    }
    fclose($out);
    exit();
}
?>



 <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <h2 class="mb-3">Recognition Report Generator</h2>

  <div class="card-body">
    <form id="reportForm" class="filter-form">
      <div class="row align-items-end g-2">

        <!-- Semester -->
        <div class="col">
          <label class="form-label">Semester</label>
          <select name="semester_id" class="form-control">
            <option value="">-- All Semesters --</option>
            <?php
            $semesters = $conn->query("SELECT semester_id, semester_name FROM semester ORDER BY semester_id ASC");
            while ($s = $semesters->fetch_assoc()):
                $selected = (isset($_REQUEST['semester_id']) && $_REQUEST['semester_id'] == $s['semester_id']) ? 'selected' : '';
            ?>
              <option value="<?= $s['semester_id'] ?>" <?= $selected ?>>
                <?= htmlspecialchars($s['semester_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Recognition Type -->
        <div class="col">
          <label class="form-label">Recognition Type</label>
          <select name="recognition_type" class="form-control">
            <option value="">-- All Types --</option>
            <option value="Academic Scholar">Academic Scholar</option>
            <option value="Dean's Lister">Dean's Lister</option>
          </select>
        </div>

        <!-- Min GPA -->
        <div class="col">
          <label class="form-label">Min GPA</label>
          <input type="number" step="0.01" name="min_gpa" 
                 class="form-control" placeholder="e.g. 1.75">
        </div>

        <!-- Department -->
        <div class="col">
          <label class="form-label">Department</label>
          <select name="dept_id" class="form-control">
            <option value="">-- All Departments --</option>
            <?php while($d = $dept_list->fetch_assoc()): ?>
              <option value="<?= $d['dept_id'] ?>"><?= htmlspecialchars($d['dept_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Course -->
        <div class="col">
          <label class="form-label">Course</label>
          <select name="course_id" class="form-control">
            <option value="">-- All Courses --</option>
            <?php while($row = $course_list->fetch_assoc()): ?>
              <option value="<?= $row['course_id'] ?>">
                <?= htmlspecialchars($row['course_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- School Year -->
        <div class="col">
          <label class="form-label">School Year</label>
          <input type="text" name="school_year" 
                 class="form-control" 
                 placeholder="YYYY-YYYY" pattern="\d{4}-\d{4}">
        </div>

        <!-- Filter Button -->
        <div class="col-auto d-flex">
          <button class="btn btn-primary w-100">Filter</button>
        </div>

      </div>
    </form>
  </div>





  <div class="table-responsive">
  <table class="table table-bordered table-striped bg-white mt-3" id="tblRecog">
    <thead>
      <tr>
        <th>Student</th>
        <th>GPA</th>
        <th>Recognition</th>
        <th>Department</th>
        <th>Course</th>
        <th>Semester</th>
        <th>School Year</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
  <div class="d-flex justify-content-end mt-2">
    <button type="button" class="btn-csv" id="btnExport">Export CSV</button>
  </div>
</div>

<script src="../assets/js/faculty_js/generate_reports_faculty.js"></script>