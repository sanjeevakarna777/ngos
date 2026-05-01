<?php
// db.php - Database configuration for Rashtriya Sahayata (National Help Platform)
// Indian NGO Website with Indian Flag Theme

session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Change this to your MySQL password
define('DB_NAME', 'rashtriya_sahayata');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Get database connection
 * @return mysqli Database connection object
 */
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to UTF-8 for Indian language support
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

/**
 * Check if user is logged in
 * @return bool True if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 * @return bool True if user is admin
 */
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

/**
 * Check if user is donor
 * @return bool True if user is donor
 */
function isDonor() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'donor';
}

/**
 * Check if user is beneficiary
 * @return bool True if user is beneficiary
 */
function isBeneficiary() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'beneficiary';
}

/**
 * Get user data by ID
 * @param int $user_id User ID
 * @return array|null User data or null if not found
 */
function getUserData($user_id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $user;
}

/**
 * Get donation statistics for a user
 * @param int $user_id User ID
 * @return array Donation stats (total, count)
 */
function getDonationStats($user_id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT SUM(amount) as total, COUNT(*) as count FROM donations WHERE donor_id = ? AND status = 'completed'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $stats ?: ['total' => 0, 'count' => 0];
}

/**
 * Get all active fund requests
 * @return mysqli_result Active fund requests
 */
function getActiveRequests() {
    $conn = getConnection();
    $sql = "SELECT r.*, u.name as user_name, u.city, u.phone 
            FROM fund_requests r 
            LEFT JOIN users u ON r.user_id = u.id 
            WHERE r.status = 'active' 
            ORDER BY 
                CASE WHEN r.raised_amount / r.target_amount < 0.3 THEN 1 ELSE 2 END,
                r.created_at DESC";
    $result = $conn->query($sql);
    $conn->close();
    return $result;
}

/**
 * Get fund request by ID
 * @param int $id Request ID
 * @return array|null Request data
 */
function getRequestById($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT r.*, u.name, u.email, u.phone, u.city 
                            FROM fund_requests r 
                            LEFT JOIN users u ON r.user_id = u.id 
                            WHERE r.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $request = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $request;
}

/**
 * Get donations by request ID
 * @param int $request_id Request ID
 * @return mysqli_result Donations
 */
function getDonationsByRequest($request_id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT d.*, u.name as donor_name, u.city 
                           FROM donations d 
                           LEFT JOIN users u ON d.donor_id = u.id 
                           WHERE d.request_id = ? AND d.status = 'completed'
                           ORDER BY d.donation_date DESC");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    $conn->close();
    return $result;
}

/**
 * Get user's donation history
 * @param int $user_id User ID
 * @return mysqli_result Donation history
 */
function getUserDonations($user_id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT d.*, r.title as request_title, r.category 
                           FROM donations d 
                           LEFT JOIN fund_requests r ON d.request_id = r.id 
                           WHERE d.donor_id = ? 
                           ORDER BY d.donation_date DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    $conn->close();
    return $result;
}

/**
 * Get user's fund requests (for beneficiaries)
 * @param int $user_id User ID
 * @return mysqli_result User's requests
 */
function getUserRequests($user_id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM fund_requests WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    $conn->close();
    return $result;
}

/**
 * Create a new fund request
 * @param array $data Request data
 * @return bool|int Request ID on success, false on failure
 */
function createFundRequest($data) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO fund_requests (user_id, title, description, category, target_amount, beneficiary_name, beneficiary_age, hospital_name, created_date) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssdissi", 
        $data['user_id'],
        $data['title'],
        $data['description'],
        $data['category'],
        $data['target_amount'],
        $data['beneficiary_name'],
        $data['beneficiary_age'],
        $data['hospital_name'],
        $data['created_date']
    );
    
    if ($stmt->execute()) {
        $id = $stmt->insert_id;
        $stmt->close();
        $conn->close();
        return $id;
    }
    
    $stmt->close();
    $conn->close();
    return false;
}

/**
 * Process a donation
 * @param array $data Donation data
 * @return bool|int Donation ID on success, false on failure
 */
