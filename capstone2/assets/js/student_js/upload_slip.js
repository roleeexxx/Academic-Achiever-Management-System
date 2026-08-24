document.addEventListener("DOMContentLoaded", function () {

  /* === Loader helpers === */
  function showLoader() {
    const overlay = document.getElementById("loadingOverlay");
    if (overlay) overlay.style.display = "flex";
  }
  function hideLoader() {
    const overlay = document.getElementById("loadingOverlay");
    if (overlay) overlay.style.display = "none";
  }

  /* === Show loader on file select === */
  const fileInput = document.querySelector("#upload-grades input[type='file']");
  if (fileInput) {
    fileInput.addEventListener("change", function () {
      if (this.files.length > 0) {
        showLoader();

        // optional: auto-hide loader after short delay (preview, validation, etc.)
        setTimeout(() => hideLoader(), 1000);
      }
    });
  }

  /* === Show loader on form submit === */
  const uploadForm = document.querySelector("#upload-grades form");
  if (uploadForm) {
    uploadForm.addEventListener("submit", function () {
      showLoader();
    });
  }

  /* === File Preview (Bootstrap modal) === */
  document.querySelectorAll("a[href*='uploads/']").forEach(link => {
    link.addEventListener("click", function (e) {
      e.preventDefault();

      const file = this.getAttribute("href");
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
      document.getElementById("gpaDisplay").innerHTML = gpa ? 
        'Submitted GPA: <strong>' + gpa + '</strong>' : "";

      $("#previewModal").modal("show");
    });
  });

  // Clear modal when hidden
  $('#previewModal').on('hidden.bs.modal', function () {
    document.getElementById("fileContent").innerHTML = "";
    document.getElementById("gpaDisplay").innerHTML = "";
  });

});
