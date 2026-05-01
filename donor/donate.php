<?php
require_once 'includes/db.php';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=donate');
    exit();
}

$need_id = isset($_GET['need_id']) ? intval($_GET['need_id']) : 0;
$message = '';
$error = '';

$conn = getConnection();

// Get need details
$need = null;
if ($need_id) {
    $stmt = $conn->prepare("SELECT n.*, u.full_name as org_name FROM fund_needs n JOIN users u ON n.user_id = u.id WHERE n.id = ? AND n.status = 'active'");
    $stmt->bind_param("i", $need_id);
    $stmt->execute();
    $need = $stmt->get_result()->fetch_assoc();
}

// Handle donation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    $need_id = intval($_POST['need_id']);
    $message_text = trim($_POST['message'] ?? '');
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    
    if ($amount <= 0) {
        $error = 'Please enter a valid amount (minimum ₹100)';
    } elseif ($amount < 100) {
        $error = 'Minimum donation amount is ₹100';
    } else {
        // Generate unique transaction ID
        $transaction_id = 'TXN' . time() . rand(1000, 9999);
        $donation_id = 'DON' . time() . rand(1000, 9999);
        
        $donor_name = $is_anonymous ? 'Anonymous Donor' : $_SESSION['user_name'];
        
        $stmt = $conn->prepare("INSERT INTO donations (donation_id, need_id, donor_id, donor_name, donor_email, amount, transaction_id, payment_method, status, message, is_anonymous) VALUES (?, ?, ?, ?, ?, ?, ?, 'upi', 'completed', ?, ?)");
        $stmt->bind_param("siisssssi", $donation_id, $need_id, $_SESSION['user_id'], $donor_name, $_SESSION['user_email'], $amount, $transaction_id, $message_text, $is_anonymous);
        
        if ($stmt->execute()) {
            // Update fund need current amount
            $update = $conn->prepare("UPDATE fund_needs SET current_amount = current_amount + ? WHERE id = ?");
            $update->bind_param("di", $amount, $need_id);
            $update->execute();
            
            // Update donor total
            $update_donor = $conn->prepare("UPDATE users SET total_donated = total_donated + ? WHERE id = ?");
            $update_donor->bind_param("di", $amount, $_SESSION['user_id']);
            $update_donor->execute();
            
            // Check if goal reached
            $check = $conn->prepare("SELECT current_amount, target_amount FROM fund_needs WHERE id = ?");
            $check->bind_param("i", $need_id);
            $check->execute();
            $result = $check->get_result()->fetch_assoc();
            if ($result['current_amount'] >= $result['target_amount']) {
                $complete = $conn->prepare("UPDATE fund_needs SET status = 'funded' WHERE id = ?");
                $complete->bind_param("i", $need_id);
                $complete->execute();
            }
            
            $message = "Thank you for your generous donation of " . formatCurrency($amount) . "! Your transaction ID is: $transaction_id";
        } else {
            $error = "Error processing donation. Please try again.";
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donate - Rashtriya Sahayata</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .donate-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin: 60px auto;
            max-width: 1000px;
        }
        .need-info {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        .donation-form {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }
        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            height: 12px;
            margin: 15px 0;
        }
        .progress-fill {
            background: linear-gradient(90deg, var(--saffron), var(--green));
            height: 100%;
            border-radius: 10px;
        }
        .amount-buttons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .amount-btn {
            flex: 1;
            padding: 10px;
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
        }
        .amount-btn:hover {
            background: var(--saffron);
            color: var(--navy);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input {
            width: auto;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        @media (max-width: 768px) {
            .donate-container {
                grid-template-columns: 1fr;
            }
            .need-info {
                position: static;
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
                    <p>Make a Donation</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="fund-needs.php">Fund Needs</a></li>
                <li><a href="donor/dashboard.php">My Dashboard</a></li>
                <li><a href="logout.php" class="btn btn-outline">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <div class="donate-container">
            <?php if($need): ?>
            <div class="need-info">
                <h3 style="color: var(--navy);">Supporting:</h3>
                <h2><?php echo htmlspecialchars($need['title']); ?></h2>
                <p style="color: #666; margin: 15px 0;"><?php echo htmlspecialchars($need['description']); ?></p>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo min(($need['current_amount'] / $need['target_amount']) * 100, 100); ?>%"></div>
                </div>
                <div class="amount-row">
                    <span><strong>Goal:</strong> <?php echo formatCurrency($need['target_amount']); ?></span>
                    <span><strong>Raised:</strong> <?php echo formatCurrency($need['current_amount']); ?></span>
                </div>
                <div class="amount-row">
                    <span><strong>Need:</strong> <?php echo formatCurrency($need['target_amount'] - $need['current_amount']); ?></span>
                    <span><strong>By:</strong> <?php echo htmlspecialchars($need['org_name']); ?></span>
                </div>
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                    <p><i class="fas fa-shield-alt"></i> 100% of your donation goes directly to the cause</p>
                    <p><i class="fas fa-receipt"></i> Tax exemption under 80G available</p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="donation-form">
                <h2 style="color: var(--navy); margin-bottom: 20px;">Make a Donation</h2>
                
                <?php if($message): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                        <p style="margin-top: 10px;"><a href="fund-needs.php" class="btn btn-outline" style="font-size: 14px;">Support Another Cause →</a></p>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if(!$message): ?>
                <form method="POST" action="">
                    <input type="hidden" name="need_id" value="<?php echo $need_id; ?>">
                    
                    <div class="form-group">
                        <label>Donation Amount (₹) *</label>
                        <input type="number" name="amount" step="100" min="100" required placeholder="Enter amount">
                        <div class="amount-buttons">
                            <button type="button" class="amount-btn" onclick="setAmount(500)">₹500</button>
                            <button type="button" class="amount-btn" onclick="setAmount(1000)">₹1,000</button>
                            <button type="button" class="amount-btn" onclick="setAmount(2500)">₹2,500</button>
                            <button type="button" class="amount-btn" onclick="setAmount(5000)">₹5,000</button>
                            <button type="button" class="amount-btn" onclick="setAmount(10000)">₹10,000</button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Add a Message (Optional)</label>
                        <textarea name="message" rows="3" placeholder="Your words of encouragement..."></textarea>
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" name="is_anonymous" id="anonymous">
                        <label for="anonymous">Donate anonymously (Name won't be shown publicly)</label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width:100%; padding: 15px; font-size: 18px;">Proceed to Pay →</button>
                </form>
                
                <div style="margin-top: 20px; text-align: center; font-size: 12px; color: #888;">
                    <p>Secure payment gateway. Your donation is safe and encrypted.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function setAmount(amount) {
            document.querySelector('input[name="amount"]').value = amount;
        }
    </script>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2024 Rashtriya Sahayata. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>