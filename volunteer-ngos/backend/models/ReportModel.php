<?php
class ReportModel {
    private $db;
    
    public function __construct($mysqli) {
        $this->db = $mysqli;
    }

    // Get volunteer hours report data
    public function getVolunteerHoursReport($filters = []) {
        $query = "
            SELECT 
                vh.log_date,
                vh.hours,
                vh.description,
                p.title as project_title,
                p.location,
                u.name as volunteer_name,
                u.email as volunteer_email,
                ngo.name as ngo_name,
                vh.created_at
            FROM volunteer_hours vh
            JOIN projects p ON vh.project_id = p.project_id
            JOIN users u ON vh.volunteer_id = u.user_id
            JOIN users ngo ON p.ngo_id = ngo.user_id
            WHERE 1=1
        ";
        
        $params = [];
        $types = "";
        
        // Apply filters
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
        
        if (isset($filters['project_id']) && $filters['project_id']) {
            $query .= " AND vh.project_id = ?";
            $params[] = $filters['project_id'];
            $types .= "i";
        }
        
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
        
        $query .= " ORDER BY vh.log_date DESC, vh.created_at DESC";
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get project statistics
    public function getProjectStats($filters = []) {
        $query = "
            SELECT 
                p.project_id,
                p.title,
                p.location,
                p.status,
                p.start_date,
                p.end_date,
                ngo.name as ngo_name,
                COUNT(DISTINCT a.volunteer_id) as total_applicants,
                SUM(CASE WHEN a.status = 'approved' THEN 1 ELSE 0 END) as approved_volunteers,
                SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending_applications,
                COALESCE(SUM(vh.hours), 0) as total_hours,
                COUNT(DISTINCT vh.volunteer_id) as active_volunteers
            FROM projects p
            JOIN users ngo ON p.ngo_id = ngo.user_id
            LEFT JOIN applications a ON p.project_id = a.project_id
            LEFT JOIN volunteer_hours vh ON p.project_id = vh.project_id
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
        
        if (isset($filters['status']) && $filters['status']) {
            $query .= " AND p.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }
        
        $query .= " GROUP BY p.project_id, p.title, p.location, p.status, p.start_date, p.end_date, ngo.name
                   ORDER BY p.created_at DESC";
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get volunteer performance report
    public function getVolunteerPerformanceReport($filters = []) {
        $query = "
            SELECT 
                u.user_id,
                u.name,
                u.email,
                u.phone,
                COUNT(DISTINCT a.project_id) as total_projects_applied,
                SUM(CASE WHEN a.status = 'approved' THEN 1 ELSE 0 END) as approved_projects,
                SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending_applications,
                COALESCE(SUM(vh.hours), 0) as total_hours,
                COUNT(DISTINCT vh.project_id) as projects_with_hours,
                MAX(vh.log_date) as last_activity
            FROM users u
            LEFT JOIN applications a ON u.user_id = a.volunteer_id
            LEFT JOIN volunteer_hours vh ON u.user_id = vh.volunteer_id
            WHERE u.role = 'volunteer'
        ";
        
        $params = [];
        $types = "";
        
        // Apply filters
        if (isset($filters['volunteer_id']) && $filters['volunteer_id']) {
            $query .= " AND u.user_id = ?";
            $params[] = $filters['volunteer_id'];
            $types .= "i";
        }
        
        $query .= " GROUP BY u.user_id, u.name, u.email, u.phone
                   ORDER BY total_hours DESC, approved_projects DESC";
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get system analytics for dashboard
    public function getSystemAnalytics() {
        $analytics = [];
        
        // Total counts
        $countsQuery = "
            SELECT 
                (SELECT COUNT(*) FROM users WHERE role = 'volunteer') as total_volunteers,
                (SELECT COUNT(*) FROM users WHERE role = 'ngo') as total_ngos,
                (SELECT COUNT(*) FROM projects) as total_projects,
                (SELECT COUNT(*) FROM applications) as total_applications,
                (SELECT COALESCE(SUM(hours), 0) FROM volunteer_hours) as total_hours,
                (SELECT COUNT(*) FROM projects WHERE status = 'active') as active_projects,
                (SELECT COUNT(*) FROM applications WHERE status = 'approved') as approved_applications
        ";
        
        $result = $this->db->query($countsQuery);
        $analytics['counts'] = $result->fetch_assoc();
        
        // Monthly hours trend
        $trendQuery = "
            SELECT 
                DATE_FORMAT(log_date, '%Y-%m') as month,
                SUM(hours) as monthly_hours,
                COUNT(DISTINCT volunteer_id) as active_volunteers
            FROM volunteer_hours 
            WHERE log_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(log_date, '%Y-%m')
            ORDER BY month
        ";
        
        $result = $this->db->query($trendQuery);
        $analytics['monthly_trend'] = $result->fetch_all(MYSQLI_ASSOC);
        
        // Project status distribution
        $projectStatusQuery = "
            SELECT 
                status,
                COUNT(*) as count
            FROM projects 
            GROUP BY status
        ";
        
        $result = $this->db->query($projectStatusQuery);
        $analytics['project_status'] = $result->fetch_all(MYSQLI_ASSOC);
        
        // Application status distribution
        $appStatusQuery = "
            SELECT 
                status,
                COUNT(*) as count
            FROM applications 
            GROUP BY status
        ";
        
        $result = $this->db->query($appStatusQuery);
        $analytics['application_status'] = $result->fetch_all(MYSQLI_ASSOC);
        
        return $analytics;
    }
}
?>