<?php
require_once '../config/config.php';

class Project {
    public $conn;
    public $table = 'projects';

    public $project_id;
    public $ngo_id;
    public $title;
    public $description;
    public $location;
    public $skills_required;
    public $start_date;
    public $end_date;
    public $status;
    public $created_at;

    public function __construct() {
        $this->conn = getDBConnection();
    }

    // Create new project
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                 SET ngo_id=?, title=?, description=?, location=?, 
                     skills_required=?, start_date=?, end_date=?, status='active'";

        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            logError("Prepare failed: " . $this->conn->error);
            return false;
        }
        
        // Sanitize data
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->location = htmlspecialchars(strip_tags($this->location));
        
        $stmt->bind_param("issssss", 
            $this->ngo_id,
            $this->title,
            $this->description,
            $this->location,
            $this->skills_required,
            $this->start_date,
            $this->end_date
        );

        if($stmt->execute()) {
            $this->project_id = $this->conn->insert_id;
            return true;
        } else {
            logError("Execute failed: " . $stmt->error);
            return false;
        }
    }

    // Get all projects (with filters)
    public function readAll($filters = []) {
        $query = "SELECT p.*, u.name as ngo_name 
                  FROM " . $this->table . " p 
                  LEFT JOIN users u ON p.ngo_id = u.user_id 
                  WHERE 1=1";
        
        $params = [];
        $types = "";

        // Apply filters
        if(isset($filters['status']) && !empty($filters['status'])) {
            $query .= " AND p.status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }

        if(isset($filters['location']) && !empty($filters['location'])) {
            $query .= " AND p.location LIKE ?";
            $params[] = "%" . $filters['location'] . "%";
            $types .= "s";
        }

        if(isset($filters['ngo_id']) && !empty($filters['ngo_id'])) {
            $query .= " AND p.ngo_id = ?";
            $params[] = $filters['ngo_id'];
            $types .= "i";
        }

        $query .= " ORDER BY p.created_at DESC";

        $stmt = $this->conn->prepare($query);
        
        if(!$stmt) {
            logError("Prepare failed: " . $this->conn->error);
            return false;
        }

        if(!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        if ($stmt->execute()) {
            return $stmt->get_result();
        } else {
            logError("Execute failed: " . $stmt->error);
            return false;
        }
    }

    // Get single project
    public function readOne() {
        $query = "SELECT p.*, u.name as ngo_name 
                  FROM " . $this->table . " p 
                  LEFT JOIN users u ON p.ngo_id = u.user_id 
                  WHERE p.project_id = ?";

        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            logError("Prepare failed: " . $this->conn->error);
            return false;
        }
        
        $stmt->bind_param("i", $this->project_id);
        
        if ($stmt->execute()) {
            return $stmt->get_result();
        } else {
            logError("Execute failed: " . $stmt->error);
            return false;
        }
    }

    // Update project
    public function update() {
        $query = "UPDATE " . $this->table . " 
                 SET title=?, description=?, location=?, skills_required=?, 
                     start_date=?, end_date=?, status=?
                 WHERE project_id=? AND ngo_id=?";

        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            logError("Prepare failed: " . $this->conn->error);
            return false;
        }
        
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->location = htmlspecialchars(strip_tags($this->location));
        
        $stmt->bind_param("sssssssii", 
            $this->title,
            $this->description,
            $this->location,
            $this->skills_required,
            $this->start_date,
            $this->end_date,
            $this->status,
            $this->project_id,
            $this->ngo_id
        );

        if ($stmt->execute()) {
            return true;
        } else {
            logError("Execute failed: " . $stmt->error);
            return false;
        }
    }

    // Delete project
    public function delete() {
        $query = "DELETE FROM " . $this->table . " 
                  WHERE project_id=? AND ngo_id=?";

        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            logError("Prepare failed: " . $this->conn->error);
            return false;
        }
        
        $stmt->bind_param("ii", $this->project_id, $this->ngo_id);

        if ($stmt->execute()) {
            return true;
        } else {
            logError("Execute failed: " . $stmt->error);
            return false;
        }
    }

    // Close connection
    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
?>