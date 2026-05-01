<?php
require_once '../config/db.php';

// Check if admin is logged in
if (!SessionManager::isLoggedIn() || !SessionManager::isAdmin()) {
    header("Location: ../index.html");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Fetch all donors
$query = "SELECT id, name, email, phone, total_donated, created_at as join_date 
          FROM users 
          WHERE user_type = 'donor' 
          ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$donors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle donor deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $deleteId = $_GET['delete'];
    $deleteQuery = "DELETE FROM users WHERE id = :id AND user_type = 'donor'";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $deleteId);
    
    if ($deleteStmt->execute()) {
        header("Location: manage-donors.php?msg=deleted");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Donors - Rashtriya Sahayata</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .success-msg {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .action-btns {
            display: flex;
            gap: 10px;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 3px;
            font-size: 12px;
        }
        .btn-delete:hover {
            background: #c82333;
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
                    <p>Admin - Manage Donors</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="../dashboards/admin-dashboard.php">Dashboard</a></li>
                <li><a href="#" onclick="logout()">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <h2 style="margin: 30px 0; color: #000080;">Manage Donors</h2>
        
        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
            <div class="success-msg">Donor deleted successfully!</div>
        <?php endif; ?>
        
        <table class="data-table" id="donorsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Total Donated (₹)</th>
                    <th>Join Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($donors as $donor): ?>
                <tr>
                    <td><?php echo htmlspecialchars($donor['id']); ?></td>
                    <td><?php echo htmlspecialchars($donor['name']); ?></td>
                    <td><?php echo htmlspecialchars($donor['email']); ?></td>
                    <td><?php echo htmlspecialchars($donor['phone']); ?></td>
                    <td>₹<?php echo number_format($donor['total_donated'], 2); ?></td>
                    <td><?php echo date('d-m-Y', strtotime($donor['join_date'])); ?></td>
                    <td class="action-btns">
                        <a href="view-donor.php?id=<?php echo $donor['id']; ?>" class="btn btn-primary">View</a>
                        <a href="?delete=<?php echo $donor['id']; ?>" 
                           class="btn-delete" 
                           onclick="return confirm('Are you sure you want to delete this donor?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
    function logout() {
        if(confirm('Are you sure you want to logout?')) {
            window.location.href = '../logout.php';
        }
    }
    </script>
</body>
</html>