<?php
require_once '../config/config.php';
require_once '../includes/auth_check.php';
require_once '../models/ProjectModel.php';

$projectModel = new ProjectModel();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $user = checkAuth();
        $projectId = $_GET['id'] ?? null;
        
        if ($projectId) {
            // Get single project
            $project = $projectModel->getProjectById($projectId, $user);
            if ($project) {
                sendResponse(['success' => true, 'project' => $project]);
            } else {
                sendResponse(['success' => false, 'message' => 'Project not found']);
            }
        } else {
            // Get all projects with filters
            $filters = [
                'status' => $_GET['status'] ?? null,
                'ngo_id' => $_GET['ngo_id'] ?? null,
                'my_projects' => isset($_GET['my_projects'])
            ];
            
            $projects = $projectModel->getProjects($user, $filters);
            sendResponse(['success' => true, 'projects' => $projects]);
        }
        break;
        
    case 'POST':
        $user = requireRole(['admin', 'ngo']);
        $data = getRequestData();
        
        // Handle file upload
        $imagePath = null;
        if (isset($_FILES['image'])) {
            $imagePath = handleFileUpload($_FILES['image'], 'photos');
        }
        
        $result = $projectModel->createProject($user, $data, $imagePath);
        sendResponse($result);
        break;
        
    case 'PUT':
        $user = requireRole(['admin', 'ngo']);
        $projectId = $_GET['id'];
        $data = getRequestData();
        
        $result = $projectModel->updateProject($projectId, $user, $data);
        sendResponse($result);
        break;
        
    case 'DELETE':
        $user = requireRole(['admin', 'ngo']);
        $projectId = $_GET['id'];
        
        $result = $projectModel->deleteProject($projectId, $user);
        sendResponse($result);
        break;
        
    default:
        http_response_code(405);
        sendResponse(['success' => false, 'message' => 'Method not allowed']);
}
?>