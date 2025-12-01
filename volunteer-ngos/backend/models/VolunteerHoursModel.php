<?php
class VolunteerHoursModel {
    private $db;
    
    public function __construct($mysqli) {
        $this->db = $mysqli;
    }

    // Log volunteer hours
    public function create($project_id, $volunteer_id, $hours, $log_date, $description = '') {
        // Check if volunteer is approved for this project
        $checkStmt = $this->db->prepare("
            SELECT a.app_id 
            FROM applications a 
            WHERE a.project_id = ? AND a.volunteer_id = ? AND a.status = 'approved'
        ");
        $checkStmt->bind_param("ii", $project_id, $volunteer_id);
        $checkStmt->execute();
        $approved = $checkStmt->get_result()->fetch_assoc();
        
        if (!$approved) {
            return ['success' => false, 'error' => 'You are not approved for this project or project does not exist'];
        }

        // Check if hours already logged for this date
        $dateCheckStmt = $this->db->prepare("
            SELECT vh_id FROM volunteer_hours 
            WHERE project_id = ? AND volunteer_id = ? AND log_date = ?
        ");
        $dateCheckStmt->bind_param("iis", $project_id, $volunteer_id, $log_date);
        $dateCheckStmt->execute();
        $existing = $dateCheckStmt->get_result()->fetch_assoc();
        
        if ($existing) {
            return ['success' => false, 'error' => 'Hours already logged for this date'];
        }

        $stmt = $this->db->prepare("INSERT INTO volunteer_hours (project_id, volunteer_id, hours, log_date, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iidss", $project_id, $volunteer_id, $hours, $log_date, $description);
        
        if ($stmt->execute()) {
            return ['success' => true, 'vh_id' => $this->db->insert_id];
        } else {
            return ['success' => false, 'error' => $stmt->error];
        }
    }

    // Get hours by ID
    public function getById($vh_id) {
        $stmt = $this->db->prepare("
            SELECT vh.*, p.title as project_title, p.ngo_id, u.name as volunteer_name,
                   ngo.name as ngo_name
            FROM volunteer_hours vh
            JOIN projects p ON vh.project_id = p.project_id
            JOIN users u ON vh.volunteer_id = u.user_id
            JOIN users ngo ON p.ngo_id = ngo.user_id
            WHERE vh.vh_id = ?
        ");
        $stmt->bind_param("i", $vh_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Get hours with filters
    public function getAll($filters = []) {
        $query = "
            SELECT vh.*, p.title as project_title, p.ngo_id, u.name as volunteer_name,
                   ngo.name as ngo_name
            FROM volunteer_hours vh
            JOIN projects p ON vh.project_id = p.project_id
            JOIN users u ON vh.volunteer_id = u.user_id
            JOIN users ngo ON p.ngo_id = ngo.user_id
            WHERE 1=1
        ";
        
        $params = [];
        $types = "";
        
        // Apply filters
        if (isset($filters['project_id']) && $filters['project_id']) {
            $query .= " AND vh.project_id = ?";
            $params[] = $filters['project_id'];
            $types .= "i";
        }
        
        if (isset($filters['volunteer_id']) && $filters['volunteer_id']) {
            $query .= " AND vh.volunteer_id = ?";
            $params[] = $filters['volunteer_id'];
            $types .= "i";
        }
        
        if (isset($filters['ngo_id']) && $filters['ngo_id']) {
            $query .= " AND p.ngo_id = ?";
            $params[] = $filters['ngo_id'];
            $types .= "i";
        }
        
        if (isset($filters['start_date']) && $filters['start_date']) {
            $query .= " AND vh.log_date >= ?";
            $params[] = $filters['start_date'];
            $types .= "s";
        }
        
        if (isset($filters['end_date']) && $filters['end_date']) {
            $query .= " AND vh.log_date <= ?";
            $params[] = $filters['end_date'];
            $types .= "s";
        }
        
        $query .= " ORDER BY vh.log_date DESC, vh.created_at DESC";
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Update hours
    public function update($vh_id, $hours, $log_date, $description = '') {
        $stmt = $this->db->prepare("UPDATE volunteer_hours SET hours = ?, log_date = ?, description = ? WHERE vh_id = ?");
        $stmt->bind_param("dssi", $hours, $log_date, $description, $vh_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'affected_rows' => $stmt->affected_rows];
        } else {
            return ['success' => false, 'error' => $stmt->error];
        }
    }

    // Delete hours
    public function delete($vh_id) {
        $stmt = $this->db->prepare("DELETE FROM volunteer_hours WHERE vh_id = ?");
        $stmt->bind_param("i", $vh_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'affected_rows' => $stmt->affected_rows];
        } else {
            return ['success' => false, 'error' => $stmt->error];
        }
    }

    // Get hours statistics
    public function getStats($filters = []) {
        $query = "
            SELECT 
                COUNT(*) as total_entries,
                SUM(hours) as total_hours,
                AVG(hours) as avg_hours_per_entry,
                MIN(log_date) as first_entry,
                MAX(log_date) as last_entry,
                COUNT(DISTINCT volunteer_id) as unique_volunteers,
                COUNT(DISTINCT project_id) as unique_projects
            FROM volunteer_hours vh
            JOIN projects p ON vh.project_id = p.project_id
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
            $query .= " AND vh.volunteer_id = ?";
            $params[] = $filters['volunteer_id'];
            $types .= "i";
        }
        
        if (isset($filters['project_id']) && $filters['project_id']) {
            $query .= " AND vh.project_id = ?";
            $params[] = $filters['project_id'];
            $types .= "i";
        }
        
        if (isset($filters['start_date']) && $filters['start_date']) {
            $query .= " AND vh.log_date >= ?";
            $params[] = $filters['start_date'];
            $types .= "s";
        }
        
        if (isset($filters['end_date']) && $filters['end_date']) {
            $query .= " AND vh.log_date <= ?";
            $params[] = $filters['end_date'];
            $types .= "s";
        }
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // Get volunteer's approved projects for hours logging
    public function getApprovedProjects($volunteer_id) {
        $stmt = $this->db->prepare("
            SELECT p.project_id, p.title, p.location, p.status
            FROM projects p
            JOIN applications a ON p.project_id = a.project_id
            WHERE a.volunteer_id = ? AND a.status = 'approved' AND p.status = 'active'
            ORDER BY p.title
        ");
        $stmt->bind_param("i", $volunteer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>