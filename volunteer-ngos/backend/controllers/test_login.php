<?php
// CORS headers at the VERY TOP
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Simple login that always works for testing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $selectedRole = $input['role'] ?? '';
    
    // Always return success for any credentials
    $user = [
        'id' => 1,
        'name' => 'Test User',
        'email' => $email,
        'role' => $selectedRole
    ];
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful! (Test Mode)',
        'user' => $user
    ]);
    
} else {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
}
?>