<?php
require_once 'includes/db.php';

$conn = getConnection();

// Get filter parameters
$category = $_GET['category'] ?? '';
$priority = $_GET['priority'] ?? '';

// Build query
$sql = "SELECT n.*, u.full_name as org_name FROM fund_needs n JOIN users u ON n.user_id = u.id WHERE n.status = 'active'";
$params = [];
$types = "";

if (!empty($category)) {
    $sql .= " AND n.category = ?";
    $params[] = $category;
    $types .= "s";
}
if (!empty($priority)) {
    $sql .= " AND n.priority = ?";
    $params[] = $priority;
    $types .= "s";
}
$sql .= " ORDER BY FIELD(n.priority, 'critical', 'high', 'medium', 'low'), n.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$requests = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fund Needs - Rashtriya Sahayata</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin: 30px 0;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
        }
        .filter-bar select, .filter-bar input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
        }
        .filter-bar .btn-filter {
            background: var(--navy);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 10px;
            cursor: pointer;
        }
        .filter-bar .btn-reset {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 10px;
            cursor: pointer;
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
                    <p>Fund Needs - Support Small NGOs</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="fund-needs.php" class="active">Fund Needs</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if(isLoggedIn()): ?>
                    <li><a href="logout.php" class="btn btn-outline">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn btn-outline">Login</a></li>
                    <li><a href="register.php" class="btn btn-primary">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <div class="container">
        <h2 class="section-title">🇮🇳 All Fund Needs</h2>
        <p class="section-subtitle">Browse through active fundraisers and support the causes you care about</p>
        
        <div class="filter-bar">
            <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                <select name="category">
                    <option value="">All Categories</option>
                    <option value="medical" <?php echo $category == 'medical' ? 'selected' : ''; ?>>🏥 Medical</option>
                    <option value="education" <?php echo $category == 'education' ? 'selected' : ''; ?>>📚 Education</option>
                    <option value="disaster" <?php echo $category == 'disaster' ? 'selected' : ''; ?>>🌊 Disaster Relief</option>
                    <option value="food" <?php echo $category == 'food' ? 'selected' : ''; ?>>🍲 Food</option>
                    <option value="shelter" <?php echo $category == 'shelter' ? 'selected' : ''; ?>>🏠 Shelter</option>
                </select>
                <select name="priority">
                    <option value="">All Priorities</option>
                    <option value="critical" <?php echo $priority == 'critical' ? 'selected' : ''; ?>>🔴 Critical</option>
                    <option value="high" <?php echo $priority == 'high' ? 'selected' : ''; ?>>🟠 High</option>
                    <option value="medium" <?php echo $priority == 'medium' ? 'selected' : ''; ?>>🟡 Medium</option>
                    <option value="low" <?php echo $priority == 'low' ? 'selected' : ''; ?>>🟢 Low</option>
                </select>
                <button type="submit" class="btn-filter">Apply Filters</button>
                <a href="fund-needs.php" class="btn-reset">Reset</a>
            </form>
        </div>
        
        <div class="card-grid">
            <?php if($requests->num_rows == 0): ?>
                <div style="text-align: center; padding: 60px; background: white; border-radius: 20px;">
                    <p>No active fund needs found at the moment.</p>
                </div>
            <?php else: ?>
                <?php while($need = $requests->fetch_assoc()): 
                    $progress = ($need['current_amount'] / $need['target_amount']) * 100;
                    $remaining = $need['target_amount'] - $need['current_amount'];
                ?>
                <div class="fund-card">
                    <div class="card-header">
                        <span class="card-category"><?php echo getCategoryIcon($need['category']); ?> <?php echo ucfirst($need['category']); ?></span>
                        <?php if($need['priority'] == 'critical'): ?>
                            <span class="priority-badge priority-critical">🔴 URGENT</span>
                        <?php elseif($need['priority'] == 'high'): ?>
                            <span class="priority-badge priority-high">🟠 HIGH</span>
                        <?php endif; ?>
                        <div class="card-title"><?php echo htmlspecialchars($need['title']); ?></div>
                    </div>
                    <div class="card-body">
                        <div class="card-description">
                            <?php echo htmlspecialchars(substr($need['description'], 0, 100)); ?>...
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo min($progress, 100); ?>%"></div>
                        </div>
                        <div class="amount-row">
                            <span>Raised: <?php echo formatCurrency($need['current_amount']); ?></span>
                            <span>Goal: <?php echo formatCurrency($need['target_amount']); ?></span>
                        </div>
                        <div class="amount-row">
                            <span>⚡ Need: <?php echo formatCurrency($remaining); ?></span>
                            <span>📅 <?php echo $need['days_remaining']; ?> days left</span>
                        </div>
                        <div class="org-name">
                            <i class="fas fa-hand-holding-heart"></i> <?php echo htmlspecialchars($need['org_name']); ?> • <?php echo htmlspecialchars($need['location']); ?>
                        </div>
                        <a href="donate.php?need_id=<?php echo $need['id']; ?>" class="btn btn-primary" style="width:100%; text-align:center; margin-top:15px;">Donate Now →</a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2024 Rashtriya Sahayata. All rights reserved. | Made with 🇮🇳 for India's Small NGOs</p>
            </div>
        </div>
    </footer>
</body>
</html>
<?php $conn->close(); ?>