<?php
require_once '../config/config.php';

class UserModel {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    public function getUserByEmail($email) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    public function createUser($userData) {
        $stmt = $this->conn->prepare(
            "INSERT INTO users (name, email, password, role, organization, phone, skills, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
        $stmt->bind_param("sssssss", 
            $userData['name'],
            $userData['email'],
            $hashedPassword,
            $userData['role'],
            $userData['organization'],
            $userData['phone'],
            $userData['skills']
        );
        
        if ($stmt->execute()) {
            // Log the registration
            $this->logRegistration($stmt->insert_id, $userData['role']);
            
            return [
                'success' => true,
                'user_id' => $stmt->insert_id,
                'message' => 'User created successfully'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to create user: ' . $stmt->error
            ];
        }
    }
    
    private function logRegistration($userId, $role) {
        $stmt = $this->conn->prepare(
            "INSERT INTO audit_logs (user_id, action, target_table, target_id, created_at) 
             VALUES (?, 'register', 'users', ?, NOW())"
        );
        $stmt->bind_param("ii", $userId, $userId);
        $stmt->execute();
    }
    
    public function getUserById($userId) {
        $stmt = $this->conn->prepare("SELECT user_id, name, email, role, organization, phone, skills, created_at FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
}
?>