/**
 * ProShell ERP – Global JavaScript
 * Version: 1.0.0
 */

// ── Dark Mode: must be global so sidebar onclick can call it ─────────────────

var DARK_CSS = [
  'html.dark-mode, html.dark-mode body { background-color: #0f172a !important; color: #e2e8f0 !important; }',
  'html.dark-mode .main-wrapper { background-color: #0f172a !important; }',
  'html.dark-mode .card { background-color: #1e293b !important; border-color: #334155 !important; color: #e2e8f0 !important; }',
  'html.dark-mode .card-header { background-color: #1e293b !important; border-color: #334155 !important; }',
  'html.dark-mode .card-body { background-color: #1e293b !important; }',
  'html.dark-mode .top-header { background-color: #1e293b !important; border-color: #334155 !important; }',
  'html.dark-mode footer { background-color: #1e293b !important; border-color: #334155 !important; }',
  'html.dark-mode .page-title { color: #f8fafc !important; }',
  'html.dark-mode .page-subtitle { color: #94a3b8 !important; }',
  'html.dark-mode .card-title { color: #f1f5f9 !important; }',
  'html.dark-mode table { color: #e2e8f0 !important; }',
  'html.dark-mode th, html.dark-mode td { color: #e2e8f0 !important; border-color: #334155 !important; }',
  'html.dark-mode tr { border-color: #334155 !important; }',
  'html.dark-mode input, html.dark-mode select, html.dark-mode textarea { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #475569 !important; }',
  'html.dark-mode input:disabled { background-color: #1e293b !important; color: #64748b !important; }',
  'html.dark-mode label { color: #cbd5e1 !important; }',
  'html.dark-mode .form-input { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #475569 !important; }',
  'html.dark-mode .btn-secondary { background-color: #334155 !important; color: #e2e8f0 !important; border-color: #475569 !important; }',
  'html.dark-mode .module-card { background-color: #1e293b !important; border-color: #334155 !important; }',
  'html.dark-mode .module-card:hover { background-color: #293548 !important; }',
  'html.dark-mode .module-name { color: #f1f5f9 !important; }',
  'html.dark-mode .module-desc { color: #94a3b8 !important; }',
  'html.dark-mode .module-icon { background-color: #293548 !important; }',
  'html.dark-mode .alert-info { background-color: #1e3a8a !important; color: #bfdbfe !important; border-color: #1e40af !important; }',
  'html.dark-mode .alert-error { background-color: #450a0a !important; color: #fecaca !important; border-color: #7f1d1d !important; }',
  'html.dark-mode [style*="background:#fff"], html.dark-mode [style*="background-color:#fff"] { background-color: #1e293b !important; }',
  'html.dark-mode [style*="background:#f8fafc"] { background-color: #1e293b !important; }',
  'html.dark-mode [style*="background:#f1f5f9"] { background-color: #0f172a !important; }',
  'html.dark-mode [style*="background:#eff6ff"], html.dark-mode [style*="background:#faf5ff"], html.dark-mode [style*="background:#f0f4f8"] { background-color: #1e3a8a !important; }',
  'html.dark-mode [style*="color:#0f172a"] { color: #f1f5f9 !important; }',
  'html.dark-mode [style*="color:#1e293b"] { color: #e2e8f0 !important; }',
  'html.dark-mode [style*="color:#475569"] { color: #cbd5e1 !important; }',
  'html.dark-mode [style*="color:#64748b"] { color: #94a3b8 !important; }',
  'html.dark-mode [style*="border-bottom:1px solid #e2e8f0"], html.dark-mode [style*="border:1px solid #e2e8f0"], html.dark-mode [style*="border-top:1px solid #e2e8f0"] { border-color: #334155 !important; }',
  'html.dark-mode select option { background-color: #1e293b !important; color: #f1f5f9 !important; }',
  'html.dark-mode .login-page { background: linear-gradient(135deg,#0f172a,#1e293b) !important; }',
  'html.dark-mode .login-card { background-color: #1e293b !important; }',
  'html.dark-mode .login-title, html.dark-mode .login-subtitle, html.dark-mode .login-form-title, html.dark-mode .login-form-sub { color: #f1f5f9 !important; }',
  'html.dark-mode .login-footer p { color: #64748b !important; }',
  'html.dark-mode .form-control { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #475569 !important; }',
  'html.dark-mode .header-user-pill { background-color: #0f172a !important; border-color: #334155 !important; }',
  'html.dark-mode .header-user-name { color: #f1f5f9 !important; }',
].join('\n');

