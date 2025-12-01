<?php
require_once 'config/config.php';

echo "<h1>Database Test</h1>";

// Test connection
if ($mysqli->connect_error) {
    echo "Connection failed: " . $mysqli->connect_error;
} else {
    echo "✅ Database connected successfully!<br>";
}

// Test if users table exists
$result = $mysqli->query("SELECT * FROM users LIMIT 1");
if ($result) {
    echo "✅ Users table exists!<br>";
} else {
    echo "❌ Users table doesn't exist!<br>";
}

// Show sample users
$users = $mysqli->query("SELECT name, email, role FROM users");
if ($users && $users->num_rows > 0) {
    echo "<h3>Sample Users:</h3>";
    while ($user = $users->fetch_assoc()) {
        echo "Name: {$user['name']}, Email: {$user['email']}, Role: {$user['role']}<br>";
    }
} else {
    echo "❌ No users found in database!<br>";
}
?>