<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/ProjectModel.php';

class ProjectController {
    private $projectModel;
    
    public function __construct($mysqli) {
        $this->projectModel = new ProjectModel($mysqli);
    }

    // Create project
    public function create($data) {
        // Check if user is logged in and is NGO
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'ngo') {
            return ['success' => false, 'message' => 'Only NGOs can create projects'];
        }

        // Validate required fields
        $required = ['title', 'description', 'location', 'skills_required', 'start_date', 'end_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field '$field' is required"];
            }
        }

        // Create project
        $result = $this->projectModel->create(
            $_SESSION['user']['user_id'],
            sanitize_input($data['title']),
            sanitize_input($data['description']),
            sanitize_input($data['location']),
            $data['skills_required'],
            $data['start_date'],
            $data['end_date'],
            $data['status'] ?? 'draft'
        );

        if ($result['success']) {
            return ['success' => true, 'message' => 'Project created successfully', 'project_id' => $result['project_id']];
        } else {
            return ['success' => false, 'message' => 'Failed to create project: ' . $result['error']];
        }
    }

    // Get all projects
    public function getAll($filters = []) {
        $projects = $this->projectModel->getAll($filters);
        return ['success' => true, 'projects' => $projects];
    }

    // Get project by ID
    public function getById($project_id) {
        $project = $this->projectModel->getById($project_id);
        
        if ($project) {
            return ['success' => true, 'project' => $project];
        } else {
            return ['success' => false, 'message' => 'Project not found'];
        }
    }

    // Update project
    public function update($project_id, $data) {
        // Check if user owns the project or is admin
        $project = $this->projectModel->getById($project_id);
        
        if (!$project) {
            return ['success' => false, 'message' => 'Project not found'];
        }

        if ($_SESSION['user']['role'] !== 'admin' && $project['ngo_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'You can only update your own projects'];
        }

        $result = $this->projectModel->update($project_id, $data);
        
        if ($result['success']) {
            return ['success' => true, 'message' => 'Project updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to update project: ' . $result['error']];
        }
    }

    // Delete project
    public function delete($project_id) {
        // Check if user owns the project or is admin
        $project = $this->projectModel->getById($project_id);
        
        if (!$project) {
            return ['success' => false, 'message' => 'Project not found'];
        }

        if ($_SESSION['user']['role'] !== 'admin' && $project['ngo_id'] !== $_SESSION['user']['user_id']) {
            return ['success' => false, 'message' => 'You can only delete your own projects'];
        }

        $result = $this->projectModel->delete($project_id);
        
        if ($result['success']) {
            return ['success' => true, 'message' => 'Project deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete project: ' . $result['error']];
        }
    }

    // Get my projects (for NGOs)
    public function getMyProjects() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'ngo') {
            return ['success' => false, 'message' => 'Only NGOs can view their projects'];
        }

        $projects = $this->projectModel->getByNgo($_SESSION['user']['user_id']);
        return ['success' => true, 'projects' => $projects];
    }
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $projectController = new ProjectController($mysqli);
    $input = json_decode(file_get_contents('php://input'), true);

    if ($_GET['action'] === 'create') {
        $result = $projectController->create($input);
        json_response($result);
    } elseif ($_GET['action'] === 'update') {
        $project_id = $_GET['id'] ?? $input['project_id'] ?? 0;
        $result = $projectController->update($project_id, $input);
        json_response($result);
    } elseif ($_GET['action'] === 'delete') {
        $project_id = $_GET['id'] ?? $input['project_id'] ?? 0;
        $result = $projectController->delete($project_id);
        json_response($result);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $projectController = new ProjectController($mysqli);

    if ($_GET['action'] === 'get_all') {
        $filters = $_GET;
        unset($filters['action']);
        $result = $projectController->getAll($filters);
        json_response($result);
    } elseif ($_GET['action'] === 'get_by_id') {
        $project_id = $_GET['id'] ?? 0;
        $result = $projectController->getById($project_id);
        json_response($result);
    } elseif ($_GET['action'] === 'get_my_projects') {
        $result = $projectController->getMyProjects();
        json_response($result);
    }
}
?>