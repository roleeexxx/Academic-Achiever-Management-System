  function showLoader() {
    document.getElementById("loadingOverlay").style.display = "flex";
  }
  function hideLoader() {
    document.getElementById("loadingOverlay").style.display = "none";
  }

  (function(){
    const form  = document.getElementById('reportForm');
    const tbody = document.querySelector('#tblRecog tbody');

    function load(){
      showLoader(); // 🔹 show before fetch
      const qs = new URLSearchParams(new FormData(form)).toString();
      fetch('api_reports_faculty.php?' + qs)
        .then(r=>r.json())
        .then(rows=>{
          if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" class="text-muted text-center">No results.</td></tr>`;
          } else {
            tbody.innerHTML = rows.map(r=>`
              <tr>
                <td>${r.student_name ?? r.name ?? ''}</td>
                <td>${r.gpa ?? ''}</td>
                <td>${r.recognition_type ?? ''}</td>
                <td>${r.dept_name ?? ''}</td>
                <td>${r.course_name ?? ''}</td>
                <td>${r.semester_name ?? ''}</td>
                <td>${r.school_year ?? ''}</td>
                <td>${r.status ?? ''}</td>
              </tr>
            `).join('');
          }
        })
        .catch(()=>{
          tbody.innerHTML = `<tr><td colspan="8" class="text-muted text-center">Failed to load.</td></tr>`;
        })
        .finally(()=>{
          hideLoader(); // 🔹 hide after fetch completes
        });
    }

    form.addEventListener('submit', (e)=>{ 
      e.preventDefault(); 
      load(); 
    });

    document.getElementById('btnExport').addEventListener('click', ()=>{
      showLoader(); // 🔹 show while preparing CSV
      const qs = new URLSearchParams(new FormData(form));
      qs.append('export_csv','1');
      window.location.href = 'api_reports_faculty.php?' + qs.toString();
      setTimeout(hideLoader, 2000); // hide after download starts
    });

    // initial load
    load();
  })();