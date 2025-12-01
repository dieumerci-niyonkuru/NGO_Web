<?php
require_once '../config/config.php';

header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

// Test database connection
try {
    $conn = getDBConnection();
    
    if ($conn->connect_error) {
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $conn->connect_error
        ]);
        exit();
    }
    
    // Test if users table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    
    echo json_encode([
        'success' => true,
        'message' => 'Database connected successfully',
        'tables_exist' => $result->num_rows > 0,
        'database' => DB_NAME,
        'host' => DB_HOST
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>