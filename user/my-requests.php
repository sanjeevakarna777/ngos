<?php
// my-requests-handler.php - Handles fetching user's help requests
session_start();
require_once 'db.php';

class HelpRequestManager {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function getUserRequests($user_id) {
        try {
            $query = "SELECT 
                        id,
                        request_id,
                        title,
                        amount_needed,
                        amount_raised,
                        status,
                        priority,
                        category,
                        created_at,
                        (amount_raised / amount_needed * 100) as progress_percentage
                      FROM help_requests 
                      WHERE user_id = :user_id 
                      ORDER BY created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':user_id' => $user_id]);
            
            $requests = $stmt->fetchAll();
            
            // Format data for display
            foreach ($requests as &$request) {
                $request['created_at_formatted'] = date('d M Y', strtotime($request['created_at']));
                $request['amount_needed_formatted'] = '₹' . number_format($request['amount_needed'], 2);
                $request['amount_raised_formatted'] = '₹' . number_format($request['amount_raised'], 2);
                $request['progress_percentage'] = round($request['progress_percentage'], 1);
                
                // Add status badge class
                $request['status_badge'] = $this->getStatusBadge($request['status']);
                $request['priority_badge'] = $this->getPriorityBadge($request['priority']);
            }
            
            return [
                'success' => true,
                'data' => $requests
            ];
            
        } catch (PDOException $e) {
            error_log("Error fetching user requests: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to fetch requests'
            ];
        }
    }
    
    private function getStatusBadge($status) {
        $badges = [
            'pending' => '<span class="badge badge-warning">Pending</span>',
            'approved' => '<span class="badge badge-info">Approved</span>',
            'in_progress' => '<span class="badge badge-primary">In Progress</span>',
            'completed' => '<span class="badge badge-success">Completed</span>',
            'rejected' => '<span class="badge badge-danger">Rejected</span>'
        ];
        return $badges[$status] ?? '<span class="badge badge-secondary">' . $status . '</span>';
    }
    
    private function getPriorityBadge($priority) {
        $badges = [
            'low' => '<span class="badge badge-low">Low</span>',
            'medium' => '<span class="badge badge-medium">Medium</span>',
            'high' => '<span class="badge badge-high">High</span>',
            'critical' => '<span class="badge badge-critical">Critical</span>'
        ];
        return $badges[$priority] ?? '<span class="badge badge-medium">' . $priority . '</span>';
    }
    
    public function getRequestStats($user_id) {
        try {
            $query = "SELECT 
                        COUNT(*) as total_requests,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
                        SUM(amount_raised) as total_raised,
                        SUM(amount_needed) as total_needed
                      FROM help_requests 
                      WHERE user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':user_id' => $user_id]);
            
            return $stmt->fetch();
            
        } catch (PDOException $e) {
            error_log("Error fetching stats: " . $e->getMessage());
            return null;
        }
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    if (!SessionManager::isLoggedIn()) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
    
    $user_id = SessionManager::getCurrentUser();
    $manager = new HelpRequestManager(getDB());
    
    if ($_GET['action'] === 'get_requests') {
        $result = $manager->getUserRequests($user_id);
        echo json_encode($result);
    } elseif ($_GET['action'] === 'get_stats') {
        $stats = $manager->getRequestStats($user_id);
        echo json_encode(['success' => true, 'data' => $stats]);
    }
    exit;
}
?>