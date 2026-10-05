<?php
/**
 * ProShell ERP – Application Configuration
 * 
 * All environment-specific settings live here.
 * Do NOT hardcode credentials anywhere else in the project.
 */

// ─── Database ────────────────────────────────────────────────────────────────

// --- Localhost Connection (Uncomment to use locally) ---
/*
define('DB_HOST',     'localhost');
define('DB_PORT',     '3306');
define('DB_NAME',     'proshell_erp');
define('DB_USER',     'root');
define('DB_PASS',     '');
define('DB_CHARSET',  'utf8mb4');
*/

// --- InfinityFree Hosting Connection (Currently Active) ---
// NOTE: Replace 'sqlXXX.epizy.com' and 'if0_43093065_dbname' with the exact values from your InfinityFree vPanel -> MySQL Databases
define('DB_HOST',     'sql105.infinityfree.com'); 
define('DB_PORT',     '3306');
define('DB_NAME',     'if0_43093065_erp');
define('DB_USER',     'if0_43093065');
define('DB_PASS',     'proshell2916k');          
define('DB_CHARSET',  'utf8mb4');

// ─── Application ─────────────────────────────────────────────────────────────
define('APP_NAME',    'ProShell ERP');
define('APP_VERSION', '1.0.0');
define('APP_ROOT',    dirname(__DIR__)); // Absolute path to project root

// Base URL — auto-detected so the app works on both Localhost and InfinityFree
$is_https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
$protocol = $is_https ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_dirname = dirname($_SERVER['SCRIPT_NAME']);
$dir = ($script_dirname === '/' || $script_dirname === '\\') ? '' : str_replace('\\', '/', $script_dirname);
// Remove trailing slashes just in case
$dir = rtrim($dir, '/');

// If we are included from a deeper directory, we might want to just set it manually if auto-detect fails
// But since routing goes through index.php usually, this works. For this project, we'll use a simpler auto-detect:
// Let's assume the project folder on localhost is /proshell erp, and on production it's the root.
$request_uri_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (strpos($request_uri_path, '/proshell erp') === 0) {
    define('BASE_URL', $protocol . $host . '/proshell erp');
} else {
    define('BASE_URL', $protocol . $host);
}

// ─── Session ─────────────────────────────────────────────────────────────────
define('SESSION_NAME',    'proshell_session');
define('SESSION_LIFETIME', 3600); // 1 hour in seconds

// ─── Roles ───────────────────────────────────────────────────────────────────
define('ROLE_ADMIN',        'admin');
define('ROLE_PRODUCTION1',  'production1');
define('ROLE_PRODUCTION2',  'production2');

// Roles that are considered "worker" roles (can use worker dashboard)
define('WORKER_ROLES', [ROLE_PRODUCTION1, ROLE_PRODUCTION2]);
