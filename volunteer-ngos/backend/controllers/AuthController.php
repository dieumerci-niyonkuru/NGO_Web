<?php
require_once '../config/config.php';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'login') {
        // LOGIN PROCESS
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role = $_POST['role'];
        
        // Prepare SQL statement
        $stmt = $mysqli->prepare("SELECT user_id, name, email, password, role FROM users WHERE email = ? AND role = ?");
        $stmt->bind_param("ss", $email, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Login successful - set session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect to index
                header('Location: ../index.php');
                exit;
            }
        }
        
        // Login failed
        header('Location: ../index.php?error=1');
        exit;
    }
    
    elseif ($_POST['action'] === 'register') {
        // REGISTRATION PROCESS
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role = $_POST['role'];
        
        // Check if email already exists
        $check_stmt = $mysqli->prepare("SELECT user_id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Email already exists
            header('Location: ../register.php?error=email_exists');
            exit;
        }
        
        // Hash password and create user
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $insert_stmt = $mysqli->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $insert_stmt->bind_param("ssss", $name, $email, $hashed_password, $role);
        
        if ($insert_stmt->execute()) {
            // Registration successful - redirect to login with success message
            header('Location: ../index.php?success=1');
            exit;
        } else {
            // Registration failed
            header('Location: ../register.php?error=registration_failed');
            exit;
        }
    }
}

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

// Handle direct access
echo "Auth Controller - Do not access directly. Use the login or register forms.";
?>