<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slip_id = intval($_POST['slip_id']);
    $gpa     = floatval($_POST['gpa']);

    if ($gpa < 1.00 || $gpa > 5.00) {
        echo "Invalid GPA range.";
        exit;
    }

    // 1. Update GPA in grade_slips
    $stmt = $conn->prepare("UPDATE grade_slips SET gpa = ? WHERE slip_id = ?");
    $stmt->bind_param("di", $gpa, $slip_id);
    if (!$stmt->execute()) {
        echo "Database update failed (slip).";
        exit;
    }
    $stmt->close();

    // 2. Get related recognition row (if exists)
    $sql = "
        SELECT r.recognition_id, gs.user_id, gs.semester_id, gs.school_year, st.course_id
        FROM grade_slips gs
        LEFT JOIN recognition r 
          ON r.user_id = gs.user_id 
         AND r.semester_id = gs.semester_id 
         AND r.school_year = gs.school_year
        LEFT JOIN students st ON st.user_id = gs.user_id
        WHERE gs.slip_id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $slip_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res) {
        $recognition_id = $res['recognition_id'];
        $user_id        = $res['user_id'];
        $semester_id    = $res['semester_id'];
        $school_year    = $res['school_year'];
        $course_id      = $res['course_id'];

        // 3. Compute recognition type
        $recognition_type = '';
        if ($gpa <= 1.50) {
            $recognition_type = "Academic Scholar";
        } elseif ($gpa <= 1.75) {
            $recognition_type = "Dean's Lister";
        }

        if ($recognition_id) {
            // 4a. Update existing recognition
            $stmt = $conn->prepare("
                UPDATE recognition 
                   SET gpa = ?, recognition_type = ?, status = 'active', generated_at = NOW()
                 WHERE recognition_id = ?
            ");
            $stmt->bind_param("dsi", $gpa, $recognition_type, $recognition_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($recognition_type !== '') {
            // 4b. Insert new recognition if GPA qualifies
            $stmt = $conn->prepare("
                INSERT INTO recognition (user_id, gpa, recognition_type, semester_id, school_year, course_id, status, generated_at)
                VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            $stmt->bind_param("idsisi", $user_id, $gpa, $recognition_type, $semester_id, $school_year, $course_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    echo "success";
    exit;
}
echo "Invalid request.";
