(function(){
  const filtersForm     = document.getElementById('studentFilters');
  const nameInput       = filtersForm.querySelector('input[name="q"]');
  const currentGpaHint  = document.getElementById('currentGpaHint');

  // 🔹 Loader helpers (re-use existing dashboard overlay)
  function showLoader() {
    document.getElementById("loadingOverlay").style.display = "flex";
  }
  function hideLoader() {
    document.getElementById("loadingOverlay").style.display = "none";
  }

  // debounce search
  let t;
  nameInput.addEventListener('input', () => {
    clearTimeout(t);
    t = setTimeout(loadStudents, 300);
  });

  function esc(str){
    return (str ?? '').toString().replaceAll('<','&lt;').replaceAll('>','&gt;');
  }

  function loadStudents() {
    showLoader();
    const params = new URLSearchParams(new FormData(filtersForm));
    fetch('api_students.php?' + params.toString(), { credentials: 'same-origin' })
      .then(r => r.json())
      .then(rows => {
        const tb = document.querySelector('#tblStudents tbody');
        if (!Array.isArray(rows) || rows.length === 0) {
          tb.innerHTML = `<tr><td colspan="7" class="text-muted">No results.</td></tr>`;
          return;
        }
        tb.innerHTML = rows.map(r => {
          const slipId = r.slip_id ?? '';
          const viewBtn = r.file_path 
            ? `<button type="button" class="btn-view view-file" 
                  data-file="/capstone2/${esc(r.file_path)}" 
                  data-gpa="${esc(r.gpa ?? '')}">View</button>`
            : '<small>No file</small>';

          return `
            <tr class="row-student" data-slip="${slipId}" data-gpa="${r.gpa ?? ''}">
              <td>${slipId || '<small>-</small>'}</td>
              <td>${esc(r.fullname ?? r.name ?? '')}</td>
              <td>${esc(r.course_name ?? '')}</td>
              <td>${esc(r.gpa ?? '')}</td>
              <td>${esc(r.semester_name ?? '')}</td>
              <td>${esc(r.school_year ?? '')}</td>
              <td>${viewBtn}</td>
            </tr>
          `;
        }).join('');

        // modal bind
        document.querySelectorAll('.view-file').forEach(link => {
          link.addEventListener('click', function(e) {
            e.preventDefault();
            const file = this.dataset.file;
            const gpa  = this.dataset.gpa;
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
            document.getElementById('gpaDisplay').innerHTML = gpa 
              ? 'Submitted GPA: <strong>' + gpa + '</strong>' 
              : '';
            $('#previewModal').modal('show');
          });
        });

        $('#previewModal').on('hidden.bs.modal', function () {
          document.getElementById('fileContent').innerHTML = '';
          document.getElementById('gpaDisplay').innerHTML = '';
        });
      })
      .catch(() => {
        document.querySelector('#tblStudents tbody').innerHTML =
          `<tr><td colspan="7" class="text-muted">Failed to load.</td></tr>`;
      })
      .finally(hideLoader);
  }

  filtersForm.addEventListener('submit', e=>{
    e.preventDefault();
    loadStudents();
  });

  function loadMyChanges(){
    showLoader();
    fetch('api_grade_changes.php?action=list_mine', { credentials: 'same-origin' })
      .then(r=>r.json())
      .then(rows=>{
        const tb = document.querySelector('#tblMyChanges tbody');
        if (!Array.isArray(rows) || rows.length === 0) {
          tb.innerHTML = `<tr><td colspan="7" class="text-muted">No requests yet.</td></tr>`;
          return;
        }
        tb.innerHTML = rows.map(r=>`
          <tr>
            <td>${r.slip_id}</td>
            <td>${r.student_name}</td>
            <td>${r.new_gpa}</td>
            <td>${r.reason}</td>
            <td>
              ${r.status === 'approved' 
                  ? '<span class="badge badge-success">Approved</span>' 
                  : r.status === 'rejected' 
                    ? '<span class="badge badge-danger">Rejected</span>' 
                    : '<span class="badge badge-secondary">Pending</span>'}
            </td>
            <td>${r.requested_at}</td>
          </tr>
        `).join('');
      })
      .catch(()=>{
        document.querySelector('#tblMyChanges tbody').innerHTML =
          `<tr><td colspan="7" class="text-muted">Failed to load.</td></tr>`;
      })
      .finally(hideLoader);
  }

  document.getElementById('gradeChangeForm').addEventListener('submit', e=>{
    e.preventDefault();
    const fd = new FormData(e.target);
    showLoader();
    fetch('api_grade_changes.php', { method:'POST', body: fd, credentials:'same-origin' })
      .then(r=>r.json())
      .then(resp=>{
        alert(resp.message || 'Request submitted for admin approval');
        if (resp.success){
          e.target.reset();
          currentGpaHint.textContent = '';
          loadMyChanges();
        }
      })
      .catch(()=> alert('Failed to submit request.'))
      .finally(hideLoader);
  });

  // initial load
  loadStudents();
  loadMyChanges();
})();