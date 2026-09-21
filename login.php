<?php
/**
 * ProShell ERP – Login Entry Point
 *
 * Thin wrapper that delegates to the login view.
 * URL: http://localhost/proshell erp/login.php
 */

require_once __DIR__ . '/config/config.php';

// The view handles all login logic (GET + POST) internally.
require_once __DIR__ . '/views/auth/login.php';
