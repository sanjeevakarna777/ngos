
<?php
require_once '../includes/db.php';

if (!isLoggedIn() || !isDonor()) {
    header('Location: ../login.php');
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Get donor stats
$donations = $conn->query("SELECT COUNT(*) as count, SUM(amount) as total FROM donations WHERE donor_id = $user_id AND status='completed'")->fetch_assoc();
$unique_causes = $conn->query("SELECT COUNT(DISTINCT need_id) as count FROM donations WHERE donor_id = $user_id AND status='completed'")->fetch_assoc();

// Get recent donations
$recent = $conn->query("SELECT d.*, n.title as need_title FROM donations d JOIN fund_needs n ON d.need_id = n.id WHERE d.donor_id = $user_id ORDER BY d.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Dashboard - Rashtriya Sahayata</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--navy);
        }
        .welcome-banner {
            background: linear-gradient(135deg, var(--navy), #1a1a8e);
            color: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
        }
        .section-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--navy);
        }
        .donation-table {
            width: 100%;
            background: white;
            border-radius: 15px;
            overflow: hidden;
        }
        .donation-table th, .donation-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .donation-table th {
            background: var(--light-gray);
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
                    <p>Donor Dashboard</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="../index.php">Home</a></li>
                <li><a href="../fund-needs.php">Fund Needs</a></li>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="../logout.php" class="btn btn-outline">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container" style="margin: 30px auto;">
        <div class="welcome-banner">
            <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 🤝</h2>
            <p>Thank you for being a compassionate donor. Your generosity is changing lives across India.</p>
        </div>
        
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-value"><?php echo formatCurrency($donations['total'] ?? 0); ?></div>
                <div>Total Donated</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $donations['count'] ?? 0; ?></div>
                <div>Total Donations</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $unique_causes['count'] ?? 0; ?></div>
                <div>Causes Supported</div>
            </div>
        </div>
        
        <h3 class="section-title">📋 Your Recent Donations</h3>
        <table class="donation-table">
            <thead>
                <tr><th>Date</th><th>Cause</th><th>Amount</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if($recent->num_rows > 0): ?>
                    <?php while($row = $recent->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($row['need_title']); ?></td>
                        <td><?php echo formatCurrency($row['amount']); ?></td>
                        <td><span style="color: var(--green);">✓ Completed</span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center;">No donations yet. <a href="../fund-needs.php">Start donating →</a></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2024 Rashtriya Sahayata. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
<?php $conn->close(); ?>