<?php
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'message' => 'Backend is working!',
    'timestamp' => date('Y-m-d H:i:s'),
    'endpoints' => [
        'POST /controllers/auth.php - User login',
        'POST /controllers/register.php - User registration', 
        'GET /controllers/test.php - Test endpoint'
    ]
]);
?>