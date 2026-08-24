<?php
require_once '../includes/auth.php';
require_role('admin');
require_once '../includes/db_connect.php';

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gpa'])) {
    $gpa = floatval($_POST['gpa']);
    $sql = "SELECT * FROM criteria WHERE min_gpa >= $gpa ORDER BY min_gpa DESC";
    $res = $conn->query($sql);
    $result = [];
    while ($row = $res->fetch_assoc()) {
        $result[] = $row['recognition_type'];
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Scholarship Eligibility Checker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="container">
            <form method="post">
                <label>Enter GPA: <input type="number" step="0.01" name="gpa" required></label>
                <button type="submit">Check</button>
            </form>
            <?php if ($result !== null): ?>
                <h3>Eligible Scholarships/Recognition:</h3>
                <?php if (count($result) > 0): ?>
                    <ul>
                        <?php foreach ($result as $rec): ?>
                            <li><?= htmlspecialchars($rec) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No scholarships or recognition available for this GPA.</p>
                <?php endif; ?>
            <?php endif; ?>
    </div>
</body>
</html> 