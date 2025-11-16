document.addEventListener('DOMContentLoaded', function () {
  var toggleSmall = document.getElementById('sidebarToggle');
  var collapseBtn = document.getElementById('sidebarCollapseBtn');
  var sidebar = document.querySelector('.sidebar');

  if (!sidebar) return;

  // Restore collapsed state from localStorage
  if (localStorage.getItem('sidebarCollapsed') === 'true') {
    sidebar.classList.add('collapsed');
    updateCollapseIcon();
  }

  // Small screen toggle
  if (toggleSmall) {
    toggleSmall.addEventListener('click', function () {
      sidebar.classList.toggle('show');
    });
  }

  // Desktop collapse/expand button
  if (collapseBtn) {
    collapseBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      sidebar.classList.toggle('collapsed');
      const isCollapsed = sidebar.classList.contains('collapsed');
      localStorage.setItem('sidebarCollapsed', isCollapsed);
      updateCollapseIcon();
    });
  }

  function updateCollapseIcon() {
    const collapseIcon = document.querySelector('.collapse-icon');
    const expandIcon = document.querySelector('.expand-icon');
    const isCollapsed = sidebar.classList.contains('collapsed');
    if (isCollapsed) {
      collapseIcon.style.display = 'block';
      expandIcon.style.display = 'none';
    } else {
      collapseIcon.style.display = 'none';
      expandIcon.style.display = 'block';
    }
  }

  // Close sidebar when clicking outside on small screens
  document.addEventListener('click', function (e) {
    if (window.innerWidth <= 767.98) {
      if (!sidebar.contains(e.target) && (!toggleSmall || !toggleSmall.contains(e.target))) {
        sidebar.classList.remove('show');
      }
    }
  });
});
