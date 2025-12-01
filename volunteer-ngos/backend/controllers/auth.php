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

// Include database config
require_once '../config/config.php';

// Simple working login with hardcoded users AND database users
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get input data
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            echo json_encode(['success' => false, 'message' => 'No data received']);
            exit();
        }
        
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $selectedRole = $input['role'] ?? '';
        
        // Test users - these will definitely work
        $testUsers = [
            'admin@ngo.com' => [
                'id' => 1,
                'name' => 'System Administrator',
                'password' => 'password',
                'role' => 'admin'
            ],
            'greenearth@ngo.com' => [
                'id' => 2, 
                'name' => 'Green Earth NGO',
                'password' => 'password',
                'role' => 'ngo'
            ],
            'john@email.com' => [
                'id' => 3,
                'name' => 'John Volunteer', 
                'password' => 'password',
                'role' => 'volunteer'
            ]
        ];
        
        // Check session for newly registered users
        if (isset($_SESSION['registered_users'])) {
            $testUsers = array_merge($testUsers, $_SESSION['registered_users']);
        }
        
        $user = null;
        $userSource = '';
        
        // First check test users (including session users)
        if (isset($testUsers[$email])) {
            $user = $testUsers[$email];
            $userSource = 'test_users';
        } 
        // Then check database
        else {
            $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $userSource = 'database';
            }
            $stmt->close();
        }
        
        // If user not found anywhere
        if (!$user) {
            echo json_encode([
                'success' => false, 
                'message' => 'Email not found. Try: admin@ngo.com or register first.'
            ]);
            exit();
        }
        
        // Check password based on source
        if ($userSource === 'test_users') {
            // For test users, compare plain text
            if ($user['password'] !== $password) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Invalid password. Use: password'
                ]);
                exit();
            }
        } else {
            // For database users, verify hashed password
            if (!password_verify($password, $user['password'])) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Invalid password.'
                ]);
                exit();
            }
        }
        
        // Check role
        if ($user['role'] !== $selectedRole) {
            echo json_encode([
                'success' => false, 
                'message' => "Please select " . $user['role'] . " role for this account"
            ]);
            exit();
        }
        
        // Store user in session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $email;
        
        // Prepare user data for response (remove password)
        $userResponse = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $email,
            'role' => $user['role']
        ];
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful!',
            'user' => $userResponse,
            'source' => $userSource // For debugging
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Server error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
}
?>