<?php
// login.php - Login page using config.php
require_once 'config.php';

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $error = 'Username not found';
            } elseif (!password_verify($password, $user['password'])) {
                $error = 'Invalid password';
            } else {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();
                
                // ADDED: Log user activity for tracking
                logUserActivity($pdo, $user['id'], $user['username'], 'login');
                
                // Set remember me cookie (30 days)
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), "/");
                    // Store token in database (you need to add remember_token column)
                    $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                    $stmt->execute([$token, $user['id']]);
                }
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: admin_dashboard.php');
                    exit();
                } elseif ($user['role'] === 'user') {
                    header('Location: user_dashboard.php');
                    exit();
                } else {
                    $error = 'Invalid user role. Please contact administrator.';
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FinEdge Outsourcing PVT LTD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
       body {
            /* Updated to a high-end corporate skyscraper background */
            background: linear-gradient(rgba(2, 6, 23, 0.7), rgba(2, 6, 23, 0.7)), 
                        url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        .login-container {
            animation: fadeIn 0.5s ease-in;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes slideOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(100%);
            }
        }
        .error-slide-out {
            animation: slideOut 0.5s ease forwards;
        }
        .btn-gradient {
            background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
            transition: all 0.3s ease;
        }
        .btn-gradient:hover {
            background: linear-gradient(135deg, #f55a20 0%, #e68212 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 107, 53, 0.3);
        }
    </style>
</head>
<body>
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="login-container rounded-2xl shadow-2xl max-w-md w-full py-6 px-8">
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-orange-500 to-orange-600 rounded-full mb-3 shadow-lg">
                    <i class="fas fa-chart-line text-white text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-800">FinEdge Outsourcing</h1>
                <p class="text-gray-500 text-sm mt-1">Recovery Operations Portal</p>
            </div>
            
            <div id="errorContainer" style="min-height: 70px;">
                <?php if ($error): ?>
                    <div id="errorMessage" class="bg-orange-50 border-l-4 border-orange-500 text-orange-700 p-3 rounded-lg mb-4 text-sm">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <span><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <form method="POST" class="space-y-4" id="loginForm">
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-1">
                        <i class="fas fa-user mr-2 text-orange-500"></i>
                        Username
                    </label>
                    <input type="text" 
                           name="username" 
                           id="username"
                           required 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition text-sm"
                           placeholder="Enter your username"
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-1">
                        <i class="fas fa-lock mr-2 text-orange-500"></i>
                        Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="password" 
                               id="password"
                               required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition text-sm"
                               placeholder="Enter your password">
                        <button type="button" 
                                onclick="togglePassword()" 
                                class="absolute right-3 top-2 text-gray-500 hover:text-orange-500 transition">
                            <i id="toggleIcon" class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>
                
                <div class="flex items-center justify-between">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" name="remember" class="w-3.5 h-3.5 text-orange-600 rounded focus:ring-orange-500">
                        <span class="ml-2 text-sm text-gray-600">Remember me</span>
                    </label>
                </div>
                
                <button type="submit" 
                        class="btn-gradient w-full text-white py-2 rounded-lg font-semibold transition transform text-sm">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Sign In
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Auto-dismiss error message after 4 seconds
        function autoDismissError() {
            const errorMessage = document.getElementById('errorMessage');
            if (errorMessage) {
                setTimeout(function() {
                    errorMessage.classList.add('error-slide-out');
                    // Remove the error message from DOM after animation completes
                    setTimeout(function() {
                        if (errorMessage && errorMessage.parentNode) {
                            errorMessage.remove();
                        }
                    }, 500);
                }, 4000);
            }
        }
        
        // Clear URL parameters (to prevent showing errors on refresh)
        function clearUrlParams() {
            if (window.location.search) {
                const url = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({}, document.title, url);
            }
        }
        
        // Form submission handling
        document.getElementById('loginForm').addEventListener('submit', function() {
            const button = this.querySelector('button[type="submit"]');
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Signing in...';
            button.disabled = true;
        });
        
        // Focus on username field
        document.getElementById('username').focus();
        
        // Clear URL params and start auto-dismiss
        clearUrlParams();
        autoDismissError();
        
        // Clear error message when user starts typing
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        
        function clearErrorOnInput() {
            const errorMessage = document.getElementById('errorMessage');
            if (errorMessage && errorMessage.parentNode) {
                errorMessage.remove();
            }
        }
        
        usernameInput.addEventListener('input', clearErrorOnInput);
        passwordInput.addEventListener('input', clearErrorOnInput);
    </script>
</body>
</html>