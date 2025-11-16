document.addEventListener('DOMContentLoaded', function () {
  function setTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    const d = new Date();
    d.setFullYear(d.getFullYear() + 1);
    document.cookie = 'theme=' + theme + '; expires=' + d.toUTCString() + '; path=/';
    // update theme icon
    const moonIcon = document.querySelector('.moon-icon');
    const sunIcon = document.querySelector('.sun-icon');
    if (moonIcon && sunIcon) {
      if (theme === 'dark') {
        moonIcon.style.display = 'none';
        sunIcon.style.display = 'block';
      } else {
        moonIcon.style.display = 'block';
        sunIcon.style.display = 'none';
      }
    }
  }

  function getCookie(name) {
    const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
    return match ? match[2] : null;
  }

  const saved = getCookie('theme') || (document.documentElement.getAttribute('data-bs-theme')) || 'light';
  setTheme(saved);

  const toggle = document.getElementById('themeToggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      const current = document.documentElement.getAttribute('data-bs-theme') || 'light';
      setTheme(current === 'dark' ? 'light' : 'dark');
    });
  }
});
