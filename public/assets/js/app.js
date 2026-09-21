/**
 * ProShell ERP – Global JavaScript
 * Version: 1.0.0
 */

document.addEventListener('DOMContentLoaded', function () {

  // ── Sidebar Toggle (mobile) ─────────────────────────────────────────────────
  const hamburger = document.getElementById('hamburger-btn');
  const sidebar   = document.getElementById('sidebar');
  const overlay   = document.getElementById('sidebar-overlay');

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

  // ── Password Toggle ──────────────────────────────────────────────────────────
  const pwdToggle = document.getElementById('pwd-toggle');
  const pwdInput  = document.getElementById('password');

  if (pwdToggle && pwdInput) {
    pwdToggle.addEventListener('click', function () {
      const isText = pwdInput.type === 'text';
      pwdInput.type = isText ? 'password' : 'text';
      this.innerHTML = isText
        ? '&#128065;'   // eye icon
        : '&#128683;';  // eye-off icon
    });
  }

  // ── Login Form: Loading State ─────────────────────────────────────────────────
  const loginForm = document.getElementById('login-form');
  const loginBtn  = document.getElementById('login-btn');

  if (loginForm && loginBtn) {
    loginForm.addEventListener('submit', function () {
      loginBtn.classList.add('loading');
      loginBtn.disabled = true;
    });
  }

  // ── Auto-dismiss alerts ───────────────────────────────────────────────────────
  const alerts = document.querySelectorAll('.alert[data-auto-dismiss]');
  alerts.forEach(function (alert) {
    const delay = parseInt(alert.dataset.autoDismiss, 10) || 4000;
    setTimeout(function () {
      alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
      alert.style.opacity    = '0';
      alert.style.transform  = 'translateY(-8px)';
      setTimeout(function () { alert.remove(); }, 500);
    }, delay);
  });

  // ── Active nav item highlight ─────────────────────────────────────────────────
  const currentPath = window.location.pathname;
  document.querySelectorAll('.nav-item[href]').forEach(function (link) {
    if (link.getAttribute('href') === currentPath) {
      link.classList.add('active');
    }
  });

});
