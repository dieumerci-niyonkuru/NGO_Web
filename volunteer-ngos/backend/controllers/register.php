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

// Start session at the beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Debug: Log that we reached the file
error_log("✅ register.php accessed - Method: " . $_SERVER['REQUEST_METHOD']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get input data
        $input = json_decode(file_get_contents('php://input'), true);
        
        error_log("📥 Received data: " . print_r($input, true));
        
        if (!$input) {
            error_log("❌ No input data received");
            echo json_encode(['success' => false, 'message' => 'No data received']);
            exit();
        }
        
        $name = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? 'volunteer';
        
        error_log("🔍 Validating: $name, $email, $role");
        
        // Simple validation
        if (empty($name) || empty($email) || empty($password)) {
            error_log("❌ Validation failed: missing fields");
            echo json_encode(['success' => false, 'message' => 'Name, email, and password are required']);
            exit();
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            error_log("❌ Validation failed: invalid email");
            echo json_encode(['success' => false, 'message' => 'Invalid email format']);
            exit();
        }
        
        if (strlen($password) < 8) {
            error_log("❌ Validation failed: short password");
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
            exit();
        }
        
        if (!in_array($role, ['volunteer', 'ngo', 'admin'])) {
            error_log("❌ Validation failed: invalid role");
            echo json_encode(['success' => false, 'message' => 'Invalid role selected']);
            exit();
        }
        
        // Initialize session storage if not exists
        if (!isset($_SESSION['registered_users'])) {
            $_SESSION['registered_users'] = [];
        }
        
        // Check if email already exists in session
        if (isset($_SESSION['registered_users'][$email])) {
            error_log("❌ Email already exists: $email");
            echo json_encode(['success' => false, 'message' => 'Email already registered']);
            exit();
        }
        
        // Create new user ID
        $newUserId = count($_SESSION['registered_users']) + 100;
        
        // Store user in session
        $_SESSION['registered_users'][$email] = [
            'id' => $newUserId,
            'name' => $name,
            'password' => $password,
            'role' => $role
        ];
        
        error_log("✅ User registered successfully: $email");
        error_log("📊 Total registered users: " . count($_SESSION['registered_users']));
        
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful! You can now login.',
            'user' => [
                'id' => $newUserId,
                'name' => $name,
                'email' => $email,
                'role' => $role
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("💥 Registration exception: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    }
} else {
    error_log("❌ Wrong method used: " . $_SERVER['REQUEST_METHOD']);
    echo json_encode(['success' => false, 'message' => 'POST method required']);
}
?>