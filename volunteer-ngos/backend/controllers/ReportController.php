<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/ReportModel.php';

class ReportController {
    private $reportModel;
    
    public function __construct($mysqli) {
        $this->reportModel = new ReportModel($mysqli);
    }

    // Generate volunteer hours report
    public function generateVolunteerHoursReport($filters = [], $format = 'json') {
        // Apply user-based filters
        if ($_SESSION['user']['role'] === 'volunteer') {
            $filters['volunteer_id'] = $_SESSION['user']['user_id'];
        } elseif ($_SESSION['user']['role'] === 'ngo') {
            $filters['ngo_id'] = $_SESSION['user']['user_id'];
        }

        $data = $this->reportModel->getVolunteerHoursReport($filters);
        
        if ($format === 'csv') {
            return $this->generateHoursCSV($data);
        } elseif ($format === 'pdf') {
            return $this->generateHoursPDF($data, $filters);
        } else {
            return ['success' => true, 'data' => $data];
        }
    }

    // Generate project statistics report
    public function generateProjectStatsReport($filters = [], $format = 'json') {
        if ($_SESSION['user']['role'] === 'ngo') {
            $filters['ngo_id'] = $_SESSION['user']['user_id'];
        }

        $data = $this->reportModel->getProjectStats($filters);
        
        if ($format === 'csv') {
            return $this->generateProjectCSV($data);
        } else {
            return ['success' => true, 'data' => $data];
        }
    }

    // Generate volunteer performance report
    public function generateVolunteerPerformanceReport($filters = [], $format = 'json') {
        if ($_SESSION['user']['role'] === 'volunteer') {
            $filters['volunteer_id'] = $_SESSION['user']['user_id'];
        }

        $data = $this->reportModel->getVolunteerPerformanceReport($filters);
        
        if ($format === 'csv') {
            return $this->generateVolunteerCSV($data);
        } else {
            return ['success' => true, 'data' => $data];
        }
    }

    // Get system analytics
    public function getSystemAnalytics() {
        if ($_SESSION['user']['role'] !== 'admin') {
            return ['success' => false, 'message' => 'Only admins can access system analytics'];
        }

        $analytics = $this->reportModel->getSystemAnalytics();
        return ['success' => true, 'analytics' => $analytics];
    }

    // Generate CSV for volunteer hours
    private function generateHoursCSV($data) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=volunteer_hours_report_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // CSV header
        fputcsv($output, [
            'Date', 'Hours', 'Project', 'Location', 'Volunteer', 'Volunteer Email', 'NGO', 'Description'
        ]);
        
        // CSV data
        foreach ($data as $row) {
            fputcsv($output, [
                $row['log_date'],
                $row['hours'],
                $row['project_title'],
                $row['location'],
                $row['volunteer_name'],
                $row['volunteer_email'],
                $row['ngo_name'],
                $row['description']
            ]);
        }
        
