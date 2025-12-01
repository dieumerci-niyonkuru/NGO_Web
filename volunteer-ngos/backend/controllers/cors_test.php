<?php
require_once '../config/config.php';

echo json_encode([
    'success' => true,
    'message' => 'CORS test successful!',
    'allowed_origin' => 'http://localhost:3000',
    'timestamp' => date('Y-m-d H:i:s')
]);
?>