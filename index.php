<?php
/**
 * ProShell ERP – Application Entry Point (index.php)
 *
 * This file acts as the main router for root URL access.
 * It simply redirects the user to the appropriate location
 * based on their session state.
 *
 * URL: http://localhost/proshell erp/
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

startSession();

if (isLoggedIn()) {
    // Redirect to the correct dashboard based on role
    header('Location: ' . getDashboardUrl());
} else {
    // Not logged in → show login
    header('Location: ' . BASE_URL . '/login.php');
}

exit;