function ProShellApplyDark() {
  if (!document.getElementById('dark-mode-inject')) {
    var s = document.createElement('style');
    s.id = 'dark-mode-inject';
    s.textContent = DARK_CSS;
    document.head.appendChild(s);
  }
  document.documentElement.classList.add('dark-mode');
}

function ProShellRemoveDark() {
  var s = document.getElementById('dark-mode-inject');
  if (s) s.remove();
  document.documentElement.classList.remove('dark-mode');
}

function ProShellToggleDark() {
  var isDark = document.documentElement.classList.contains('dark-mode');
  if (isDark) {
    ProShellRemoveDark();
    localStorage.setItem('proshell_theme', 'light');
  } else {
    ProShellApplyDark();
    localStorage.setItem('proshell_theme', 'dark');
  }
  // Update button icon/label
  var icon  = document.getElementById('theme-toggle-icon');
  var label = document.getElementById('theme-toggle-label');
  if (icon && label) {
    var nowDark = document.documentElement.classList.contains('dark-mode');
    icon.className   = nowDark ? 'bi bi-brightness-high' : 'bi bi-moon';
    label.textContent = nowDark ? 'Light Mode' : 'Dark Mode';
  }
}

// Apply on page load if preference is saved
(function() {
  if (localStorage.getItem('proshell_theme') === 'dark') {
    ProShellApplyDark();
    // Sync button after DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
      var icon  = document.getElementById('theme-toggle-icon');
      var label = document.getElementById('theme-toggle-label');
      if (icon)  icon.className    = 'bi bi-brightness-high';
      if (label) label.textContent = 'Light Mode';
    });
  }
})();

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

  // ── Dark Mode Toggle ──────────────────────────────────────────────────────────
  
  // Apply saved theme immediately to prevent flash (also done in inline script ideally, but doing here as fallback)
  if (localStorage.getItem('proshell_theme') === 'dark') {
    document.documentElement.classList.add('dark-mode');
  }

  function createDarkModeToggle() {
    const toggleBtn = document.createElement('button');
    toggleBtn.id = 'theme-toggle';
    toggleBtn.className = 'btn btn-secondary';
    toggleBtn.style.display = 'inline-flex';
    toggleBtn.style.alignItems = 'center';
    toggleBtn.style.gap = '6px';
    toggleBtn.style.padding = '6px 12px';
    toggleBtn.style.marginRight = '12px';
    toggleBtn.style.cursor = 'pointer';
    
    function updateBtnUI() {
      if (document.documentElement.classList.contains('dark-mode')) {
        toggleBtn.innerHTML = '<i class="bi bi-brightness-high"></i> <span style="font-size:0.75rem;">Light Mode</span>';
      } else {
        toggleBtn.innerHTML = '<i class="bi bi-moon"></i> <span style="font-size:0.75rem;">Dark Mode</span>';
      }
    }
    
    updateBtnUI();

    toggleBtn.addEventListener('click', function() {
      document.documentElement.classList.toggle('dark-mode');
      const isDark = document.documentElement.classList.contains('dark-mode');
      localStorage.setItem('proshell_theme', isDark ? 'dark' : 'light');
      updateBtnUI();
    });

    return toggleBtn;
  }

  const toggleBtn = createDarkModeToggle();

  // Try to place it in the top header (Admin/Worker dashboards)
  const topHeaderRight = document.querySelector('.top-header-right');
  if (topHeaderRight) {
    topHeaderRight.insertBefore(toggleBtn, topHeaderRight.firstChild);
  } else {
    // Fallback for login page
    const loginHeader = document.querySelector('.login-header');
    if (loginHeader) {
      toggleBtn.style.position = 'absolute';
      toggleBtn.style.top = '16px';
      toggleBtn.style.right = '16px';
      toggleBtn.style.marginRight = '0';
      loginHeader.parentElement.style.position = 'relative';
      loginHeader.parentElement.appendChild(toggleBtn);
    }
  }

});
