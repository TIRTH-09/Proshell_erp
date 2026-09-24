<?php
/**
 * ProShell ERP – Application Configuration
 * 
 * All environment-specific settings live here.
 * Do NOT hardcode credentials anywhere else in the project.
 */

// ─── Database ────────────────────────────────────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_PORT',     '3306');
define('DB_NAME',     'proshell_erp');
define('DB_USER',     'root');
define('DB_PASS',     '');          // Change this on production
define('DB_CHARSET',  'utf8mb4');

// ─── Application ─────────────────────────────────────────────────────────────
define('APP_NAME',    'ProShell ERP');
define('APP_VERSION', '1.0.0');
define('APP_ROOT',    dirname(__DIR__)); // Absolute path to project root

// Base URL — auto-detected so the app works on both:
//   • http://localhost/proshell erp          (on this PC)
//   • http://10.215.38.204/proshell erp      (phone / tablet on same WiFi)
$_detected_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', 'http://' . $_detected_host . '/proshell erp');

// ─── Session ─────────────────────────────────────────────────────────────────
define('SESSION_NAME',    'proshell_session');
define('SESSION_LIFETIME', 3600); // 1 hour in seconds

// ─── Roles ───────────────────────────────────────────────────────────────────
define('ROLE_ADMIN',        'admin');
define('ROLE_PRODUCTION1',  'production1');
define('ROLE_PRODUCTION2',  'production2');

// Roles that are considered "worker" roles (can use worker dashboard)
define('WORKER_ROLES', [ROLE_PRODUCTION1, ROLE_PRODUCTION2]);