        fclose($output);
        exit;
    }

    // Generate CSV for project stats
    private function generateProjectCSV($data) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=project_stats_report_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // CSV header
        fputcsv($output, [
            'Project Title', 'Location', 'Status', 'Start Date', 'End Date', 'NGO',
            'Total Applicants', 'Approved Volunteers', 'Pending Applications', 'Total Hours', 'Active Volunteers'
        ]);
        
        // CSV data
        foreach ($data as $row) {
            fputcsv($output, [
                $row['title'],
                $row['location'],
                $row['status'],
                $row['start_date'],
                $row['end_date'],
                $row['ngo_name'],
                $row['total_applicants'],
                $row['approved_volunteers'],
                $row['pending_applications'],
                $row['total_hours'],
                $row['active_volunteers']
            ]);
        }
        
        fclose($output);
        exit;
    }

    // Generate CSV for volunteer performance
    private function generateVolunteerCSV($data) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=volunteer_performance_report_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // CSV header
        fputcsv($output, [
            'Volunteer Name', 'Email', 'Phone', 'Total Projects Applied',
            'Approved Projects', 'Pending Applications', 'Total Hours', 'Projects with Hours', 'Last Activity'
        ]);
        
        // CSV data
        foreach ($data as $row) {
            fputcsv($output, [
                $row['name'],
                $row['email'],
                $row['phone'],
                $row['total_projects_applied'],
                $row['approved_projects'],
                $row['pending_applications'],
                $row['total_hours'],
                $row['projects_with_hours'],
                $row['last_activity']
            ]);
        }
        
        fclose($output);
        exit;
    }

    // Generate PDF for volunteer hours (simple implementation)
    private function generateHoursPDF($data, $filters) {
        // For a real implementation, you would use FPDF or TCPDF
        // This is a simplified version that outputs HTML that can be printed as PDF
        
        header('Content-Type: text/html; charset=utf-8');
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Volunteer Hours Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
                .summary { background: #f5f5f5; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
                .total { font-weight: bold; background-color: #e8f4fd; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Volunteer Hours Report</h1>
                <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
        ';
        
        if (!empty($filters['start_date']) || !empty($filters['end_date'])) {
            $html .= '<p>Period: ' . ($filters['start_date'] ?? 'Start') . ' to ' . ($filters['end_date'] ?? 'End') . '</p>';
        }
        
        $totalHours = array_sum(array_column($data, 'hours'));
        $totalEntries = count($data);
        
        $html .= '
            </div>
            <div class="summary">
                <h3>Summary</h3>
                <p>Total Hours: <strong>' . $totalHours . '</strong></p>
                <p>Total Entries: <strong>' . $totalEntries . '</strong></p>
                <p>Unique Volunteers: <strong>' . count(array_unique(array_column($data, 'volunteer_id'))) . '</strong></p>
                <p>Unique Projects: <strong>' . count(array_unique(array_column($data, 'project_id'))) . '</strong></p>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Hours</th>
                        <th>Project</th>
                        <th>Volunteer</th>
                        <th>NGO</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
        ';
        
        foreach ($data as $row) {
            $html .= '
                <tr>
                    <td>' . $row['log_date'] . '</td>
                    <td>' . $row['hours'] . '</td>
                    <td>' . $row['project_title'] . '</td>
                    <td>' . $row['volunteer_name'] . '</td>
                    <td>' . $row['ngo_name'] . '</td>
                    <td>' . ($row['description'] ?: '-') . '</td>
                </tr>
            ';
        }
        
        $html .= '
                <tr class="total">
                    <td colspan="1"><strong>Total</strong></td>
                    <td><strong>' . $totalHours . '</strong></td>
                    <td colspan="4"></td>
                </tr>
                </tbody>
            </table>
            <p style="margin-top: 30px; text-align: center; color: #666;">
                This report was generated by Volunteer Management System
            </p>
        </body>
        </html>
        ';
        
        echo $html;
        exit;
    }
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $reportController = new ReportController($mysqli);
    $filters = $_GET;
    
    if ($_GET['action'] === 'volunteer_hours') {
        $format = $_GET['format'] ?? 'json';
        unset($filters['action'], $filters['format']);
        $result = $reportController->generateVolunteerHoursReport($filters, $format);
        if ($format === 'json') {
            json_response($result);
        }
    } elseif ($_GET['action'] === 'project_stats') {
        $format = $_GET['format'] ?? 'json';
        unset($filters['action'], $filters['format']);
        $result = $reportController->generateProjectStatsReport($filters, $format);
        if ($format === 'json') {
            json_response($result);
        }
    } elseif ($_GET['action'] === 'volunteer_performance') {
        $format = $_GET['format'] ?? 'json';
        unset($filters['action'], $filters['format']);
        $result = $reportController->generateVolunteerPerformanceReport($filters, $format);
        if ($format === 'json') {
            json_response($result);
        }
    } elseif ($_GET['action'] === 'system_analytics') {
        $result = $reportController->getSystemAnalytics();
        json_response($result);
    }
}
?>