// === Reusable function for attaching View File events ===
function attachViewFileEvents() {
  document.querySelectorAll('.view-file').forEach(function(link) {
    // Prevent double-binding
    if (link.dataset.bound) return;
    link.dataset.bound = "true";

    link.addEventListener('click', function(e) {
      e.preventDefault();

      const file = this.dataset.file;
      const gpa  = this.dataset.gpa || '';
      const ext  = (file || '').split('.').pop().toLowerCase();
      let content = '';

      if (['jpg','jpeg','png','gif','bmp','webp'].includes(ext)) {
        content = `<img src="${file}" class="img-fluid w-100" alt="Grade Slip">`;
      } else if (ext === 'pdf') {
        content = `<iframe src="${file}" style="width:100%;height:80vh;border:0;"></iframe>`;
      } else {
        content = `<div class="text-center p-4">
                     Unsupported file type. 
                     <a href="${file}" target="_blank" rel="noopener">Open file</a>
                   </div>`;
      }

      document.getElementById('fileContent').innerHTML = content;
      document.getElementById('gpaDisplay').innerHTML =
        gpa ? 'Submitted GPA: <strong>' + gpa + '</strong>' : '';

      $('#previewModal').modal('show');
    });
  });

  // Clear modal when hidden
  $('#previewModal').on('hidden.bs.modal', function () {
    document.getElementById('fileContent').innerHTML = '';
    document.getElementById('gpaDisplay').innerHTML = '';
  });
}

function attachRowStudentEvents() {
  const currentGpaHint = document.getElementById('currentGpaHint');
  document.querySelectorAll('#tblStudents tbody tr.row-student').forEach(tr => {
    if (tr.dataset.bound) return;
    tr.dataset.bound = "true";

    tr.addEventListener('click', () => {
      const slip = tr.getAttribute('data-slip');
      const gpa  = tr.getAttribute('data-gpa');
      if (slip) document.getElementById('gc_slip_id').value = slip;
      currentGpaHint.textContent = gpa ? `Current GPA: ${gpa}` : '';
    });
  });
}
