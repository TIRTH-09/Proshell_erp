<?php
/**
 * ProShell ERP – Authentication Helpers
 *
 * Centralises all session/auth logic.
 * Every protected page must call requireLogin() at the top.
 * Admin-only pages must also call requireRole(ROLE_ADMIN).
 *
 * v1.2.0 – Added concurrent-login protection via user_sessions table.
 *           One account = one active session at any time.
 *           Sessions expire after 30 minutes of inactivity.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';

// ─── Constants ────────────────────────────────────────────────────────────────

/** Inactivity window in seconds before a server-side session is treated as expired. */
define('SESSION_INACTIVITY_TIMEOUT', 1800); // 30 minutes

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
 * Check whether the current visitor has an active PHP session.
 */
function isLoggedIn(): bool
{
    startSession();
    return isset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['_session_token']);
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
 * Redirect to login if not authenticated, and verify the server-side
 * session record is still valid. Call this at the TOP of every protected page.
 */
function requireLogin(): void
{
    startSession();

    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    // Verify the server-side session is still valid and touch last_activity
    $validation = validateAndTouchActiveSession(
        (int) $_SESSION['user_id'],
        $_SESSION['_session_token']
    );

    if (!$validation['valid']) {
        // Session has been superseded or expired – destroy local session and redirect
        $_SESSION = [];
        session_destroy();
        $reason = urlencode($validation['reason'] ?? 'session_expired');
        header('Location: ' . BASE_URL . '/login.php?expired=' . $reason);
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
 * Persist a successful login into the PHP session and create the
 * server-side active session record.
 *
 * @param array $user  Row from the `users` table
 */
function loginUser(array $user): void
{
    startSession();

    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true);

    // Generate a cryptographically secure random token for this session
    $rawToken = bin2hex(random_bytes(32)); // 64-char hex string

    $_SESSION['user_id']        = $user['id'];
    $_SESSION['username']       = $user['username'];
    $_SESSION['full_name']      = $user['full_name'];
    $_SESSION['role']           = $user['role'];
    $_SESSION['_session_token'] = $rawToken; // Raw token – kept only in PHP session

    // Write the server-side record (hashed token only)
    createActiveSession((int) $user['id'], $rawToken);
}

/**
 * Destroy the session and redirect to login.
 * Only invalidates the session owned by the CURRENT browser (safe with token check).
 */
function logoutUser(): void
{
    startSession();

    $userId   = $_SESSION['user_id']        ?? null;
    $rawToken = $_SESSION['_session_token'] ?? null;

    if ($userId && $rawToken) {
        destroyActiveSession((int) $userId, $rawToken);
    }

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

// ─── Server-Side Session Management ──────────────────────────────────────────

/**
 * Hash a raw session token for safe DB storage.
 * Uses SHA-256 – no need for bcrypt here (the token is already random).
 */
function hashSessionToken(string $rawToken): string
{
    return hash('sha256', $rawToken);
}

/**
 * Check whether the given user already has an active, non-expired server-side
 * session (owned by a different browser / device).
 *
 * Returns:
 *   ['has_active' => false]  – no active session (or expired) → login allowed
 *   ['has_active' => true]   – active session exists → reject login
 */
function checkExistingActiveSession(int $userId): array
{
    try {
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT session_token, TIMESTAMPDIFF(SECOND, last_activity, NOW()) AS age_seconds
             FROM   user_sessions
             WHERE  user_id = :uid
             LIMIT  1'
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['has_active' => false];
        }

        // Check inactivity timeout (using MySQL time to avoid timezone mismatch)
        if ($row['age_seconds'] > SESSION_INACTIVITY_TIMEOUT) {
            // Stale – clean it up and allow new login
            $del = $db->prepare('DELETE FROM user_sessions WHERE user_id = :uid');
            $del->execute([':uid' => $userId]);
            return ['has_active' => false];
        }

        // An active, non-expired session exists on another device
        return ['has_active' => true];

    } catch (PDOException $e) {
        error_log('[ProShell ERP] checkExistingActiveSession error: ' . $e->getMessage());
        // Fail open – allow login if we cannot check (avoids permanent lockout)
        return ['has_active' => false];
    }
}

/**
 * Atomically create (or replace) the active session record for a user.
 *
 * Uses INSERT … ON DUPLICATE KEY UPDATE so that two simultaneous login
 * requests cannot both create separate rows for the same user_id –
 * the UNIQUE KEY uq_user_session ensures only one survives.
 *
 * @param int    $userId   users.id
 * @param string $rawToken The raw token from PHP session (we hash before storing)
 */
function createActiveSession(int $userId, string $rawToken): void
{
    $tokenHash = hashSessionToken($rawToken);

    try {
        $db   = getDB();
        $stmt = $db->prepare(
            'INSERT INTO user_sessions (user_id, session_token, last_activity, created_at)
             VALUES (:uid, :token, NOW(), NOW())
             ON DUPLICATE KEY UPDATE
                 session_token = VALUES(session_token),
                 last_activity = VALUES(last_activity),
                 created_at    = VALUES(created_at)'
        );
        $stmt->execute([':uid' => $userId, ':token' => $tokenHash]);
    } catch (PDOException $e) {
        error_log('[ProShell ERP] createActiveSession error: ' . $e->getMessage());
    }
}

/**
 * Validate that the PHP session's token matches the DB record AND the session
 * is still within the inactivity window.  If valid, updates last_activity.
 *
 * Returns ['valid' => bool, 'reason' => string|null]
 */
function validateAndTouchActiveSession(int $userId, string $rawToken): array
{
    $tokenHash = hashSessionToken($rawToken);

    try {
        $db   = getDB();

        // Fetch the current DB record
        $stmt = $db->prepare(
            'SELECT session_token, TIMESTAMPDIFF(SECOND, last_activity, NOW()) AS age_seconds
             FROM   user_sessions
             WHERE  user_id = :uid
             LIMIT  1'
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['valid' => false, 'reason' => 'session_not_found'];
        }

        // Token mismatch → another login replaced this session
        if (!hash_equals($row['session_token'], $tokenHash)) {
            return ['valid' => false, 'reason' => 'session_superseded'];
        }

        // Check inactivity timeout (using MySQL time to avoid timezone mismatch)
        if ($row['age_seconds'] > SESSION_INACTIVITY_TIMEOUT) {
            $del = $db->prepare('DELETE FROM user_sessions WHERE user_id = :uid');
            $del->execute([':uid' => $userId]);
            return ['valid' => false, 'reason' => 'session_expired'];
        }

        // Session is valid – touch last_activity (rate-limited to every 60s to reduce writes)
        if ($row['age_seconds'] > 60) {
            $upd = $db->prepare(
                'UPDATE user_sessions
                 SET    last_activity = NOW()
                 WHERE  user_id = :uid AND session_token = :token'
            );
            $upd->execute([':uid' => $userId, ':token' => $tokenHash]);
        }

        return ['valid' => true];

    } catch (PDOException $e) {
        error_log('[ProShell ERP] validateAndTouchActiveSession error: ' . $e->getMessage());
        // Fail open on DB error to avoid locking users out
        return ['valid' => true];
    }
}

/**
 * Destroy only the active session record that belongs to the current browser.
 * Compares the token hash before deleting so a later login on another device
 * is not accidentally invalidated.
 *
 * @param int    $userId
 * @param string $rawToken  The raw token from $_SESSION['_session_token']
 */
function destroyActiveSession(int $userId, string $rawToken): void
{
    $tokenHash = hashSessionToken($rawToken);

    try {
        $db   = getDB();
        $stmt = $db->prepare(
            'DELETE FROM user_sessions
             WHERE  user_id       = :uid
             AND    session_token = :token'
        );
        $stmt->execute([':uid' => $userId, ':token' => $tokenHash]);
    } catch (PDOException $e) {
        error_log('[ProShell ERP] destroyActiveSession error: ' . $e->getMessage());
    }
}
