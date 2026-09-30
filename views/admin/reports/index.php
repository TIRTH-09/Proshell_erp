<?php
/**
 * ProShell ERP – Production Reports (Admin Only)
 *
 * Server-side access control: Admin role only.
 * Production 1 and Production 2 are denied access to this page.
 * v1.3.0 – Module placeholder with correct role guard.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

// Hard deny: only Admin may reach this page.
// Production 1 / Production 2 are redirected to their own dashboard.
requireLogin();
requireRole(ROLE_ADMIN);

// Redirect admin to dashboard until this module is implemented.
header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
exit;
