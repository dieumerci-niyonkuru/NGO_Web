<?php
class ApplicationModel {
    private $db;
    
    public function __construct($mysqli) {
        $this->db = $mysqli;
    }

    // Create new application
    public function create($project_id, $volunteer_id, $status = 'pending') {
        // Check if already applied
        $checkStmt = $this->db->prepare("SELECT app_id FROM applications WHERE project_id = ? AND volunteer_id = ?");
        $checkStmt->bind_param("ii", $project_id, $volunteer_id);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        
        if ($existing) {
            return ['success' => false, 'error' => 'You have already applied to this project'];
        }

        $stmt = $this->db->prepare("INSERT INTO applications (project_id, volunteer_id, status) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $project_id, $volunteer_id, $status);
        
        if ($stmt->execute()) {
            return ['success' => true, 'app_id' => $this->db->insert_id];
        } else {
            return ['success' => false, 'error' => $stmt->error];
        }
    }

    // Get application by ID
    public function getById($app_id) {
        $stmt = $this->db->prepare("
            SELECT a.*, p.title as project_title, p.ngo_id, u.name as volunteer_name, u.email as volunteer_email,
                   ngo.name as ngo_name
            FROM applications a
            JOIN projects p ON a.project_id = p.project_id
            JOIN users u ON a.volunteer_id = u.user_id
            JOIN users ngo ON p.ngo_id = ngo.user_id
            WHERE a.app_id = ?
        ");
        $stmt->bind_param("i", $app_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Get applications with filters
    public function getAll($filters = []) {
        $query = "
            SELECT a.*, p.title as project_title, p.ngo_id, u.name as volunteer_name, u.email as volunteer_email,
                   ngo.name as ngo_name, p.status as project_status
            FROM applications a
            JOIN projects p ON a.project_id = p.project_id
            JOIN users u ON a.volunteer_id = u.user_id
            JOIN users ngo ON p.ngo_id = ngo.user_id
            WHERE 1=1
        ";
        
        $params = [];
        $types = "";
        
        // Apply filters
        if (isset($filters['project_id']) && $filters['project_id']) {
            $query .= " AND a.project_id = ?";
            $params[] = $filters['project_id'];
            $types .= "i";
        }
        
        if (isset($filters['volunteer_id']) && $filters['volunteer_id']) {
            $query .= " AND a.volunteer_id = ?";
            $params[] = $filters['volunteer_id'];
            $types .= "i";
        }
        
        if (isset($filters['ngo_id']) && $filters['ngo_id']) {
            $query .= " AND p.ngo_id = ?";
            $params[] = $filters['ngo_id'];
            $types .= "i";
        }
        
        if (isset($filters['status']) && $filters['status']) {
            $query .= " AND a.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        $query .= " ORDER BY a.applied_at DESC";
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Update application status
    public function updateStatus($app_id, $status) {
        $allowed_statuses = ['pending', 'approved', 'rejected'];
        if (!in_array($status, $allowed_statuses)) {
            return ['success' => false, 'error' => 'Invalid status'];
        }

        $stmt = $this->db->prepare("UPDATE applications SET status = ? WHERE app_id = ?");
        $stmt->bind_param("si", $status, $app_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'affected_rows' => $stmt->affected_rows];
        } else {
            return ['success' => false, 'error' => $stmt->error];
        }
    }

    // Get application statistics
    public function getStats($filters = []) {
        $query = "
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
            FROM applications a
            JOIN projects p ON a.project_id = p.project_id
            WHERE 1=1
        ";
        
        $params = [];
        $types = "";
        
        // Apply filters
        if (isset($filters['ngo_id']) && $filters['ngo_id']) {
            $query .= " AND p.ngo_id = ?";
            $params[] = $filters['ngo_id'];
            $types .= "i";
        }
        
        if (isset($filters['volunteer_id']) && $filters['volunteer_id']) {
            $query .= " AND a.volunteer_id = ?";
            $params[] = $filters['volunteer_id'];
            $types .= "i";
        }
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Check if volunteer can apply to project
    public function canApply($project_id, $volunteer_id) {
        // Check if already applied
        $stmt = $this->db->prepare("SELECT app_id FROM applications WHERE project_id = ? AND volunteer_id = ?");
        $stmt->bind_param("ii", $project_id, $volunteer_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        
        return !$existing;
    }
}
?>