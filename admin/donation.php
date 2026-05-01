<?php
require_once '../config/db.php';

// Check if user is logged in
if (!isAuthenticated()) {
    header('Location: ../auth/login.php?redirect=donate');
    exit();
}

$need_id = isset($_GET['need_id']) ? intval($_GET['need_id']) : null;
$message = '';
$error = '';

// Handle donation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    $donation_type = $_POST['donation_type'];
    $need_id = isset($_POST['need_id']) ? intval($_POST['need_id']) : null;
    $notes = $_POST['notes'] ?? '';
    
    if ($amount <= 0) {
        $error = 'Please enter a valid amount';
    } else {
        // Generate unique transaction ID
        $transaction_id = 'TXN' . time() . rand(1000, 9999);
        
        $conn = getConnection();
        $sql = "INSERT INTO donations (user_id, amount, donation_type, transaction_id, status, notes, need_id) 
                VALUES (?, ?, ?, ?, 'pending', ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("idsssi", $_SESSION['user_id'], $amount, $donation_type, $transaction_id, $notes, $need_id);
        
        if ($stmt->execute()) {
            $message = "Thank you for your generous donation! Your transaction ID is: $transaction_id";
            // Clear form
            $amount = '';
        } else {
            $error = "Error processing donation. Please try again.";
        }
        
        $stmt->close();
        $conn->close();
    }
}

// Get fund need details if specified
$need = null;
if ($need_id) {
    $sql = "SELECT * FROM fund_needs WHERE id = ? AND status = 'active'";
    $result = executeQuery($sql, [$need_id], "i");
    $need = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donate - RaktDaan</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .donate-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
        }
        
        .donation-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #dc3545;
        }
        
        .amount-buttons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .amount-btn {
            flex: 1;
            padding: 10px;
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .amount-btn:hover {
            background: #dc3545;
            color: white;
        }
        
        .submit-btn {
            background: #dc3545;
            color: white;
            padding: 15px;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        
        .submit-btn:hover {
            background: #c82333;
        }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .need-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <div class="flag-stripes"></div>
            <div><h1>🇮🇳 Donate 🇮🇳</h1></div>
        </div>
        <ul class="nav-links">
            <li><a href="../dashboards/donor-dashboard.php">Dashboard</a></li>
            <li><a href="current-needs.php">Current Needs</a></li>
            <li><a href="donation-history.php">History</a></li>
            <li><a href="../auth/logout.php">Logout</a></li>
        </ul>
    </header>

    <div class="donate-container">
        <h1>Make a Donation</h1>
        <p>Your contribution helps us save lives. Thank you for your support!</p>
        
        <?php if($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($need): ?>
        <div class="need-info">
            <strong>Supporting:</strong> <?php echo htmlspecialchars($need['title']); ?><br>
            <strong>Goal:</strong> ₹<?php echo number_format($need['target_amount']); ?> | 
            <strong>Raised:</strong> ₹<?php echo number_format($need['current_amount']); ?>
        </div>
        <?php endif; ?>
        
        <div class="donation-form">
            <form method="POST" action="">
                <?php if($need_id): ?>
                    <input type="hidden" name="need_id" value="<?php echo $need_id; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Donation Amount (₹)</label>
                    <input type="number" name="amount" step="100" min="100" required 
                           placeholder="Enter amount in INR" value="<?php echo isset($amount) ? $amount : ''; ?>">
                    <div class="amount-buttons">
                        <button type="button" class="amount-btn" onclick="setAmount(500)">₹500</button>
                        <button type="button" class="amount-btn" onclick="setAmount(1000)">₹1,000</button>
                        <button type="button" class="amount-btn" onclick="setAmount(2500)">₹2,500</button>
                        <button type="button" class="amount-btn" onclick="setAmount(5000)">₹5,000</button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Donation Type</label>
                    <select name="donation_type" required>
                        <option value="money">Monetary Donation</option>
                        <option value="blood">Blood Donation</option>
                        <option value="platelets">Platelets Donation</option>
                        <option value="plasma">Plasma Donation</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Additional Notes (Optional)</label>
                    <textarea name="notes" rows="3" placeholder="Any specific instructions or message..."></textarea>
                </div>
                
                <button type="submit" class="submit-btn">Proceed to Donation →</button>
            </form>
        </div>
    </div>
    
    <script>
        function setAmount(amount) {
            document.querySelector('input[name="amount"]').value = amount;
        }
    </script>
</body>
</html>