/**
 * ProShell ERP – Global JavaScript
 * Version: 1.2.0
 *
 * Contents:
 *  1. Dark Mode toggle (localStorage persistence)
 *  2. Sidebar toggle (mobile)
 *  3. Password visibility toggle
 *  4. Login form loading state
 *  5. Auto-dismiss alerts
 *  6. Active nav item highlight
 */

document.addEventListener('DOMContentLoaded', function () {

  // ── 1. Dark Mode ────────────────────────────────────────────────────────────

  var THEME_KEY   = 'proshell_theme';
  var themeToggle = document.getElementById('theme-toggle');
  var themeIcon   = document.getElementById('theme-icon');
  var themeLabel  = document.getElementById('theme-label');
  var html        = document.documentElement;

  /**
   * Apply theme visually and update toggle button label/icon.
   * @param {string} theme  'dark' | 'light'
   */
  function applyTheme(theme) {
    if (theme === 'dark') {
      html.classList.add('dark');
      if (themeIcon)  themeIcon.className  = 'bi bi-sun-fill';
      if (themeLabel) themeLabel.textContent = 'Light Mode';
    } else {
      html.classList.remove('dark');
      if (themeIcon)  themeIcon.className  = 'bi bi-moon-stars-fill';
      if (themeLabel) themeLabel.textContent = 'Dark Mode';
    }
  }

  // Initialise from saved preference (already applied in header.php before paint,
  // but we still need to update the button label/icon here).
  var savedTheme = localStorage.getItem(THEME_KEY) || 'light';
  applyTheme(savedTheme);

  if (themeToggle) {
    themeToggle.addEventListener('click', function () {
      var current = html.classList.contains('dark') ? 'dark' : 'light';
      var next    = current === 'dark' ? 'light' : 'dark';
      localStorage.setItem(THEME_KEY, next);
      applyTheme(next);
    });
  }

  // ── 2. Sidebar Toggle (mobile) ──────────────────────────────────────────────

  var hamburger = document.getElementById('hamburger-btn');
  var sidebar   = document.getElementById('sidebar');
  var overlay   = document.getElementById('sidebar-overlay');

  function openSidebar() {
    if (sidebar)  sidebar.classList.add('open');
    if (overlay)  overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (sidebar)  sidebar.classList.remove('open');
    if (overlay)  overlay.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (hamburger) hamburger.addEventListener('click', openSidebar);
  if (overlay)   overlay.addEventListener('click', closeSidebar);

  // Close sidebar on Escape key
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSidebar();
  });

  // ── 3. Password Toggle ───────────────────────────────────────────────────────

  var pwdToggle = document.getElementById('pwd-toggle');
  var pwdInput  = document.getElementById('password');

  if (pwdToggle && pwdInput) {
    pwdToggle.addEventListener('click', function () {
      var isText = pwdInput.type === 'text';
      pwdInput.type = isText ? 'password' : 'text';
      this.innerHTML = isText
        ? '&#128065;'   // eye icon
        : '&#128683;';  // eye-off icon
    });
  }

  // ── 4. Login Form: Loading State ─────────────────────────────────────────────

  var loginForm = document.getElementById('login-form');
  var loginBtn  = document.getElementById('login-btn');

  if (loginForm && loginBtn) {
    loginForm.addEventListener('submit', function () {
      loginBtn.classList.add('loading');
      loginBtn.disabled = true;
    });
  }

  // ── 5. Auto-dismiss alerts ────────────────────────────────────────────────────

  var alerts = document.querySelectorAll('.alert[data-auto-dismiss]');
  alerts.forEach(function (alert) {
    var delay = parseInt(alert.dataset.autoDismiss, 10) || 4000;
    setTimeout(function () {
      alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
      alert.style.opacity    = '0';
      alert.style.transform  = 'translateY(-8px)';
      setTimeout(function () { alert.remove(); }, 500);
    }, delay);
  });

  // ── 6. Active nav item highlight ─────────────────────────────────────────────

  var currentPath = window.location.pathname;
  document.querySelectorAll('.nav-item[href]').forEach(function (link) {
    if (link.getAttribute('href') === currentPath) {
      link.classList.add('active');
    }
  });

});
