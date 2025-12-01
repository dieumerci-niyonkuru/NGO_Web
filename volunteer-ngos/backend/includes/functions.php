<?php
function handleFileUpload($file, $type = 'documents') {
    $uploadDir = "../uploads/$type/";
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Validate file type
    $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword'
    ];
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'File too large'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filename;
    } else {
        return ['success' => false, 'message' => 'File upload failed'];
    }
}

function logAction($userId, $action, $targetTable, $targetId = null) {
    $conn = getDBConnection();
    $stmt = $conn->prepare(
        "INSERT INTO audit_logs (user_id, action, target_table, target_id, created_at) 
         VALUES (?, ?, ?, ?, NOW())"
    );
    $stmt->bind_param("issi", $userId, $action, $targetTable, $targetId);
    $stmt->execute();
}
?>