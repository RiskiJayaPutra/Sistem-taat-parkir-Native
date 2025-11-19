<?php
// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/path.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Check if user has specific role
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

// Require specific role
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        redirect('login.php?error=unauthorized');
    }
}

// Get current user
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nama' => $_SESSION['nama'] ?? $_SESSION['username'],
        'role' => $_SESSION['role']
    ];
}

// Logout
function logout() {
    session_unset();
    session_destroy();
    redirect('login.php');
}
?>
