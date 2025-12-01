<?php
session_start();
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - Volunteer NGOs</title>
    <style>
        body { font-family: Arial; padding: 20px; max-width: 400px; margin: 50px auto; }
        .register-form { background: #f9f9f9; padding: 20px; border-radius: 8px; }
        .form-group { margin-bottom: 15px; }
        input, select { width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 4px; }
        button { width: 100%; padding: 12px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: red; text-align: center; background: #f8d7da; padding: 10px; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Volunteer NGOs System</h1>
    
    <div class="register-form">
        <h2>Register</h2>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="error">
                <?php 
                if ($_GET['error'] === 'email_exists') {
                    echo 'Email already registered!';
                } else {
                    echo 'Registration failed!';
                }
                ?>
            </div>
        <?php endif; ?>
        
        <form action="controllers/AuthController.php" method="POST">
            <input type="hidden" name="action" value="register">
            
            <div class="form-group">
                <input type="text" name="name" placeholder="Full Name" required>
            </div>
            
            <div class="form-group">
                <input type="email" name="email" placeholder="Email" required>
            </div>
            
            <div class="form-group">
                <input type="password" name="password" placeholder="Password (min 8 characters)" required minlength="8">
            </div>
            
            <div class="form-group">
                <select name="role" required>
                    <option value="">Select Role</option>
                    <option value="volunteer">Volunteer</option>
                    <option value="ngo">NGO</option>
                </select>
            </div>
            
            <button type="submit">Register</button>
        </form>
        
        <p style="text-align: center; margin-top: 15px;">
            <a href="index.php">Already have an account? Login here</a>
        </p>
    </div>
</body>
</html>