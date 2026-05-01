<?php
require_once '../config/db.php';

// Check if donor is logged in
if (!SessionManager::isLoggedIn()) {
    header("Location: ../index.html");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Fetch current needs
$query = "SELECT * FROM current_needs WHERE status = 'active' ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$needs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Current Fund Needs - RaktDaan</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .needs-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            padding: 20px 0;
        }
        .need-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .progress-bar {
            width: 100%;
            height: 30px;
            background: #f0f0f0;
            border-radius: 15px;
            overflow: hidden;
            margin: 15px 0;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50, #45a049);
            transition: width 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        .btn-donate {
            display: inline-block;
            background: #ff6b35;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
        }
        .stats {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo">
                <div class="flag-stripes"></div>
                <div><h1>🇮🇳 Current Needs 🇮🇳</h1></div>
            </div>
            <ul class="nav-links">
                <li><a href="../dashboards/donor-dashboard.php">Dashboard</a></li>
                <li><a href="donate.php">Donate</a></li>
                <li><a href="donation-history.php">History</a></li>
                <li><a href="#" onclick="logout()">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <h2 style="margin: 30px 0; color: #000080;">Current Fund Requirements</h2>
        
        <div class="needs-container">
            <?php foreach($needs as $need): 
                $percentage = ($need['collected_amount'] / $need['target_amount']) * 100;
                $remaining = $need['target_amount'] - $need['collected_amount'];
            ?>
            <div class="need-card">
                <h3><?php echo htmlspecialchars($need['title']); ?></h3>
                <p><?php echo htmlspecialchars($need['description']); ?></p>
                
                <div class="stats">
                    <strong>Goal: ₹<?php echo number_format($need['target_amount'], 2); ?></strong>
                    <strong>Collected: ₹<?php echo number_format($need['collected_amount'], 2); ?></strong>
                </div>
                
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%">
                        <?php echo round($percentage, 1); ?>%
                    </div>
                </div>
                
                <div class="stats">
                    <span>Remaining: ₹<?php echo number_format($remaining, 2); ?></span>
                    <span>Status: <?php echo $percentage >= 100 ? 'Completed' : 'Active'; ?></span>
                </div>
                
                <a href="donate.php?need=<?php echo $need['id']; ?>" class="btn-donate">
                    Donate Now
                </a>
            </div>
            <?php endforeach; ?>
        </div>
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