function processDonation($data) {
    $conn = getConnection();
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert donation
        $stmt = $conn->prepare("INSERT INTO donations (donor_id, request_id, amount, transaction_id, payment_method, message, is_anonymous, status) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, 'completed')");
        $stmt->bind_param("iidsssi", 
            $data['donor_id'],
            $data['request_id'],
            $data['amount'],
            $data['transaction_id'],
            $data['payment_method'],
            $data['message'],
            $data['is_anonymous']
        );
        $stmt->execute();
        $donation_id = $stmt->insert_id;
        $stmt->close();
        
        // Update request raised amount
        $stmt = $conn->prepare("UPDATE fund_requests SET raised_amount = raised_amount + ? WHERE id = ?");
        $stmt->bind_param("di", $data['amount'], $data['request_id']);
        $stmt->execute();
        $stmt->close();
        
        // Update donor stats
        $stmt = $conn->prepare("UPDATE users SET total_donated = total_donated + ?, donation_count = donation_count + 1 WHERE id = ?");
        $stmt->bind_param("di", $data['amount'], $data['donor_id']);
        $stmt->execute();
        $stmt->close();
        
        // Check if request is fully funded
        $stmt = $conn->prepare("SELECT raised_amount, target_amount FROM fund_requests WHERE id = ?");
        $stmt->bind_param("i", $data['request_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $request = $result->fetch_assoc();
        $stmt->close();
        
        if ($request['raised_amount'] >= $request['target_amount']) {
            $stmt = $conn->prepare("UPDATE fund_requests SET status = 'completed' WHERE id = ?");
            $stmt->bind_param("i", $data['request_id']);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        $conn->close();
        return $donation_id;
        
    } catch (Exception $e) {
        $conn->rollback();
        $conn->close();
        error_log("Donation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all users (for admin)
 * @return mysqli_result All users
 */
function getAllUsers() {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
    $conn->close();
    return $result;
}

/**
 * Get all donations (for admin)
 * @return mysqli_result All donations
 */
function getAllDonations() {
    $conn = getConnection();
    $result = $conn->query("SELECT d.*, u.name as donor_name, r.title as request_title 
                           FROM donations d 
                           LEFT JOIN users u ON d.donor_id = u.id 
                           LEFT JOIN fund_requests r ON d.request_id = r.id 
                           ORDER BY d.donation_date DESC");
    $conn->close();
    return $result;
}

/**
 * Get dashboard statistics
 * @return array Dashboard stats
 */
function getDashboardStats() {
    $conn = getConnection();
    $stats = [];
    
    // Total users
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $result->fetch_assoc()['count'];
    
    // Total donors
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'donor'");
    $stats['total_donors'] = $result->fetch_assoc()['count'];
    
    // Total beneficiaries
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'beneficiary'");
    $stats['total_beneficiaries'] = $result->fetch_assoc()['count'];
    
    // Total fund requests
    $result = $conn->query("SELECT COUNT(*) as count FROM fund_requests");
    $stats['total_requests'] = $result->fetch_assoc()['count'];
    
    // Active requests
    $result = $conn->query("SELECT COUNT(*) as count FROM fund_requests WHERE status = 'active'");
    $stats['active_requests'] = $result->fetch_assoc()['count'];
    
    // Total donations amount
    $result = $conn->query("SELECT SUM(amount) as total FROM donations WHERE status = 'completed'");
    $stats['total_donations'] = $result->fetch_assoc()['total'] ?? 0;
    
    // Total donations count
    $result = $conn->query("SELECT COUNT(*) as count FROM donations WHERE status = 'completed'");
    $stats['donations_count'] = $result->fetch_assoc()['count'];
    
    // Pending requests
    $result = $conn->query("SELECT COUNT(*) as count FROM fund_requests WHERE status = 'pending'");
    $stats['pending_requests'] = $result->fetch_assoc()['count'];
    
    $conn->close();
    return $stats;
}

/**
 * Update request status (admin)
 * @param int $request_id Request ID
 * @param string $status New status
 * @param string $remark Admin remark
 * @return bool Success status
 */
function updateRequestStatus($request_id, $status, $remark = '') {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE fund_requests SET status = ?, admin_remark = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $remark, $request_id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $success;
}

/**
 * Update user status (admin)
 * @param int $user_id User ID
 * @param bool $is_active Active status
 * @return bool Success status
 */
function updateUserStatus($user_id, $is_active) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $is_active, $user_id);
    $success = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $success;
}

/**
 * Log admin action
 * @param int $admin_id Admin ID
 * @param string $action Action performed
 * @param string $details Action details
 */
function logAdminAction($admin_id, $action, $details) {
    $conn = getConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $admin_id, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

/**
 * Get impact statistics for homepage
 * @return mysqli_result Impact stats
 */
function getImpactStats() {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM impact_stats");
    $conn->close();
    return $result;
}

/**
 * Format currency in Indian Rupees
 * @param float $amount Amount
 * @return string Formatted currency
 */
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

/**
 * Get category name from category code
 * @param string $category Category code
 * @return string Category name
 */
function getCategoryName($category) {
    $categories = [
        'medical' => 'Medical Emergency',
        'education' => 'Education Support',
        'disaster' => 'Disaster Relief',
        'other' => 'Other Causes'
    ];
    return $categories[$category] ?? 'Other';
}

/**
 * Get category icon
 * @param string $category Category code
 * @return string Icon emoji
 */
function getCategoryIcon($category) {
    $icons = [
        'medical' => '🏥',
        'education' => '📚',
        'disaster' => '🌊',
        'other' => '🤝'
    ];
    return $icons[$category] ?? '🤝';
}
?>