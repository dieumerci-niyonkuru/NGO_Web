<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/ApplicationModel.php';
require_once __DIR__ . '/../models/ProjectModel.php';

class ApplicationController {
    private $applicationModel;
    private $projectModel;
    
    public function __construct($mysqli) {
        $this->applicationModel = new ApplicationModel($mysqli);
        $this->projectModel = new ProjectModel($mysqli);
    }

    // Create application
    public function create($project_id) {
        // Check if user is logged in and is volunteer
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'volunteer') {
            return ['success' => false, 'message' => 'Only volunteers can apply to projects'];
        }

        // Check if project exists and is active
        $project = $this->projectModel->getById($project_id);
        if (!$project) {
            return ['success' => false, 'message' => 'Project not found'];
        }

        if ($project['status'] !== 'active') {
            return ['success' => false, 'message' => 'This project is not currently accepting applications'];
        }

        // Create application
        $result = $this->applicationModel->create(
            $project_id,
            $_SESSION['user']['user_id']
        );

        if ($result['success']) {
            return ['success' => true, 'message' => 'Application submitted successfully', 'app_id' => $result['app_id']];
        } else {
            return ['success' => false, 'message' => 'Failed to submit application: ' . $result['error']];
        }
    }

    // Get applications with filters
    public function getAll($filters = []) {
        // Apply user-based filters
        if ($_SESSION['user']['role'] === 'volunteer') {
            $filters['volunteer_id'] = $_SESSION['user']['user_id'];
        } elseif ($_SESSION['user']['role'] === 'ngo') {
            $filters['ngo_id'] = $_SESSION['user']['user_id'];
        }

        $applications = $this->applicationModel->getAll($filters);
        return ['success' => true, 'applications' => $applications];
    }

    // Get application by ID
    public function getById($app_id) {
        $application = $this->applicationModel->getById($app_id);
        
        if (!$application) {
            return ['success' => false, 'message' => 'Application not found'];
        }

        // Check permissions
        if ($_SESSION['user']['role'] === 'volunteer' && $application['volunteer_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'Access denied'];
        }

        if ($_SESSION['user']['role'] === 'ngo' && $application['ngo_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'Access denied'];
        }

        return ['success' => true, 'application' => $application];
    }

    // Update application status
    public function updateStatus($app_id, $status) {
        $application = $this->applicationModel->getById($app_id);
        
        if (!$application) {
            return ['success' => false, 'message' => 'Application not found'];
        }

        // Check permissions (only NGO owners or admin can update status)
        if ($_SESSION['user']['role'] === 'ngo' && $application['ngo_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'You can only update applications for your own projects'];
        }

        if ($_SESSION['user']['role'] === 'volunteer') {
            return ['success' => false, 'message' => 'Volunteers cannot update application status'];
        }

        $result = $this->applicationModel->updateStatus($app_id, $status);
        
        if ($result['success']) {
            return ['success' => true, 'message' => 'Application status updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to update application: ' . $result['error']];
        }
    }

    // Get application statistics
    public function getStats() {
        $filters = [];
        
        if ($_SESSION['user']['role'] === 'volunteer') {
            $filters['volunteer_id'] = $_SESSION['user']['user_id'];
        } elseif ($_SESSION['user']['role'] === 'ngo') {
            $filters['ngo_id'] = $_SESSION['user']['user_id'];
        }

        $stats = $this->applicationModel->getStats($filters);
        return ['success' => true, 'stats' => $stats];
    }

    // Check if user can apply to project
    public function canApply($project_id) {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'volunteer') {
            return ['success' => false, 'can_apply' => false, 'reason' => 'Only volunteers can apply'];
        }

        $canApply = $this->applicationModel->canApply($project_id, $_SESSION['user']['user_id']);
        return ['success' => true, 'can_apply' => $canApply];
    }
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicationController = new ApplicationController($mysqli);
    $input = json_decode(file_get_contents('php://input'), true);

    if ($_GET['action'] === 'create') {
        $project_id = $_GET['project_id'] ?? $input['project_id'] ?? 0;
        $result = $applicationController->create($project_id);
        json_response($result);
    } elseif ($_GET['action'] === 'update_status') {
        $app_id = $_GET['id'] ?? $input['app_id'] ?? 0;
        $status = $input['status'] ?? '';
        $result = $applicationController->updateStatus($app_id, $status);
        json_response($result);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $applicationController = new ApplicationController($mysqli);

    if ($_GET['action'] === 'get_all') {
        $filters = $_GET;
        unset($filters['action']);
        $result = $applicationController->getAll($filters);
        json_response($result);
    } elseif ($_GET['action'] === 'get_by_id') {
        $app_id = $_GET['id'] ?? 0;
        $result = $applicationController->getById($app_id);
        json_response($result);
    } elseif ($_GET['action'] === 'get_stats') {
        $result = $applicationController->getStats();
        json_response($result);
    } elseif ($_GET['action'] === 'can_apply') {
        $project_id = $_GET['project_id'] ?? 0;
        $result = $applicationController->canApply($project_id);
        json_response($result);
    }
}
?>