<?php
require_once '../includes/auth.php';
require_role('faculty');
require_once '../includes/db_connect.php';

// Build dynamic WHERE + bindings
$where = [];
$params = [];
$types  = '';

function addFilter(&$where, &$types, &$params, $clause, $type, $value) {
  $where[]  = $clause;
  $types   .= $type;
  $params[] = $value;
}

// Collect filters (GET only)
$semester_id       = $_GET['semester_id']       ?? '';
$recognition_type  = $_GET['recognition_type']  ?? '';
$min_gpa           = $_GET['min_gpa']           ?? '';
$course_id         = $_GET['course_id']         ?? '';
$school_year       = $_GET['school_year']       ?? '';
$dept_id           = $_GET['dept_id']           ?? ''; // NEW filter for department

// Apply filters
if ($semester_id !== '' && ctype_digit($semester_id)) {
  addFilter($where, $types, $params, 'r.semester_id = ?', 'i', (int)$semester_id);
}
if ($recognition_type !== '') {
  addFilter($where, $types, $params, 'r.recognition_type = ?', 's', $recognition_type);
}
if ($min_gpa !== '' && is_numeric($min_gpa)) {
  addFilter($where, $types, $params, 'r.gpa <= ?', 'd', (float)$min_gpa);
}
if ($course_id !== '' && ctype_digit($course_id)) {
  addFilter($where, $types, $params, 'r.course_id = ?', 'i', (int)$course_id);
}
if ($dept_id !== '' && ctype_digit($dept_id)) {
  addFilter($where, $types, $params, 'r.dept_id = ?', 'i', (int)$dept_id);
}
if ($school_year !== '') {
  addFilter($where, $types, $params, 'r.school_year = ?', 's', $school_year);
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// Core query (✅ join semester + department)
$sql = "
  SELECT
    st.fullname AS student_name,
    r.gpa,
    r.recognition_type,
    c.course_name,
    d.dept_name,
    sem.semester_name,
    r.school_year,
    r.status
  FROM recognition r
  JOIN users    u ON r.user_id = u.user_id
  LEFT JOIN students st ON u.user_id = st.user_id
  LEFT JOIN course   c ON r.course_id = c.course_id
  LEFT JOIN department d ON r.dept_id = d.dept_id
  LEFT JOIN semester sem ON r.semester_id = sem.semester_id
  $whereSql
  ORDER BY st.fullname ASC
";

$stmt = $conn->prepare($sql);
if ($types !== '') {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

// If export_csv flag
if (isset($_GET['export_csv'])) {
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="faculty_report.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, ['Student', 'GPA', 'Recognition', 'Department', 'Course', 'Semester', 'School Year', 'Status']);

  while ($row = $res->fetch_assoc()) {
    $recognition = $row['recognition_type'];
    if ($recognition === null || $recognition === '') {
      $g = (float)$row['gpa'];
      $recognition = ($g <= 1.50) ? 'Academic Scholar' : (($g <= 1.75) ? "Dean's Lister" : 'None');
    }

    fputcsv($out, [
      $row['student_name'] ?: '',
      $row['gpa'],
      $recognition,
      $row['dept_name'] ?? '',
      $row['course_name'] ?? '',
      $row['semester_name'] ?? '',
      $row['school_year'],
      $row['status']
    ]);
  }
  fclose($out);
  exit;
}

// Otherwise JSON for table
$rows = [];
while ($r = $res->fetch_assoc()) {
  if (!$r['recognition_type'] || $r['recognition_type'] === '') {
    $g = (float)$r['gpa'];
    $r['recognition_type'] = ($g <= 1.50) ? 'Academic Scholar' : (($g <= 1.75) ? "Dean's Lister" : 'None');
  }
  $rows[] = $r;
}

header('Content-Type: application/json');
echo json_encode($rows);
