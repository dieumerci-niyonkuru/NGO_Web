<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/VolunteerHoursModel.php';

class VolunteerHoursController {
    private $volunteerHoursModel;
    
    public function __construct($mysqli) {
        $this->volunteerHoursModel = new VolunteerHoursModel($mysqli);
    }

    // Log volunteer hours
    public function create($data) {
        // Check if user is logged in and is volunteer
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'volunteer') {
            return ['success' => false, 'message' => 'Only volunteers can log hours'];
        }

        // Validate required fields
        $required = ['project_id', 'hours', 'log_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field '$field' is required"];
            }
        }

        // Validate hours
        $hours = floatval($data['hours']);
        if ($hours <= 0 || $hours > 24) {
            return ['success' => false, 'message' => 'Hours must be between 0.1 and 24'];
        }

        // Validate date (cannot be in future)
        $log_date = $data['log_date'];
        if (strtotime($log_date) > time()) {
            return ['success' => false, 'message' => 'Cannot log hours for future dates'];
        }

        // Create hours entry
        $result = $this->volunteerHoursModel->create(
            $data['project_id'],
            $_SESSION['user']['user_id'],
            $hours,
            $log_date,
            sanitize_input($data['description'] ?? '')
        );

        if ($result['success']) {
            return ['success' => true, 'message' => 'Hours logged successfully', 'vh_id' => $result['vh_id']];
        } else {
            return ['success' => false, 'message' => 'Failed to log hours: ' . $result['error']];
        }
    }

    // Get hours with filters
    public function getAll($filters = []) {
        // Apply user-based filters
        if ($_SESSION['user']['role'] === 'volunteer') {
            $filters['volunteer_id'] = $_SESSION['user']['user_id'];
        } elseif ($_SESSION['user']['role'] === 'ngo') {
            $filters['ngo_id'] = $_SESSION['user']['user_id'];
        }

        $hours = $this->volunteerHoursModel->getAll($filters);
        return ['success' => true, 'hours' => $hours];
    }

    // Get hours by ID
    public function getById($vh_id) {
        $hours = $this->volunteerHoursModel->getById($vh_id);
        
        if (!$hours) {
            return ['success' => false, 'message' => 'Hours entry not found'];
        }

        // Check permissions
        if ($_SESSION['user']['role'] === 'volunteer' && $hours['volunteer_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'Access denied'];
        }

        if ($_SESSION['user']['role'] === 'ngo' && $hours['ngo_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'Access denied'];
        }

        return ['success' => true, 'hours' => $hours];
    }

    // Update hours
    public function update($vh_id, $data) {
        $hoursEntry = $this->volunteerHoursModel->getById($vh_id);
        
        if (!$hoursEntry) {
            return ['success' => false, 'message' => 'Hours entry not found'];
        }

        // Check permissions (only volunteer who logged it or admin can update)
        if ($_SESSION['user']['role'] === 'volunteer' && $hoursEntry['volunteer_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'You can only update your own hours'];
        }

        if ($_SESSION['user']['role'] === 'ngo') {
            return ['success' => false, 'message' => 'NGOs cannot update volunteer hours'];
        }

        // Validate hours
        if (isset($data['hours'])) {
            $hours = floatval($data['hours']);
            if ($hours <= 0 || $hours > 24) {
                return ['success' => false, 'message' => 'Hours must be between 0.1 and 24'];
            }
        }

        $result = $this->volunteerHoursModel->update(
            $vh_id,
            $data['hours'] ?? $hoursEntry['hours'],
            $data['log_date'] ?? $hoursEntry['log_date'],
            sanitize_input($data['description'] ?? $hoursEntry['description'])
        );
        
        if ($result['success']) {
            return ['success' => true, 'message' => 'Hours updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to update hours: ' . $result['error']];
        }
    }

    // Delete hours
    public function delete($vh_id) {
        $hoursEntry = $this->volunteerHoursModel->getById($vh_id);
        
        if (!$hoursEntry) {
            return ['success' => false, 'message' => 'Hours entry not found'];
        }

        // Check permissions
        if ($_SESSION['user']['role'] === 'volunteer' && $hoursEntry['volunteer_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'You can only delete your own hours'];
        }

        if ($_SESSION['user']['role'] === 'ngo') {
            return ['success' => false, 'message' => 'NGOs cannot delete volunteer hours'];
        }

        $result = $this->volunteerHoursModel->delete($vh_id);
        
        if ($result['success']) {
            return ['success' => true, 'message' => 'Hours entry deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete hours: ' . $result['error']];
        }
    }

    // Get hours statistics
    public function getStats($filters = []) {
        // Apply user-based filters
        if ($_SESSION['user']['role'] === 'volunteer') {
            $filters['volunteer_id'] = $_SESSION['user']['user_id'];
        } elseif ($_SESSION['user']['role'] === 'ngo') {
            $filters['ngo_id'] = $_SESSION['user']['user_id'];
        }

        $stats = $this->volunteerHoursModel->getStats($filters);
        return ['success' => true, 'stats' => $stats];
    }

    // Get approved projects for volunteer
    public function getApprovedProjects() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'volunteer') {
            return ['success' => false, 'message' => 'Only volunteers can view approved projects'];
        }

        $projects = $this->volunteerHoursModel->getApprovedProjects($_SESSION['user']['user_id']);
        return ['success' => true, 'projects' => $projects];
    }
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $volunteerHoursController = new VolunteerHoursController($mysqli);
    $input = json_decode(file_get_contents('php://input'), true);

    if ($_GET['action'] === 'create') {
        $result = $volunteerHoursController->create($input);
        json_response($result);
    } elseif ($_GET['action'] === 'update') {
        $vh_id = $_GET['id'] ?? $input['vh_id'] ?? 0;
        $result = $volunteerHoursController->update($vh_id, $input);
        json_response($result);
    } elseif ($_GET['action'] === 'delete') {
        $vh_id = $_GET['id'] ?? $input['vh_id'] ?? 0;
        $result = $volunteerHoursController->delete($vh_id);
        json_response($result);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $volunteerHoursController = new VolunteerHoursController($mysqli);

    if ($_GET['action'] === 'get_all') {
        $filters = $_GET;
        unset($filters['action']);
        $result = $volunteerHoursController->getAll($filters);
        json_response($result);
    } elseif ($_GET['action'] === 'get_by_id') {
        $vh_id = $_GET['id'] ?? 0;
        $result = $volunteerHoursController->getById($vh_id);
        json_response($result);
    } elseif ($_GET['action'] === 'get_stats') {
        $filters = $_GET;
        unset($filters['action']);
        $result = $volunteerHoursController->getStats($filters);
        json_response($result);
    } elseif ($_GET['action'] === 'get_approved_projects') {
        $result = $volunteerHoursController->getApprovedProjects();
        json_response($result);
    }
}
?>