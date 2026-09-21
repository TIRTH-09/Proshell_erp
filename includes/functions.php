<?php
/**
 * ProShell ERP – Shared Utility Functions
 *
 * General-purpose helpers used across the application.
 */

/**
 * Sanitise a string for safe HTML output (XSS prevention).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect to a URL and immediately stop execution.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Format a MySQL TIMESTAMP for display.
 * Returns a human-readable local date/time string.
 */
function formatDateTime(string $timestamp, string $format = 'd M Y, H:i'): string
{
    try {
        $dt = new DateTimeImmutable($timestamp);
        return $dt->format($format);
    } catch (Exception) {
        return $timestamp;
    }
}

/**
 * Returns the current date/time string for DB inserts.
 */
function nowDb(): string
{
    return (new DateTimeImmutable())->format('Y-m-d H:i:s');
}

/**
 * Simple CSRF token generator / validator.
 * Tokens are stored in the session under $_SESSION['_csrf_token'].
 */
function csrfToken(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $submitted = $_POST['_csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $submitted)) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
    }
}
