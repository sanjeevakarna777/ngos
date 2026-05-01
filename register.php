<?php
require_once 'includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = $_POST['user_type'];
    $organization_name = trim($_POST['organization_name'] ?? '');
    $registration_number = trim($_POST['registration_number'] ?? '');
    $city = trim($_POST['city'] ?? '');
    
    // Validation
    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        $conn = getConnection();
        
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Email already registered';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password, user_type, organization_name, registration_number, city) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $full_name, $email, $phone, $hashed_password, $user_type, $organization_name, $registration_number, $city);
            
            if ($stmt->execute()) {
                $success = 'Registration successful! Please login.';
                // Clear form data
                $full_name = $email = $phone = $organization_name = $registration_number = $city = '';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Rashtriya Sahayata</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 60px auto;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }
        .form-container h2 {
            text-align: center;
            color: var(--navy);
            margin-bottom: 10px;
        }
        .form-container p {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            transition: 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--saffron);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--green), var(--dark-green));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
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
                    <p>Create Your Account</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="fund-needs.php">Fund Needs</a></li>
                <li><a href="login.php" class="btn btn-outline">Login</a></li>
            </ul>
        </div>
    </header>

    <div class="form-container">
        <h2><i class="fas fa-user-plus"></i> Join the Movement</h2>
        <p>Become a part of India's largest NGO crowdfunding platform</p>
        
        <?php if($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?> <a href="login.php" style="color: var(--green);">Login here</a></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>I am a: *</label>
                <select name="user_type" required>
                    <option value="donor">💝 Donor - I want to support causes</option>
                    <option value="beneficiary">🏢 NGO/Beneficiary - I need funding</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Full Name / Organization Name *</label>
                <input type="text" name="full_name" required value="<?php echo htmlspecialchars($full_name ?? ''); ?>">
            </div>
            
            <div id="ngoFields" style="display: none;">
                <div class="form-group">
                    <label>Organization Name (Official)</label>
                    <input type="text" name="organization_name" value="<?php echo htmlspecialchars($organization_name ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Registration Number (NGO Darpan / CSR)</label>
                    <input type="text" name="registration_number" value="<?php echo htmlspecialchars($registration_number ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($phone ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" value="<?php echo htmlspecialchars($city ?? ''); ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>
            
            <button type="submit" class="btn-submit">Register Now →</button>
        </form>
        <div class="login-link">
            Already have an account? <a href="login.php" style="color: var(--saffron);">Login here</a>
        </div>
    </div>

    <script>
        document.querySelector('select[name="user_type"]').addEventListener('change', function() {
            const ngoFields = document.getElementById('ngoFields');
            if (this.value === 'beneficiary') {
                ngoFields.style.display = 'block';
            } else {
                ngoFields.style.display = 'none';
            }
        });
        // Trigger on load
        if (document.querySelector('select[name="user_type"]').value === 'beneficiary') {
            document.getElementById('ngoFields').style.display = 'block';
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