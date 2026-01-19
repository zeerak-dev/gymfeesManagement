<?php
require_once 'config.php';

// Agar already logged in hai toh dashboard pe bhej do
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: view_member.php');
    exit();
}

$error = '';
$expired = isset($_GET['expired']) ? true : false;

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    
    // Check password
    if ($password === ADMIN_PASSWORD) {
        // Password sahi hai - Login kar do
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        
        // Redirect to dashboard
        header('Location: view_member.php');
        exit();
    } else {
        // Galat password
        $error = 'Invalid password! Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔐 Login - Gym Management System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 40px;
        }
        
        .login-card {
            background: linear-gradient(145deg, rgba(17, 21, 35, 0.95), rgba(14, 17, 28, 0.9));
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            text-align: center;
        }
        
        .login-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            animation: pulse 2s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .login-card h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            background: linear-gradient(120deg, #fff, rgba(0, 224, 255, 0.85));
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .login-card p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 30px;
        }
        
        .error-message {
            background: rgba(255, 71, 87, 0.2);
            border: 1px solid rgba(255, 71, 87, 0.5);
            color: #ff4757;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        
        .expired-message {
            background: rgba(255, 165, 0, 0.2);
            border: 1px solid rgba(255, 165, 0, 0.5);
            color: #ffa500;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .password-input-wrapper {
            position: relative;
        }
        
        .password-input {
            width: 100%;
            padding: 15px 45px 15px 15px;
            font-size: 1rem;
            border-radius: 12px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            outline: none;
            transition: all 0.3s ease;
        }
        
        .password-input:focus {
            border-color: rgba(0, 224, 255, 0.6);
            box-shadow: 0 0 0 3px rgba(0, 224, 255, 0.2);
        }
        
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            font-size: 1.3rem;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            width: 35px;
            height: 35px;
        }
        
        .toggle-password:hover {
            color: rgba(0, 224, 255, 0.9);
        }
        
        .login-btn {
            width: 100%;
            padding: 15px;
            font-size: 1.1rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            background: linear-gradient(120deg, rgba(255, 45, 117, 0.95), rgba(108, 92, 231, 0.95));
            color: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 40px rgba(255, 45, 117, 0.3);
        }
        
        .login-footer {
            margin-top: 20px;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.5);
        }
        
        /* Mobile specific fixes */
        @media (max-width: 768px) {
            .toggle-password {
                right: 10px;
                width: 40px;
                height: 40px;
                font-size: 1.4rem;
            }
            
            .password-input {
                padding: 16px 50px 16px 16px;
                font-size: 1.05rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-icon">🔐</div>
            <h1>Gym Management</h1>
            <p>Enter password to access the system</p>
            
            <?php if ($expired): ?>
                <div class="expired-message">
                    ⏱️ Your session has expired. Please login again.
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error-message">
                    ❌ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="password-input-wrapper">
                    <input 
                        type="password" 
                        name="password" 
                        id="password"
                        class="password-input" 
                        placeholder="Enter your password"
                        required
                        autofocus
                    >
                    <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                        <span id="eyeIcon">👁️</span>
                    </button>
                </div>
                
                <button type="submit" class="login-btn">
                    🚀 Login
                </button>
            </form>
            
            <div class="login-footer">
                🔒 Secure Access • Olympia Gym 2025
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                eyeIcon.textContent = '👁️';
            }
        }
        
        // Enter key submit
        document.getElementById('password').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    </script>
</body>
</html>
