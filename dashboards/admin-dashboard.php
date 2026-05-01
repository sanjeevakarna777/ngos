<?php
// admin-dashboard.php - Admin Dashboard
session_start();
require_once 'db.php';

// Check if user is logged in and is admin
if (!SessionManager::isLoggedIn() || !SessionManager::isAdmin()) {
    header('Location: login.php');
    exit;
}

$user = SessionManager::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Rashtriya Sahayata</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }

        .header {
            background: linear-gradient(135deg, #000080, #0000cd);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            font-size: 2rem;
        }

        .logo h1 {
            font-size: 1.3rem;
            margin-bottom: 5px;
        }

        .logo p {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .nav-links {
            list-style: none;
            display: flex;
            gap: 15px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .dashboard-container {
            display: flex;
            gap: 20px;
            margin: 20px;
            max-width: 1400px;
            margin: 20px auto;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .user-info {
            padding: 25px;
            text-align: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .user-info h3 {
            margin: 10px 0 5px;
        }

        .user-info p {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .sidebar-menu {
            list-style: none;
            padding: 10px 0;
        }

        .sidebar-menu li a {
            display: block;
            padding: 12px 20px;
            color: #333;
            text-decoration: none;
            transition: background 0.3s;
        }

        .sidebar-menu li a:hover {
            background: #f0f2f5;
        }

        .sidebar-menu li a.active {
            background: #000080;
            color: white;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .main-content h2 {
            color: #000080;
            margin-bottom: 10px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        /* Sections */
        .section {
            margin-top: 30px;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #000080;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #000080;
        }

        /* Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .data-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        /* Badges */
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .badge-success {
            background: #28a745;
            color: white;
        }

        .badge-warning {
            background: #ffc107;
            color: #856404;
        }

        .badge-danger {
            background: #dc3545;
            color: white;
        }

        .badge-info {
            background: #17a2b8;
            color: white;
        }

        .badge-primary {
            background: #007bff;
            color: white;
        }

        /* Buttons */
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.85rem;
        }

        .btn-primary {
            background: #000080;
            color: white;
        }

        .btn-primary:hover {
            background: #0000cd;
        }

        /* Pending Approvals Card */
        .pending-card {
            background: #fff3e0;
            padding: 25px;
            border-radius: 12px;
            margin: 20px 0;
        }

        .pending-card h3 {
            color: #FF9933;
            margin-bottom: 15px;
        }

        .pending-count {
            font-size: 2rem;
            font-weight: bold;
            color: #000080;
            margin: 10px 0;
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .data-table {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">🇮🇳</div>
                <div>
                    <h1>Rashtriya Sahayata</h1>
                    <p>Admin Portal</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="../admin/manage-users.php">Manage Users</a></li>
                <li><a href="../admin/manage-requests.php">Manage Requests</a></li>
                <li><a href="../admin/donations.php">Donations</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="user-info">
                <div style="font-size: 3rem;">👨‍💼</div>
                <h3 id="userName"><?php echo htmlspecialchars($user['name']); ?></h3>
                <p id="userEmail"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="admin-dashboard.php" class="active">Dashboard</a></li>
                <li><a href="manage-users.php">Manage Users</a></li>
                <li><a href="manage-requests.php">Manage Requests</a></li>
                <li><a href="donations.php">View All Donations</a></li>
                <li><a href="admin-logs.php">Activity Logs</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <h2>Admin Dashboard</h2>
            <p style="margin-bottom: 20px;">Welcome back, <?php echo htmlspecialchars($user['name']); ?>! Here's what's happening today.</p>

            <!-- Stats Grid -->
            <div class="stats-grid" id="statsGrid">
                <div class="stat-card">
                    <div class="stat-value" id="totalUsers">-</div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="totalDonors">-</div>
                    <div class="stat-label">Total Donors</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="totalRequests">-</div>
                    <div class="stat-label">Help Requests</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="totalDonations">-</div>
                    <div class="stat-label">Total Donations</div>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div class="pending-card" id="pendingCard">
                <h3>⏳ Pending Approvals</h3>
                <div class="pending-count" id="pendingCount">Loading...</div>
                <a href="manage-requests.php?status=pending" class="btn btn-primary">Review Requests →</a>
            </div>

            <!-- Recent Donations -->
            <div class="section">
                <div class="section-title">Recent Donations</div>
                <table class="data-table" id="recentDonationsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Donor</th>
                            <th>Cause</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody id="recentDonationsList">
                        <tr><td colspan="4" class="loading">Loading...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Recent Help Requests -->
            <div class="section">
                <div class="section-title">Recent Help Requests</div>
                <table class="data-table" id="recentRequestsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Request ID</th>
                            <th>Title</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="recentRequestsList">
                        <tr><td colspan="5" class="loading">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Load dashboard data on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadDashboardStats();
        });

        async function loadDashboardStats() {
            try {
                const response = await fetch('admin-dashboard-handler.php?action=get_stats');
                const data = await response.json();
                
                if (data.success) {
                    // Update stats cards
                    document.getElementById('totalUsers').textContent = data.stats.total_users || 0;
                    document.getElementById('totalDonors').textContent = data.stats.total_donors || 0;
                    document.getElementById('totalRequests').textContent = data.stats.total_requests || 0;
                    document.getElementById('totalDonations').textContent = '₹' + formatNumber(data.stats.total_donations_amount || 0);
                    document.getElementById('pendingCount').textContent = data.stats.pending_requests || 0;
                    
                    // Update recent donations table
                    displayRecentDonations(data.recent_donations);
                    
                    // Update recent requests table
                    displayRecentRequests(data.recent_requests);
                } else {
                    console.error('Failed to load stats:', data.error);
                }
            } catch (error) {
                console.error('Error loading dashboard:', error);
            }
        }

        function displayRecentDonations(d