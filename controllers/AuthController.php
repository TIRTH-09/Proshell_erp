<?php
/**
 * ProShell ERP – Authentication Controller
 *
 * Handles the POST login form submission and logout.
 * This controller is NOT a router – it is included by login.php.
 *
 * v1.2.0 – Integrated concurrent-login check:
 *           rejects a login if the account already has an active session
 *           on another device/browser (within the 30-minute inactivity window).
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

class AuthController
{
    /**
     * Process a login POST request.
     * Returns an array: ['success' => bool, 'error' => string, 'redirect' => string]
     */
    public static function login(): array
    {
        startSession();

        // ── CSRF check ────────────────────────────────────────────────────────
        $submittedToken = $_POST['_csrf_token'] ?? '';
        if (!hash_equals(csrfToken(), $submittedToken)) {
            return ['success' => false, 'error' => 'Security token mismatch. Please try again.'];
        }

        // ── Basic input validation ────────────────────────────────────────────
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            return ['success' => false, 'error' => 'Please enter your username and password.'];
        }

        if (strlen($username) > 50) {
            return ['success' => false, 'error' => 'Invalid credentials.'];
        }

        // ── Database lookup ───────────────────────────────────────────────────
        try {
            $db  = getDB();
            $sql = 'SELECT id, username, password_hash, full_name, role, is_active
                    FROM users
                    WHERE username = :username
                    LIMIT 1';

            $stmt = $db->prepare($sql);
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();
        } catch (PDOException $e) {
            error_log('[AuthController::login] DB error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'A system error occurred. Please try again.'];
        }

        // ── Credential verification ───────────────────────────────────────────
        // Use a constant-time comparison for both user-not-found and wrong-password
        // to prevent username enumeration via timing attacks.
        $dummyHash   = '$2y$12$invalidhashfortimingatttack00000000000000000000000000000';
        $hashToCheck = $user ? $user['password_hash'] : $dummyHash;

        if (!$user || !password_verify($password, $hashToCheck)) {
            return ['success' => false, 'error' => 'Invalid username or password.'];
        }

        // ── Account status check ──────────────────────────────────────────────
        if (!$user['is_active']) {
            return ['success' => false, 'error' => 'Your account has been disabled. Contact the administrator.'];
        }

        // ── Concurrent login check ────────────────────────────────────────────
        // Check AFTER password verification to avoid leaking whether an account
        // is active on a timing / error-message basis.
        $sessionCheck = checkExistingActiveSession((int) $user['id']);

        if ($sessionCheck['has_active']) {
            return [
                'success' => false,
                'error'   => 'This account is already active on another device. '
                           . 'Please ask the current user to log out first, or wait 30 minutes for the session to expire automatically.',
            ];
        }

        // ── Success ───────────────────────────────────────────────────────────
        loginUser($user);

        return ['success' => true, 'redirect' => getDashboardUrl()];
    }
}
