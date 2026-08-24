<?php
// 🔹 Grade Slip Preview Modal
?>
<div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-labelledby="previewModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title" id="previewModalTitle">Grade Slip Preview</h6>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span>&times;</span>
        </button>
      </div>
      <div class="modal-body p-0">
        <div id="fileContent" class="text-center p-3"></div>
      </div>
      <div class="modal-footer">
        <span id="gpaDisplay" class="text-muted font-weight-bold mr-auto"></span>
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php
// 🔹 Edit GPA Modal
?>
<div class="modal fade" id="editGpaModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="editGpaForm">
        <div class="modal-header">
          <h5 class="modal-title">Edit GPA</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="slip_id" id="editSlipId">
          <div class="form-group">
            <label for="editGpa">New GPA:</label>
            <input type="number" step="0.01" name="gpa" id="editGpa" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Save</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>
