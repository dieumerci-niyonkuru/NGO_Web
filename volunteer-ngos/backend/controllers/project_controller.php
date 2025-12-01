<?php
require_once '../config/config.php';

class ProjectController {
    private $conn;

    public function __construct() {
        $this->conn = getDBConnection();
    }

    // Get single project
    public function getProject($project_id) {
        if (empty($project_id) || !is_numeric($project_id)) {
            return ['success' => false, 'message' => 'Invalid project ID'];
        }

        // Try to get from database first
        $query = "SELECT p.*, u.name as ngo_name 
                  FROM projects p 
                  LEFT JOIN users u ON p.ngo_id = u.user_id 
                  WHERE p.project_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $project_id);
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            
            if($result->num_rows > 0) {
                $project = $result->fetch_assoc();
                $project['skills_required'] = !empty($project['skills_required']) ? 
                    json_decode($project['skills_required'], true) : [];
                return ['success' => true, 'data' => $project];
            }
        }

        // If no project found in database, return sample data for testing
        return $this->getSampleProject($project_id);
    }

    // Get sample project data for testing
    private function getSampleProject($project_id) {
        $sampleProjects = [
            1 => [
                'project_id' => 1,
                'ngo_id' => 1,
                'title' => 'Community Cleanup Campaign',
                'description' => 'Join us in cleaning up the local community areas and promoting environmental awareness. We need volunteers to help with waste collection, recycling education, and community engagement.',
                'location' => 'Kigali',
                'skills_required' => ['Cleaning', 'Community Work', 'Environmental Awareness'],
                'start_date' => '2024-02-01',
                'end_date' => '2024-02-28',
                'status' => 'active',
                'created_at' => '2024-01-20 10:00:00',
                'ngo_name' => 'Green Earth NGO'
            ],
            2 => [
                'project_id' => 2,
                'ngo_id' => 1,
                'title' => 'Children Education Program',
                'description' => 'Volunteer teaching program for underprivileged children. Help with basic literacy, numeracy, and creative activities.',
                'location' => 'Rubavu',
                'skills_required' => ['Teaching', 'Education', 'Patience', 'Creativity'],
                'start_date' => '2024-01-15',
                'end_date' => '2024-06-15',
                'status' => 'active',
                'created_at' => '2024-01-18 14:30:00',
                'ngo_name' => 'Green Earth NGO'
            ]
        ];

        if (isset($sampleProjects[$project_id])) {
            return [
                'success' => true, 
                'data' => $sampleProjects[$project_id],
                'message' => 'Sample data (no database entry found)'
            ];
        } else {
            return [
                'success' => false, 
                'message' => 'Project not found. Try project_id 1 or 2 for sample data'
            ];
        }
    }

    // Get all projects
    public function getProjects($filters = []) {
        // Try to get from database first
        $query = "SELECT p.*, u.name as ngo_name 
                  FROM projects p 
                  LEFT JOIN users u ON p.ngo_id = u.user_id 
                  ORDER BY p.created_at DESC";
        
        $result = $this->conn->query($query);
        
        $projects = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $row['skills_required'] = !empty($row['skills_required']) ? 
                    json_decode($row['skills_required'], true) : [];
                $projects[] = $row;
            }
        }

        // If no projects in database, return sample data
        if (empty($projects)) {
            $projects = [
                [
                    'project_id' => 1,
                    'ngo_id' => 1,
                    'title' => 'Community Cleanup Campaign',
                    'description' => 'Join us in cleaning up the local community areas and promoting environmental awareness.',
                    'location' => 'Kigali',
                    'skills_required' => ['Cleaning', 'Community Work', 'Environmental Awareness'],
                    'start_date' => '2024-02-01',
                    'end_date' => '2024-02-28',
                    'status' => 'active',
                    'created_at' => '2024-01-20 10:00:00',
                    'ngo_name' => 'Green Earth NGO'
                ],
                [
                    'project_id' => 2,
                    'ngo_id' => 1,
                    'title' => 'Children Education Program',
                    'description' => 'Volunteer teaching program for underprivileged children.',
                    'location' => 'Rubavu',
                    'skills_required' => ['Teaching', 'Education', 'Patience'],
                    'start_date' => '2024-01-15',
                    'end_date' => '2024-06-15',
                    'status' => 'active',
                    'created_at' => '2024-01-18 14:30:00',
                    'ngo_name' => 'Green Earth NGO'
                ]
            ];
        }

        return [
            'success' => true, 
            'data' => $projects,
            'total' => count($projects),
            'message' => count($projects) . ' projects found'
        ];
    }

    // Create new project
    public function createProject($data) {
        // For testing - you can remove this session check or implement proper auth
        if (!isset($_SESSION['user_id'])) {
            // Set a default NGO ID for testing
            $ngo_id = 1;
        } else {
            $ngo_id = $_SESSION['user_id'];
        }

        $title = $data['title'] ?? '';
        $description = $data['description'] ?? '';
        $location = $data['location'] ?? '';
        $skills_required = json_encode($data['skills_required'] ?? []);
        $start_date = $data['start_date'] ?? '';
        $end_date = $data['end_date'] ?? '';

        // Validate required fields
        if (empty($title) || empty($description)) {
            return ['success' => false, 'message' => 'Title and description are required'];
        }

        // Insert into database
        $query = "INSERT INTO projects (ngo_id, title, description, location, skills_required, start_date, end_date, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issssss", $ngo_id, $title, $description, $location, $skills_required, $start_date, $end_date);

        if ($stmt->execute()) {
            $project_id = $this->conn->insert_id;
            return [
                'success' => true, 
                'message' => 'Project created successfully', 
                'project_id' => $project_id
            ];
        } else {
            return ['success' => false, 'message' => 'Failed to create project in database: ' . $stmt->error];
        }
    }
}

// Handle requests
try {
    $controller = new ProjectController();
    $method = $_SERVER['REQUEST_METHOD'];

    // For testing - start session if not started
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    if ($method === 'GET') {
        if (isset($_GET['project_id'])) {
            $response = $controller->getProject($_GET['project_id']);
        } else {
            $response = $controller->getProjects($_GET);
        }
        
        // Output as JSON
        header('Content-Type: application/json');
        echo json_encode($response, JSON_PRETTY_PRINT);
        
    } 
    elseif ($method === 'POST') {
        $data = getRequestData();
        $action = $_GET['action'] ?? '';
        
        if ($action === 'create') {
            $response = $controller->createProject($data);
            header('Content-Type: application/json');
            echo json_encode($response, JSON_PRETTY_PRINT);
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid action. Use ?action=create'
            ], JSON_PRETTY_PRINT);
        }
    }
    else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false, 
            'message' => 'Method not allowed. Use GET or POST'
        ], JSON_PRETTY_PRINT);
    }
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>