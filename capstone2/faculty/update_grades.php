<?php
require_once '../includes/db_connect.php';

// preload filters
$courses   = $conn->query("SELECT course_id, course_name FROM course ORDER BY course_name ASC");
$semesters = $conn->query("SELECT semester_id, semester_name FROM semester ORDER BY semester_id ASC");

// preload distinct school years
$years = $conn->query("SELECT DISTINCT school_year FROM grade_slips WHERE school_year IS NOT NULL AND school_year <> '' ORDER BY school_year DESC");
$yearOptions = [];
if ($years) {
  while ($y = $years->fetch_assoc()) { $yearOptions[] = $y['school_year']; }
}
?>



  <div class="card-body">
    <form id="studentFilters" class="filter-form">
      <div class="row align-items-end g-2">

        <!-- Course -->
        <div class="col-md-2">
          <label class="form-label">Course</label>
          <select name="course_id" class="form-control">
            <option value="">-- All Courses --</option>
            <?php while($c = $courses->fetch_assoc()): ?>
              <option value="<?= $c['course_id'] ?>"><?= htmlspecialchars($c['course_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Semester -->
        <div class="col-md-2">
          <label class="form-label">Semester</label>
          <select name="semester_id" class="form-control">
            <option value="">-- All --</option>
            <?php while($s = $semesters->fetch_assoc()): ?>
              <option value="<?= (int)$s['semester_id'] ?>">
                <?= htmlspecialchars($s['semester_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- School Year -->
        <div class="col-md-2">
          <label class="form-label">School Year</label>
          <?php if (count($yearOptions) > 0): ?>
            <select name="school_year" class="form-control">
              <option value="">-- All Years --</option>
              <?php foreach($yearOptions as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="text" name="school_year" class="form-control" placeholder="YYYY-YYYY" pattern="\d{4}-\d{4}" title="Use YYYY-YYYY">
          <?php endif; ?>
        </div>

        <!-- Search by Name -->
        <div class="col-md-3">
          <label class="form-label">Search Name</label>
          <input type="text" name="q" class="form-control" placeholder="Student name">
        </div>

        <!-- Filter Button -->
        <div class="col-md-1 d-flex">
          <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>

      </div>
    </form>
  </div>



<table id="tblStudents" class="table table-sm table-hover mt-3">
  <thead>
    <tr>
      <th>Slip ID</th>
      <th>Student</th>
      <th>Course</th>
      <th>GPA</th>
      <th>Semester</th>
      <th>School Year</th>
      <th>Grade Slip</th>
    </tr>
  </thead>
  <tbody></tbody>
</table>


<hr>

<h3>Request Grade Change</h3>
  <div class="card-body">
    <form id="gradeChangeForm" class="filter-form">
      <div class="row align-items-end g-2">

        <!-- Slip ID -->
        <div class="col-md-2">
          <label class="form-label">Slip ID</label>
          <input type="number" name="slip_id" id="gc_slip_id" class="form-control" required>
        </div>

        <!-- New GPA -->
        <div class="col-md-2">
          <label class="form-label">New GPA</label>
          <input type="number" step="0.01" min="1.00" max="5.00" 
                 name="new_gpa" id="gc_new_gpa" 
                 class="form-control" required>
          <small id="currentGpaHint" class="text-muted"></small>
        </div>

        <!-- Reason -->
        <div class="col-md-6">
          <label class="form-label">Reason</label>
          <input type="text" name="reason" class="form-control" 
                 placeholder="Explain the correction..." required>
        </div>

        <!-- Submit Button -->
        <div class="col-md-1 d-flex">
          <button type="submit" class="btn btn-primary w-100">Submit</button>
        </div>

      </div>
    </form>
  </div>



<h3 class="mt-2">My Grade Change Requests</h3>
<table id="tblMyChanges" class="table table-striped table-sm">
  <thead>
    <tr>
      <th>Slip ID</th>
      <th>Student</th>
      <th>New GPA</th>
      <th>Reason</th>
      <th>Status</th>
      <th>Requested At</th>
    </tr>
  </thead>
  <tbody></tbody>
</table>

<script src="../assets/js/faculty_js/update_grades.js"></script>

