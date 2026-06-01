<?php
// ============================================================
// Authentication & Session Helpers
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require user to be logged in, redirect to login if not.
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }
}

/**
 * Require user to have a specific role (or one of several roles).
 * @param string|array $roles
 */
function require_role($roles) {
    require_login();
    $roles = (array)$roles;
    if (!in_array($_SESSION['role'], $roles)) {
        // Log unauthorized access attempt
        header('Location: ' . BASE_URL . '/login.php?error=unauthorized');
        exit();
    }
}

/**
 * Check if user is logged in.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user's role.
 */
function current_role() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user's ID.
 */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get dashboard URL based on role.
 */
function get_dashboard_url($role = null) {
    $role = $role ?? current_role();
    $map = [
        'student'          => BASE_URL . '/student/dashboard.php',
        'attendant'        => BASE_URL . '/attendant/dashboard.php',
        'munshi'           => BASE_URL . '/munshi/dashboard.php',
        'assistant_super'  => BASE_URL . '/assistant_super/dashboard.php',
        'warden'           => BASE_URL . '/warden/dashboard.php',
        'superintendent'   => BASE_URL . '/superintendent/dashboard.php',
    ];
    return $map[$role] ?? BASE_URL . '/login.php';
}

/**
 * Redirect to the current user's dashboard.
 */
function redirect_to_dashboard() {
    header('Location: ' . get_dashboard_url());
    exit();
}

/**
 * Get role display name.
 */
function role_label($role = null) {
    $role = $role ?? current_role();
    $map = [
        'student'          => 'Student',
        'attendant'        => 'Attendant',
        'munshi'           => 'Munshi',
        'assistant_super'  => 'Assistant Superintendent',
        'warden'           => 'Hall Warden',
        'superintendent'   => 'Superintendent',
    ];
    return $map[$role] ?? ucfirst($role);
}
