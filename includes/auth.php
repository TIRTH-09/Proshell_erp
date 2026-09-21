<?php
/**
 * ProShell ERP – Authentication Helpers
 *
 * Centralises all session/auth logic.
 * Every protected page must call requireLogin() at the top.
 * Admin-only pages must also call requireRole(ROLE_ADMIN).
 */

require_once __DIR__ . '/../config/config.php';

// ─── Session Bootstrap ────────────────────────────────────────────────────────

/**
 * Start the session (idempotent – safe to call multiple times).
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);

        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,   // Set to true on HTTPS production
            'httponly' => true,    // Prevent JS access to session cookie
            'samesite' => 'Strict',
        ]);

        session_start();
    }
}

// ─── Login State ─────────────────────────────────────────────────────────────

/**
 * Check whether the current visitor has an active session.
 */
function isLoggedIn(): bool
{
    startSession();
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

/**
 * Get a value from the current session (safe – returns null if missing).
 */
function sessionGet(string $key): mixed
{
    startSession();
    return $_SESSION[$key] ?? null;
}

/**
 * Redirect to login if not authenticated.
 * Call this at the TOP of every protected page.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Restrict a page to a specific role (or array of roles).
 * Call AFTER requireLogin().
 *
 * @param string|string[] $allowedRoles
 */
function requireRole(string|array $allowedRoles): void
{
    requireLogin();

    $currentRole = sessionGet('role');
    $allowed     = (array) $allowedRoles;

    if (!in_array($currentRole, $allowed, true)) {
        // Worker tried to access admin page → redirect to their dashboard
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

// ─── Login / Logout ──────────────────────────────────────────────────────────

/**
 * Persist a successful login into the session.
 *
 * @param array $user  Row from the `users` table
 */
function loginUser(array $user): void
{
    startSession();

    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];
}

/**
 * Destroy the session and redirect to login.
 */
function logoutUser(): void
{
    startSession();
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// ─── Role Helpers ─────────────────────────────────────────────────────────────

/**
 * Returns the correct dashboard URL for the currently logged-in user.
 */
function getDashboardUrl(): string
{
    $role = sessionGet('role');

    return match ($role) {
        ROLE_ADMIN => BASE_URL . '/views/admin/dashboard.php',
        default    => BASE_URL . '/views/worker/dashboard.php',
    };
}

/**
 * Returns a human-readable label for a role constant.
 */
function getRoleLabel(string $role): string
{
    return match ($role) {
        ROLE_ADMIN       => 'Administrator',
        ROLE_PRODUCTION1 => 'Production Worker 1',
        ROLE_PRODUCTION2 => 'Production Worker 2',
        default          => ucfirst($role),
    };
}
