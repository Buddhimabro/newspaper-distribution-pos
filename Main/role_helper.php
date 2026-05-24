<?php
/**
 * Role-check helper — include in any backend file that needs role enforcement.
 * 
 * Role hierarchy: admin > manager > operator
 *   - admin:    Full access (everything)
 *   - manager:  All operational features (products, stock, dealers, reports, daily summary)
 *              but NO access to Settings (logo/name/print header) or User Management
 *   - operator: Billing, returns, payments, reports only
 * 
 * Usage:
 *   include "role_helper.php";
 *   requireRole('admin');   // admin only (settings, user management)
 *   requireRole('manager'); // manager + admin (products, stock, dealers, etc.)
 *   requireRole('operator');// anyone logged in
 */

// Role power levels (higher = more access)
function getRolePower($role) {
    $levels = ['operator' => 1, 'manager' => 2, 'admin' => 3];
    return $levels[$role] ?? 0;
}

function requireRole($requiredRole) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }
    
    $userRole = $_SESSION['role'] ?? 'operator';
    $userPower = getRolePower($userRole);
    $requiredPower = getRolePower($requiredRole);
    
    if ($userPower >= $requiredPower) {
        return true;
    }
    
    header('Content-Type: application/json');
    $roleLabel = ucfirst($requiredRole);
    echo json_encode(['success' => false, 'message' => "Access denied. $roleLabel privileges required."]);
    exit;
}

function isAdmin() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    return ($_SESSION['role'] ?? 'operator') === 'admin';
}

function isManagerOrAbove() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    return getRolePower($_SESSION['role'] ?? 'operator') >= 2;
}
