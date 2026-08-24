document.addEventListener("DOMContentLoaded", function () {

  /* ============================
     Loader helpers
  ============================ */
  function showLoader() {
    document.getElementById("loadingOverlay").style.display = "flex";
  }
  function hideLoader() {
    document.getElementById("loadingOverlay").style.display = "none";
  }

  /* ============================
     File Preview (Modal)
  ============================ */
  document.querySelectorAll(".view-file").forEach(link => {
    link.addEventListener("click", function (e) {
      e.preventDefault();
      const file = this.dataset.file;
      const gpa  = this.dataset.gpa || "";
      const ext  = (file || "").split(".").pop().toLowerCase();
      let content = "";

      if (["jpg","jpeg","png","gif","bmp","webp"].includes(ext)) {
        content = `<img src="${file}" class="img-fluid w-100" alt="Grade Slip">`;
      } else if (ext === "pdf") {
        content = `<iframe src="${file}" style="width:100%;height:80vh;border:0;"></iframe>`;
      } else {
        content = `<div class="text-center p-4">
                     Unsupported file type. 
                     <a href="${file}" target="_blank" rel="noopener">Open file</a>
                   </div>`;
      }

      document.getElementById("fileContent").innerHTML = content;
      document.getElementById("gpaDisplay").innerHTML = gpa 
        ? `Submitted GPA: <strong>${gpa}</strong>` 
        : "";
      $("#previewModal").modal("show");
    });
  });

  $("#previewModal").on("hidden.bs.modal", function () {
    document.getElementById("fileContent").innerHTML = "";
    document.getElementById("gpaDisplay").innerHTML = "";
  });

  /* ============================
     GPA Edit Modal
  ============================ */
  document.querySelectorAll(".btn-edit-gpa").forEach(btn => {
    btn.addEventListener("click", function (e) {
      e.preventDefault();
      document.getElementById("editSlipId").value = this.dataset.slipId;
      document.getElementById("editGpa").value    = this.dataset.currentGpa;
      $("#editGpaModal").modal("show");
    });
  });

  const editForm = document.getElementById("editGpaForm");
  if (editForm) {
    editForm.addEventListener("submit", function (e) {
      e.preventDefault();
      showLoader();

      const formData = new FormData(editForm);
      const slipId   = formData.get("slip_id");
      const newGpa   = formData.get("gpa");

      fetch("edit_gpa.php", { method: "POST", body: formData })
        .then(r => r.text())
        .then(result => {
          if (result === "success") {
            // update GPA cell
            const gpaCell = document.querySelector(`#gpa-${slipId}`);
            if (gpaCell) gpaCell.textContent = parseFloat(newGpa).toFixed(2);

            // update edit button dataset
            const editBtn = document.querySelector(`.btn-edit-gpa[data-slip-id='${slipId}']`);
            if (editBtn) editBtn.setAttribute("data-current-gpa", newGpa);

            $("#editGpaModal").modal("hide");
          } else {
            alert("Error: " + result);
            location.reload();
          }
        })
        .catch(err => {
          console.error("Error:", err);
          alert("An error occurred while updating the GPA.");
        })
        .finally(hideLoader);
    });
  }

  /* ============================
     Single Actions (Approve / Reject / Delete)
  ============================ */
  function singleAction(id, action) {
    const messages = {
      approve: "Approve this grade slip?",
      reject:  "Reject this grade slip?",
      delete:  "Delete this grade slip?"
    };
    if (messages[action] && !confirm(messages[action])) return;

    showLoader();
    fetch(`api_actions.php?action=${action}&slip_id=${id}`)
      .then(r => r.json())
      .then(resp => {
        alert(resp.message);
        if (resp.success) location.reload();
      })
      .catch(() => alert("Network error"))
      .finally(hideLoader);
  }

  document.querySelectorAll(".single-action").forEach(btn => {
    btn.addEventListener("click", () => {
      singleAction(btn.dataset.id, btn.dataset.action);
    });
  });

 /* ============================
   Bulk Actions
============================ */
const bulkApprove = document.getElementById("bulkApprove");
const bulkReject  = document.getElementById("bulkReject");
const bulkDelete  = document.getElementById("bulkDelete");
const selectAll   = document.getElementById("selectAll");
const rowCheckboxes = document.querySelectorAll(".selectRow");

function getSelectedIds() {
  return Array.from(document.querySelectorAll(".selectRow:checked"))
              .map(cb => cb.value);
}

function toggleBulkButtons() {
  const hasSelected = getSelectedIds().length > 0;

  if (bulkApprove) bulkApprove.disabled = !hasSelected;
  if (bulkReject)  bulkReject.disabled  = !hasSelected;
  if (bulkDelete)  bulkDelete.disabled  = !hasSelected;
}

// ✅ Don’t reset checkboxes, just initialize button states
toggleBulkButtons();

// Select All
if (selectAll) {
  selectAll.addEventListener("change", function () {
    rowCheckboxes.forEach(cb => cb.checked = this.checked);
    toggleBulkButtons();
  });
}

// Individual row checkboxes
rowCheckboxes.forEach(cb => {
  cb.addEventListener("change", function () {
    toggleBulkButtons();

    // Keep Select All in sync
    if (selectAll) {
      const allCount   = rowCheckboxes.length;
      const checkedCnt = document.querySelectorAll(".selectRow:checked").length;
      selectAll.checked = (allCount > 0 && allCount === checkedCnt);
    }
  });
});

// Bulk action handler
function bulkAction(action) {
  const ids = getSelectedIds();
  if (ids.length === 0) return alert("No slips selected.");
  if (!confirm(`Are you sure you want to ${action} selected slips?`)) return;

  showLoader();
  fetch("api_actions.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ action, ids })
  })
    .then(r => r.json())
    .then(resp => {
      alert(resp.message);
      if (resp.success) location.reload();
    })
    .catch(() => alert("Network error"))
    .finally(hideLoader);
}

if (bulkApprove) bulkApprove.addEventListener("click", () => bulkAction("approve"));
if (bulkReject)  bulkReject.addEventListener("click", () => bulkAction("reject"));
if (bulkDelete)  bulkDelete.addEventListener("click", () => bulkAction("delete"));



  /* ============================
     Delete Confirm (Fallback link)
  ============================ */
  window.confirmDelete = function (slip_id) {
    if (confirm("Are you sure you want to delete this grade slip?")) {
      showLoader();
      window.location.href = "?action=delete&slip_id=" + slip_id;
    }
  };

});
