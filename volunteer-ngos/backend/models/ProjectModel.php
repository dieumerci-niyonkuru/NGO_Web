<?php
require_once '../config/config.php';

class ProjectModel {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    public function getProjects($user, $filters = []) {
        $query = "SELECT p.*, u.name as ngo_name 
                  FROM projects p 
                  JOIN users u ON p.ngo_id = u.user_id 
                  WHERE 1=1";
        $params = [];
        $types = "";
        
        // Role-based filtering
        if ($user['user_role'] === 'volunteer') {
            $query .= " AND p.status = 'active'";
        } elseif ($user['user_role'] === 'ngo') {
            $query .= " AND p.ngo_id = ?";
            $params[] = $user['user_id'];
            $types .= "i";
        }
        
        // Additional filters
        if (!empty($filters['status'])) {
            $query .= " AND p.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $projects = [];
        
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
        
        return $projects;
    }
    
    public function createProject($user, $data, $imagePath = null) {
        $stmt = $this->conn->prepare(
            "INSERT INTO projects (ngo_id, title, description, location, skills_required, start_date, end_date, status, image_path) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        
        $skillsJson = json_encode($data['skills_required']);
        $stmt->bind_param("issssssss",
            $user['user_id'],
            $data['title'],
            $data['description'],
            $data['location'],
            $skillsJson,
            $data['start_date'],
            $data['end_date'],
            $data['status'],
            $imagePath
        );
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'project_id' => $stmt->insert_id,
                'message' => 'Project created successfully'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to create project'
            ];
        }
    }
}
?>