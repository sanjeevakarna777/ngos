<?php
session_start();

// Configuration - Change these to match your setup
$site_name = "My Application";
$logo_path = "logo.png"; // Change to your logo path
$theme = "dark"; // Options: "light" or "dark"

// For demonstration - In production, use database
$valid_username = "admin";
$valid_password_hash = password_hash("admin123", PASSWORD_DEFAULT);

// Handle login form submission
$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($username == $valid_username && password_verify($password, $valid_password_hash)) {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = $username;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo $site_name; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            <?php if ($theme === 'dark'): ?>
            --bg-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --bg-card: #1a1a2e;
            --text-primary: #ffffff;
            --text-secondary: #b8b8b8;
            --input-bg: #2a2a3e;
            --input-border: #3a3a5e;
            --button-bg: #667eea;
            --button-hover: #5a67d8;
            --error-bg: rgba(239, 68, 68, 0.2);
            --error-text: #f87171;
            <?php else: ?>
            --bg-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --bg-card: #ffffff;
            --text-primary: #1a1a2e;
            --text-secondary: #4a5568;
            --input-bg: #ffffff;
            --input-border: #e2e8f0;
            --button-bg: #667eea;
            --button-hover: #5a67d8;
            --error-bg: #fee2e2;
            --error-text: #dc2626;
            <?php endif; ?>
            --input-focus: #667eea;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--bg-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
        }

        .login-card {
            background: var(--bg-card);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 20px 35px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .logo-area {
            text-align: center;
            margin-bottom: 32px;
        }

        .logo {
            max-width: 120px;
            height: auto;
            margin-bottom: 16px;
        }

        .logo-placeholder {
            width: 80px;
            height: 80px;
            margin: 0 auto 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }

        h2 {
            color: var(--text-primary);
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
            text-align: center;
        }

        .subtitle {
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 32px;
            font-size: 14px;
        }

        .error-message {
            background: var(--error-bg);
            color: var(--error-text);
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            text-align: center;
            display: <?php echo $error ? 'block' : 'none'; ?>;
        }

        .form-group {
            margin-bottom: 24px;
        }

        label {
            display: block;
            color: var(--text-primary);
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
        }

        input {
            width: 100%;
            padding: 14px 16px;
            background: var(--input-bg);
            border: 2px solid var(--input-border);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 15px;
            transition: all 0.3s ease;
            outline: none;
        }

        input:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: var(--button-bg);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 8px;
        }

        .login-btn:hover {
            background: var(--button-hover);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .footer-links {
            text-align: center;
            margin-top: 32px;
            font-size: 13px;
        }

        .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            margin: 0 12px;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--button-bg);
        }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--bg-card);
            padding: 10px;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 32px 24px;
            }
            
            h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="theme-toggle" onclick="toggleTheme()" title="Toggle theme">
        <?php echo $theme === 'dark' ? '☀️' : '🌙'; ?>
    </div>

    <div class="login-container">
        <div class="login-card">
            <div class="logo-area">
                <?php if (file_exists($logo_path) && !is_dir($logo_path)): ?>
                    <img src="<?php echo $logo_path; ?>" alt="Logo" class="logo">
                <?php else: ?>
                    <div class="logo-placeholder">
                        🔐
                    </div>
                <?php endif; ?>
                <h2>Welcome Back</h2>
                <div class="subtitle">Sign in to your account</div>
            </div>

            <div id="error-message" class="error-message">
                <?php echo $error; ?>
            </div>

            <form method="POST" action="" id="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="login-btn">Sign In →</button>

                <div class="footer-links">
                    <a href="#">Forgot Password?</a>
                    <a href="#">Create Account</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Form validation client-side
        document.getElementById('login-form').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                showError('Please fill in all fields');
                return false;
            }
        });

        function showError(message) {
            const errorDiv = document.getElementById('error-message');
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            setTimeout(() => {
                errorDiv.style.opacity = '0';
                setTimeout(() => {
                    errorDiv.style.display = 'none';
                    errorDiv.style.opacity = '1';
                }, 300);
            }, 3000);
        }

        function toggleTheme() {
            const currentTheme = '<?php echo $theme; ?>';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Redirect to same page with new theme parameter
            const url = new URL(window.location.href);
            url.searchParams.set('theme', newTheme);
            window.location.href = url.toString();
        }

        // Auto-hide error after 5 seconds
        <?php if ($error): ?>
        setTimeout(() => {
            const errorDiv = document.getElementById('error-message');
            if (errorDiv) {
                errorDiv.style.opacity = '0';
                setTimeout(() => {
                    errorDiv.style.display = 'none';
                }, 300);
            }
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>