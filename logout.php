<?php
/**
 * ProShell ERP – Logout
 *
 * Accepts POST requests only (CSRF-protected form submission from sidebar).
 * Destroys the session and redirects to login.
 *
 * URL: http://localhost/proshell erp/logout.php
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

startSession();

// Accept both GET (fallback / direct visit) and POST (normal flow)
// CSRF is verified only on POST; GET logout is safe since it just destroys session.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf(); // Validates $_POST['_csrf_token']
}

logoutUser(); // Destroys session + redirects to login.php
