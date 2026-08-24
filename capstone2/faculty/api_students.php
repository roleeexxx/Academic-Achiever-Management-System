<?php
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

// Base query
$sql = "
    SELECT 
        gs.slip_id,
        gs.gpa,
        gs.file_path,
        gs.school_year,
        gs.status,
        gs.upload_date,
        sem.semester_name,
        st.fullname,
        c.course_name
    FROM grade_slips gs
    JOIN students st ON st.user_id = gs.user_id
    JOIN course c    ON c.course_id = st.course_id
    LEFT JOIN semester sem ON sem.semester_id = gs.semester_id
    WHERE IFNULL(gs.is_deleted,0) = 0
";

// Filters
$params = [];
$types  = '';

if (!empty($_GET['course_id']) && ctype_digit($_GET['course_id'])) {
    $sql .= " AND c.course_id = ?";
    $params[] = (int)$_GET['course_id'];
    $types   .= 'i';
}

if (!empty($_GET['semester_id']) && ctype_digit($_GET['semester_id'])) {
    $sql .= " AND gs.semester_id = ?";
    $params[] = (int)$_GET['semester_id'];
    $types   .= 'i';
}

if (!empty($_GET['school_year'])) {
    $sql .= " AND gs.school_year = ?";
    $params[] = $_GET['school_year'];
    $types   .= 's';
}

if (!empty($_GET['q'])) {
    $sql .= " AND st.fullname LIKE ?";
    $params[] = "%" . $_GET['q'] . "%";
    $types   .= 's';
}

$sql .= " ORDER BY st.fullname ASC, gs.upload_date DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Prepare failed: ' . $conn->error]);
    exit;
}

if ($params) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'Execute failed: ' . $stmt->error]);
    exit;
}

$res = $stmt->get_result();
$rows = [];

while ($r = $res->fetch_assoc()) {
    $gpa = $r['gpa'] !== null ? (float)$r['gpa'] : null;
    $r['gpa'] = $gpa;

    // recognition fallback
    if ($gpa !== null) {
        if ($gpa <= 1.50) {
            $r['recognition_type'] = "Academic Scholar";
        } elseif ($gpa <= 1.75) {
            $r['recognition_type'] = "Dean's Lister";
        } else {
            $r['recognition_type'] = "None";
        }
    } else {
        $r['recognition_type'] = "None";
    }

    $rows[] = $r;
}

echo json_encode($rows);
