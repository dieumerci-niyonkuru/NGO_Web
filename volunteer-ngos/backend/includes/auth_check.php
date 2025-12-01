<?php
require_once '../config/config.php';

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        sendResponse(['success' => false, 'message' => 'Unauthorized']);
    }
    return [
        'user_id' => $_SESSION['user_id'],
        'user_role' => $_SESSION['user_role'],
        'user_name' => $_SESSION['user_name']
    ];
}

function requireRole($allowedRoles) {
    $user = checkAuth();
    
    if (!in_array($user['user_role'], $allowedRoles)) {
        http_response_code(403);
        sendResponse(['success' => false, 'message' => 'Forbidden']);
    }
    
    return $user;
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Check if user is NGO
function isNGO() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'ngo';
}

// Check if user is volunteer
function isVolunteer() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'volunteer';
}
?>