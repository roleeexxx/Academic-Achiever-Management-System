  const toggleChecker = document.getElementById("toggleChecker");
  const sidebar = document.querySelector(".sidebar");
  const overlay = document.getElementById("overlay");

  toggleChecker.addEventListener("change", function() {
    if (this.checked) {
      // Sidebar open
      sidebar.classList.remove("collapsed");
      if (window.innerWidth <= 800) {
        sidebar.classList.add("active");
        overlay.style.display = "block";
      }
    } else {
      // Sidebar collapsed
      sidebar.classList.add("collapsed");
      if (window.innerWidth <= 800) {
        sidebar.classList.remove("active");
        overlay.style.display = "none";
      }
    }
  });

  overlay.addEventListener("click", () => {
    toggleChecker.checked = false;
    sidebar.classList.remove("active");
    sidebar.classList.add("collapsed");
    overlay.style.display = "none";
  });

  // ✅ Collapse by default on refresh
  window.addEventListener("DOMContentLoaded", () => {
    toggleChecker.checked = false;
    sidebar.classList.add("collapsed");
    overlay.style.display = "none";
  });