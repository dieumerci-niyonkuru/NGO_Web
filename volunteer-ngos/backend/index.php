<?php
session_start();
require_once 'config/config.php';
?>
<?php if (isset($_GET['success'])): ?>
    <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center;">
        ✅ Registration successful! Please login with your new account.
    </div>
<?php endif; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Volunteer NGOs</title>
    <style>
        body { font-family: Arial; padding: 20px; max-width: 400px; margin: 50px auto; }
        .login-box { background: #f9f9f9; padding: 30px; border-radius: 10px; }
        .form-group { margin-bottom: 15px; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        button { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        
    </style>
</head>
<body>
    <h1>🌍 Volunteer NGOs</h1>
    
    <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Logged in -->
        <div style="background: #d4edda; padding: 20px; border-radius: 8px;">
            <h2>Welcome, <?php echo $_SESSION['name']; ?>!</h2>
            <p><strong>Role:</strong> <?php echo $_SESSION['role']; ?></p>
            <p><strong>Email:</strong> <?php echo $_SESSION['email']; ?></p>
            <p><a href="controllers/AuthController.php?action=logout">🚪 Logout</a></p>
        </div>
    <?php else: ?>
        <!-- Login Form -->
        <div class="login-box">
            <h2>🔐 Login</h2>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="error">❌ Invalid email, password or role!</div>
            <?php endif; ?>
            
            <form action="controllers/AuthController.php" method="POST">
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <input type="email" name="email" placeholder="📧 Email" value="admin@example.com" required>
                </div>
                
                <div class="form-group">
                    <input type="password" name="password" placeholder="🔒 Password" value="password" required>
                </div>
                
                <div class="form-group">
                    <select name="role" required>
                        <option value="">👤 Select Role</option>
                        <option value="admin">Admin</option>
                        <option value="ngo">NGO</option>
                        <option value="volunteer">Volunteer</option>
                    </select>
                </div>
                
                <button type="submit">🚀 Login</button>
            </form>
            
            <p style="text-align: center; margin-top: 15px;">
                <a href="register.php">📝 Don't have an account? Register</a>
            </p>
        </div>
    <?php endif; ?>
</body>
</html>