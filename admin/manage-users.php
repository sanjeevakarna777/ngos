<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!SessionManager::isLoggedIn() || !SessionManager::isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$userManager = new UserManager($db);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'update_status':
            if (isset($_POST['user_id']) && isset($_POST['status'])) {
                $result = $userManager->updateUserStatus($_POST['user_id'], $_POST['status']);
                echo json_encode(['success' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
            }
            break;
            
        case 'delete_user':
            if (isset($_POST['user_id'])) {
                $result = $userManager->deleteUser($_POST['user_id']);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
            }
            break;
            
        case 'add_user':
            $result = $userManager->addUser($_POST);
            echo json_encode($result);
            break;
            
        case 'update_user':
            if (isset($_POST['user_id'])) {
                $result = $userManager->updateUser($_POST['user_id'], $_POST);
                echo json_encode($result);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
            }
            break;
            
        case 'get_stats':
            $stats = $userManager->getStatistics();
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit();
}

// Get filters for initial load
$filters = [
    'user_type' => $_GET['type'] ?? 'all',
    'status' => $_GET['status'] ?? 'all',
    'search' => $_GET['search'] ?? ''
];

$users = $userManager->getAllUsers($filters);
$stats = $userManager->getStatistics();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Rashtriya Sahayata</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-card h3 {
            margin: 0 0 10px 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            margin: 0;
        }
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .filter-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        .filter-group select, .filter-group input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn-filter {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-reset {
            background: #f44336;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            width: 50%;
            max-width: 500px;
            border-radius: 10px;
            position: relative;
        }
        .close {
            position: absolute;
            right: 20px;
            top: 10px;
            font-size: 28px;
            cursor: pointer;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn-submit {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        .btn-edit, .btn-delete, .btn-toggle {
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-edit {
            background: #2196F3;
            color: white;
        }
        .btn-delete {
            background: #f44336;
            color: white;
        }
        .btn-toggle {
            background: #FF9800;
            color: white;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-active {
            background: #4CAF50;
            color: white;
        }
        .status-inactive {
            background: #FF9800;
            color: white;
        }
        .status-suspended {
            background: #f44336;
            color: white;
        }
        .search-box {
            flex: 1;
            min-width: 200px;
        }
        .btn-add {
            background: #4CAF50;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-left: auto;
        }
        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #333;
            color: white;
            padding: 12px 20px;
            border-radius: 5px;
            z-index: 1000;
            display: none;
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
                    <p>Admin - Manage Users</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="../dashboards/admin-dashboard.php">Dashboard</a></li>
                <li><a href="#" onclick="logout()">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <h2 style="margin: 30px 0 20px 0; color: #000080;">Manage All Users</h2>
        
        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Users</h3>
                <p class="number"><?php echo $stats['total_users']; ?></p>
            </div>
            <div class="stat-card">
                <h3>New (30 days)</h3>
                <p class="number"><?php echo $stats['recent_registrations']; ?></p>
            </div>
            <?php foreach($stats['users_by_type'] as $type): ?>
            <div class="stat-card">
                <h3><?php echo ucfirst($type['user_type']); ?>s</h3>
                <p class="number"><?php echo $type['count']; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Filter Bar -->
        <div class="filter-bar">
            <form method="GET" action="" id="filterForm">
                <div class="filter-group">
                    <select name="type" id="userType">
                        <option value="all">All Types</option>
                        <option value="admin" <?php echo $filters['user_type'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="donor" <?php echo $filters['user_type'] == 'donor' ? 'selected' : ''; ?>>Donor</option>
                        <option value="recipient" <?php echo $filters['user_type'] == 'recipient' ? 'selected' : ''; ?>>Recipient</option>
                        <option value="volunteer" <?php echo $filters['user_type'] == 'volunteer' ? 'selected' : ''; ?>>Volunteer</option>
                    </select>
                    
                    <select name="status" id="status">
                        <option value="all">All Status</option>
                        <option value="active" <?php echo $filters['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $filters['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?php echo $filters['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                    
                    <input type="text" name="search" placeholder="Search by name, email or phone" 
                           value="<?php echo htmlspecialchars($filters['search']); ?>" class="search-box">
                    
                    <button type="submit" class="btn-filter">Filter</button>
                    <button type="button" onclick="resetFilters()" class="btn-filter btn-reset">Reset</button>
                    <button type="button" onclick="openAddUserModal()" class="btn-add">+ Add User</button>
                </div>
            </form>
        </div>
        
        <!-- Users Table -->
        <table class="data-table" id="usersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Type</th>
                    <th>Total Donated</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($users) > 0): ?>
                    <?php foreach($users as $user): ?>
                    <tr id="user-row-<?php echo $user['id']; ?>">
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone']); ?></td>
                        <td><?php echo ucfirst($user['user_type']); ?></td>
                        <td>₹<?php echo number_format($user['total_donated'] ?? 0, 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('d-m-Y', strtotime($user['created_at'])); ?></td>
                        <td class="action-buttons">
                            <button onclick="editUser(<?php echo $user['id']; ?>)" class="btn-edit">Edit</button>
                            <button onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')" 
                                    class="btn-toggle">Toggle Status</button>
                            <button onclick="deleteUser(<?php echo $user['id']; ?>)" class="btn-delete">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center;">No users found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Add/Edit User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 id="modalTitle">Add New User</h3>
            <form id="userForm">
                <input type="hidden" id="userId" name="user_id">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Phone *</label>
                    <input type="tel" id="phone" name="phone" required>
                </div>
                <div class="form-group">
                    <label>Password <?php echo isset($isEdit) ? '(Leave blank to keep unchanged)' : '*'; ?></label>
                    <input type="password" id="password" name="password" <?php echo !isset($isEdit) ? 'required' : ''; ?>>
                </div>
                <div class="form-group">
                    <label>User Type *</label>
                    <select id="user_type" name="user_type" required>
                        <option value="donor">Donor</option>
                        <option value="recipient">Recipient</option>
                        <option value="volunteer">Volunteer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select id="status_select" name="status" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Save User</button>
            </form>
        </div>
    </div>

    <div id="toast" class="toast"></div>

    <script>
        function logout() {
            if(confirm('Are you sure you want to logout?')) {
                window.location.href = '../logout.php';
            }
        }
        
        function resetFilters() {
            window.location.href = 'manage-users.php';
        }
        
        function showToast(message, isError = false) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.style.backgroundColor = isError ? '#f44336' : '#4CAF50';
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }
        
        function openAddUserModal() {
            document.getElementById('modalTitle').textContent = 'Add New User';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('userModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('userModal').style.display = 'none';
        }
        
        function editUser(userId) {
            // Fetch user data via AJAX
            fetch(`get-user.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('modalTitle').textContent = 'Edit User';
                        document.getElementById('userId').value = data.user.id;
                        document.getElementById('name').value = data.user.name;
                        document.getElementById('email').value = data.user.email;
                        document.getElementById('phone').value = data.user.phone;
                        document.getElementById('user_type').value = data.user.user_type;
                        document.getElementById('status_select').value = data.user.status;
                        document.getElementById('password').required = false;
                        document.getElementById('userModal').style.display = 'block';
                    } else {
                        showToast('Failed to load user data', true);
                    }
                })
                .catch(error => {
                    showToast('Error loading user data', true);
                });
        }
        
        function deleteUser(userId) {
            if(confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                fetch('manage-users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `action=delete_user&user_id=${userId}`
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        showToast('User deleted successfully');
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        showToast(data.message || 'Failed to delete user', true);
                    }
                });
            }
        }
        
        function toggleUserStatus(userId, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            if(confirm(`Are you sure you want to ${newStatus} this user?`)) {
                fetch('manage-users.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `action=update_status&user_id=${userId}&status=${newStatus}`
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        showToast(`User status updated to ${newStatus}`);
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        showToast('Failed to update status', true);
                    }
                });
            }
        }
        
        document.getElementById('userForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const userId = document.getElementById('userId').value;
            const action = userId ? 'update_user' : 'add_user';
            const formData = new FormData(this);
            formData.append('action', action);
            
            fetch('manage-users.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    showToast(userId ? 'User updated successfully' : 'User added successfully');
                    closeModal();
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast(data.message || 'Operation failed', true);
                }
            });
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('userModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>