<?php
/**
 * Activity Logger — call from any backend file
 * 
 * Usage:
 *   include "activity_log_helper.php";
 *   logActivity('CREATE', 'sale', $salesId, 'Placed order for Rs. 5000');
 */

function logActivity($action, $entity, $entityId = null, $details = null) {
    // Get session info if available
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $userId   = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
    $username = isset($_SESSION['username']) ? Database::$connection->real_escape_string($_SESSION['username']) : 'system';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    $action   = Database::$connection->real_escape_string($action);
    $entity   = Database::$connection->real_escape_string($entity);
    $entityId = $entityId !== null ? "'" . Database::$connection->real_escape_string($entityId) . "'" : "NULL";
    $details  = $details !== null ? "'" . Database::$connection->real_escape_string($details) . "'" : "NULL";
    $userCol  = $userId !== null ? $userId : "NULL";

    Database::iud("INSERT INTO activity_log (user_id, username, action, entity, entity_id, details, ip_address) 
                   VALUES ($userCol, '$username', '$action', '$entity', $entityId, $details, '$ip')");
}
