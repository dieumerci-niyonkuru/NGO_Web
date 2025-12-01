<?php
require_once '../config/config.php';

header('Content-Type: application/json');

// Log everything for debugging
error_log("=== DEBUG REGISTRATION START ===");

// Check request method
error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);

// Get raw input
$raw_input = file_get_contents('php://input');
error_log("Raw input: " . $raw_input);

// Try to parse JSON
$input = json_decode($raw_input, true);
error_log("Parsed input: " . print_r($input, true));

if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("JSON parse error: " . json_last_error_msg());
}

// Test database connection
try {
    $conn = getDBConnection();
    error_log("Database connected successfully");
    
    // Test simple query
    $test = $conn->query("SELECT 1");
    error_log("Test query executed: " . ($test ? "YES" : "NO"));
    
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
}

error_log("=== DEBUG REGISTRATION END ===");

// Send response
echo json_encode([
    'success' => true,
    'message' => 'Debug completed - check PHP error logs',
    'input_received' => $input,
    'json_error' => json_last_error_msg()
]);
?>