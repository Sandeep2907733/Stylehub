<?php
// admin/auth.php
// ─────────────────────────────────────────────────────────────────────────────
// Drop this require at the top of every admin page (after require '../db.php').
// It checks for a valid admin session and redirects to the login page if absent.
// ─────────────────────────────────────────────────────────────────────────────

if (session_status() === PHP_SESSION_NONE) session_start();

/**
 * Returns true if an admin is currently logged in.
 */
function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id'], $_SESSION['admin_email']);
}

/**
 * Redirects to the admin login page if no admin session exists.
 * Stores the requested URL so we can send them back after login.
 */
function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit;
    }
}

/**
 * Destroys the admin session cleanly.
 */
function logoutAdmin(): void {
    // Only clear admin keys — leave customer session untouched if same session
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_name'],
        $_SESSION['admin_email'],
        $_SESSION['admin_redirect']
    );
}