<?php
session_start();

// Database configuration
$host = 'localhost';
$db_user = 'root';
$db_pass = '';
$database = 'andalusia_db';

$error = '';
$success = '';

// ✅ FIXED: Force clear session when accessing login page
// This prevents auto-redirect when coming to login
if (basename($_SERVER['PHP_SELF']) === 'login.php') {
    // Clear all login-related session variables
    unset($_SESSION['logged_in']);
    unset($_SESSION['username']);
    unset($_SESSION['user_id']);
    
    // Also check for logout parameter
    if (isset($_GET['logout'])) {
        session_destroy();
        header('Location: login.php');
        exit();
    }
}

// ✅ FIXED: Only check session if it exists and is true
$should_redirect = false;
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if (isset($_SESSION['username'])) {
        $should_redirect = true;
    }
}

if ($should_redirect && !isset($_GET['force_logout'])) {
    header('Location: dashboard.php');
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['forgot_password'])) {
        // Handle forgot password request
        $username = trim($_POST['username_forgot'] ?? '');
        
        if (empty($username)) {
            $error = 'Please enter your username';
        } else {
            try {
                // Connect to database
                $pdo = new PDO("mysql:host=$host;dbname=$database", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // ✅ FIXED: Check if user exists by username only (no email column)
                $stmt = $pdo->prepare("SELECT username, id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    // Generate temporary password
                    $temp_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
                    $hashed_password = password_hash($temp_password, PASSWORD_BCRYPT);
                    
                    // Update password in database
                    $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $update_stmt->execute([$hashed_password, $user['id']]);
                    
                    $success = "Password reset for <strong>{$user['username']}</strong>.<br>";
                    $success .= "Temporary password: <strong>{$temp_password}</strong><br>";
                    $success .= "Please login and change your password immediately.";
                    
                    // Auto-show login form after success
                    echo '<script>window.onload = function() { showLoginForm(); }</script>';
                } else {
                    $error = 'Username not found';
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    } else {
        // Handle regular login
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password';
        } else {
            try {
                // Connect to database
                $pdo = new PDO("mysql:host=$host;dbname=$database", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Get user from database
                $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    // Verify password
                    if (password_verify($password, $user['password'])) {
                        // Login successful - set BOTH flags
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['logged_in'] = true;
                        
                        header('Location: dashboard.php');
                        exit();
                    } else {
                        $error = 'Invalid username or password';
                    }
                } else {
                    $error = 'Invalid username or password';
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Andalusia Events | Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <style>
    :root {
      --primary-color: #1a365d;
      --primary-light: #2d4a8a;
      --accent-color: #d4af37;
      --text-dark: #2d3748;
      --text-light: #718096;
      --bg-light: #f7fafc;
      --border-color: #e2e8f0;
      --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
      --shadow-md: 0 4px 6px rgba(0,0,0,0.07);
      --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    * { 
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      box-sizing: border-box;
    }
    
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
      padding: 1.5rem;
      position: relative;
      overflow: hidden;
    }
    
    .login-container {
      width: 100%;
      max-width: 420px;
      background: white;
      border-radius: 20px;
      box-shadow: var(--shadow-lg);
      padding: 2.5rem 2.5rem 2rem;
      position: relative;
      z-index: 2;
      border: 1px solid rgba(255, 255, 255, 0.9);
      overflow: hidden;
    }
    
    .login-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 6px;
      background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
      z-index: 3;
    }
    
    .brand-section {
      text-align: center;
      margin-bottom: 2.5rem;
      position: relative;
    }
    
    .brand-logo {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 1.25rem;
      position: relative;
    }
    
    /* Logo image styling */
    .logo-img {
      width: 90px;
      height: 90px;
      background: white;
      border-radius: 22px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: var(--shadow-md);
      position: relative;
      z-index: 2;
      border: 2px solid white;
      transition: all 0.3s ease;
      overflow: hidden;
    }
    
    .logo-img img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      padding: 8px;
      border-radius: 20px;
    }
    
    .logo-img::before {
      content: '';
      position: absolute;
      top: -3px;
      left: -3px;
      right: -3px;
      bottom: -3px;
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
      border-radius: 25px;
      z-index: -1;
      opacity: 1;
    }
    
    .logo-img::after {
      content: '';
      position: absolute;
      top: 2px;
      left: 2px;
      right: 2px;
      bottom: 2px;
      background: white;
      border-radius: 20px;
      z-index: -1;
    }
    
    /* Fallback styling if image doesn't load */
    .logo-fallback {
      width: 100%;
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.8rem;
      font-weight: 700;
      font-family: 'Playfair Display', serif;
      color: var(--primary-color);
      background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%);
      border-radius: 20px;
    }
    
    .brand-name {
      font-family: 'Playfair Display', serif;
      font-size: 2rem;
      font-weight: 600;
      color: var(--primary-color);
      letter-spacing: -0.5px;
      margin-bottom: 0.25rem;
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    
    .brand-tagline {
      font-size: 0.875rem;
      color: var(--text-light);
      font-weight: 400;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      margin-top: 0.5rem;
    }
    
    .login-header {
      text-align: center;
      margin-bottom: 2rem;
      padding-top: 1rem;
      border-top: 1px solid rgba(226, 232, 240, 0.5);
    }
    
    .login-title {
      font-size: 1.5rem;
      font-weight: 600;
      color: var(--text-dark);
      margin-bottom: 0.5rem;
    }
    
    .login-subtitle {
      font-size: 0.9375rem;
      color: var(--text-light);
      font-weight: 400;
    }
    
    .form-group {
      margin-bottom: 1.5rem;
    }
    
    .form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--text-dark);
      margin-bottom: 0.5rem;
      letter-spacing: 0.3px;
    }
    
    .input-container {
      position: relative;
    }
    
    .input-icon {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-light);
      font-size: 1.1rem;
      transition: color 0.2s ease;
      pointer-events: none;
    }
    
    .form-control {
      height: 52px;
      border-radius: 12px;
      border: 1.5px solid var(--border-color);
      padding: 0.75rem 1rem 0.75rem 3rem;
      font-size: 0.9375rem;
      font-weight: 400;
      color: var(--text-dark);
      background-color: white;
      transition: all 0.25s ease;
      box-shadow: var(--shadow-sm);
    }
    
    .form-control:focus {
      border-color: var(--primary-color);
      box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.1);
      background-color: white;
    }
    
    .form-control:focus + .input-icon {
      color: var(--primary-color);
    }
    
    .password-toggle {
      position: absolute;
      right: 1rem;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--text-light);
      cursor: pointer;
      font-size: 1.1rem;
      padding: 0;
      transition: color 0.2s ease;
    }
    
    .password-toggle:hover {
      color: var(--primary-color);
    }
    
    .btn-login {
      height: 52px;
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
      border: none;
      border-radius: 12px;
      font-weight: 600;
      font-size: 0.9375rem;
      color: white;
      letter-spacing: 0.5px;
      transition: all 0.3s ease;
      margin-top: 0.5rem;
      box-shadow: var(--shadow-md);
      position: relative;
      overflow: hidden;
    }
    
    .btn-login:hover {
      background: linear-gradient(135deg, #152a4a 0%, #254077 100%);
      transform: translateY(-2px);
      box-shadow: var(--shadow-lg);
    }
    
    .alert-error {
      background-color: rgba(220, 53, 69, 0.05);
      border: 1px solid rgba(220, 53, 69, 0.2);
      border-radius: 12px;
      padding: 1rem 1.25rem;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      animation: fadeIn 0.3s ease-out;
    }
    
    .alert-error i {
      color: #dc3545;
      margin-right: 0.75rem;
      font-size: 1.1rem;
    }
    
    .alert-error span {
      font-size: 0.875rem;
      color: #721c24;
      font-weight: 500;
    }
    
    .alert-success {
      background-color: rgba(40, 167, 69, 0.05);
      border: 1px solid rgba(40, 167, 69, 0.2);
      border-radius: 12px;
      padding: 1rem 1.25rem;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      animation: fadeIn 0.3s ease-out;
    }
    
    .alert-success i {
      color: #28a745;
      margin-right: 0.75rem;
      font-size: 1.1rem;
    }
    
    .alert-success span {
      font-size: 0.875rem;
      color: #155724;
      font-weight: 500;
    }
    
    .login-footer {
      text-align: center;
      margin-top: 2.5rem;
      padding-top: 1.5rem;
      border-top: 1px solid var(--border-color);
    }
    
    .copyright {
      font-size: 0.8125rem;
      color: var(--text-light);
      font-weight: 400;
    }
    
    .forgot-link {
      display: block;
      text-align: center;
      margin-top: 1rem;
      color: var(--primary-color);
      text-decoration: none;
      font-size: 0.875rem;
      font-weight: 500;
    }
    
    .forgot-link:hover {
      text-decoration: underline;
    }
    
    #forgot-password-form {
      display: none;
    }
    
    .back-to-login {
      display: block;
      text-align: center;
      margin-top: 1rem;
      color: var(--text-light);
      text-decoration: none;
      font-size: 0.875rem;
    }
    
    .back-to-login:hover {
      color: var(--primary-color);
      text-decoration: underline;
    }
    
    .force-logout-link {
      display: inline-block;
      margin-top: 15px;
      padding: 8px 15px;
      background: #f8f9fa;
      border: 1px solid #dee2e6;
      border-radius: 6px;
      color: #dc3545;
      text-decoration: none;
      font-size: 0.9rem;
      font-weight: 500;
    }
    
    .force-logout-link:hover {
      background: #dc3545;
      color: white;
      border-color: #dc3545;
    }
    
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    /* Password reset info box */
    .password-reset-info {
      background-color: rgba(13, 110, 253, 0.05);
      border: 1px solid rgba(13, 110, 253, 0.2);
      border-radius: 10px;
      padding: 15px;
      margin-bottom: 20px;
      font-size: 0.875rem;
      color: #0d6efd;
    }
    
    .password-reset-info i {
      margin-right: 8px;
    }
    
    .alert-fade {
      animation: fadeIn 0.5s ease-out;
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="brand-section">
      <div class="brand-logo">
        <div class="logo-img">
          <img src="assets/images/andalusia_logo.png" 
               alt="Andalusia Events Logo"
               onerror="this.style.display='none'; document.getElementById('logo-fallback').style.display='flex';">
          <div class="logo-fallback" id="logo-fallback" style="display: none;">
            AE
          </div>
        </div>
      </div>
      <h1 class="brand-name">Andalusia Events</h1>
      <p class="brand-tagline">Premium Event Management System</p>
    </div>
    
    <div class="login-header">
      <h2 class="login-title" id="form-title">Secure Access Portal</h2>
      <p class="login-subtitle" id="form-subtitle">Enter your credentials to continue</p>
    </div>
    
    <?php if ($error): ?>
    <div class="alert-error alert-fade">
      <i class="fas fa-exclamation-circle"></i>
      <span><?php echo $error; ?></span>
    </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div class="alert-success alert-fade">
      <i class="fas fa-check-circle"></i>
      <span><?php echo $success; ?></span>
    </div>
    <?php endif; ?>
    
    <!-- If somehow still redirected, show this message -->
    <?php if (isset($_GET['force_logout'])): ?>
    <div class="alert-error">
      <i class="fas fa-info-circle"></i>
      <span>You were redirected here from dashboard. Session cleared. You can now login.</span>
    </div>
    <?php endif; ?>
    
    <!-- Regular Login Form (default) -->
    <form method="POST" action="" id="login-form">
      <div class="form-group">
        <label for="username" class="form-label">Username</label>
        <div class="input-container">
          <i class="input-icon fas fa-user"></i>
          <input type="text" class="form-control" id="username" name="username" 
                 placeholder="Enter your username" required autocomplete="username"
                 value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
        </div>
      </div>
      
      <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <div class="input-container">
          <i class="input-icon fas fa-lock"></i>
          <input type="password" class="form-control" id="password" name="password" 
                 placeholder="Enter your password" required autocomplete="current-password">
          <button type="button" class="password-toggle" onclick="togglePassword()">
            <i class="fas fa-eye" id="eye-icon"></i>
          </button>
        </div>
      </div>
      
      <button type="submit" class="btn btn-login btn-primary w-100" id="login-button">
        <i class="fas fa-sign-in-alt"></i> Login
      </button>
      
      <!-- Forgot Password Link -->
      <a href="javascript:void(0);" class="forgot-link" onclick="showForgotPassword()">
        <i class="fas fa-key"></i> Forgot Password?
      </a>
      
      <!-- Force Logout Link -->
      <div class="text-center mt-3">
        <a href="login.php?logout=1" class="force-logout-link">
          <i class="fas fa-power-off"></i> Clear Session & Refresh
        </a>
      </div>
    </form>
    
    <!-- Forgot Password Form (hidden by default) -->
    <form method="POST" action="" id="forgot-password-form">
      <input type="hidden" name="forgot_password" value="1">
      
      <?php if ($success && isset($_POST['forgot_password'])): ?>
      <div class="password-reset-info">
        <i class="fas fa-info-circle"></i>
        Your password has been reset. Please use the temporary password below to login.
      </div>
      <?php endif; ?>
      
      <div class="form-group">
        <label for="username_forgot" class="form-label">Username</label>
        <div class="input-container">
          <i class="input-icon fas fa-user"></i>
          <input type="text" class="form-control" id="username_forgot" name="username_forgot" 
                 placeholder="Enter your username" required
                 value="<?php echo htmlspecialchars($_POST['username_forgot'] ?? ''); ?>">
        </div>
        <small class="text-muted">Enter your username to reset password.</small>
      </div>
      
      <button type="submit" class="btn btn-login btn-primary w-100">
        <i class="fas fa-redo"></i> Reset Password
      </button>
      
      <a href="javascript:void(0);" class="back-to-login" onclick="showLoginForm()">
        <i class="fas fa-arrow-left"></i> Back to Login
      </a>
    </form>
    
    <div class="login-footer">
      <p class="copyright">© <?php echo date('Y'); ?> Andalusia Events. All rights reserved.</p>
    </div>
  </div>

  <script>
    function togglePassword() {
      const passwordInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eye-icon');
      
      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.className = 'fas fa-eye-slash';
      } else {
        passwordInput.type = 'password';
        eyeIcon.className = 'fas fa-eye';
      }
    }
    
    function showForgotPassword() {
      // Hide login form
      document.getElementById('login-form').style.display = 'none';
      // Show forgot password form
      document.getElementById('forgot-password-form').style.display = 'block';
      // Update titles
      document.getElementById('form-title').textContent = 'Reset Password';
      document.getElementById('form-subtitle').textContent = 'Enter your username to reset your password';
      // Focus on the input field
      document.getElementById('username_forgot').focus();
      // Clear any error messages from login form
      const errorAlerts = document.querySelectorAll('.alert-error');
      errorAlerts.forEach(alert => alert.style.display = 'none');
    }
    
    function showLoginForm() {
      // Show login form
      document.getElementById('login-form').style.display = 'block';
      // Hide forgot password form
      document.getElementById('forgot-password-form').style.display = 'none';
      // Update titles
      document.getElementById('form-title').textContent = 'Secure Access Portal';
      document.getElementById('form-subtitle').textContent = 'Enter your credentials to continue';
      // Focus on username field
      document.getElementById('username').focus();
      // Clear any error messages from forgot password
      const errorAlerts = document.querySelectorAll('.alert-error');
      errorAlerts.forEach(alert => alert.style.display = 'none');
    }
    
    // Auto-show forgot password form if there was an error with it
    <?php if (isset($_POST['forgot_password'])): ?>
    window.onload = function() {
      showForgotPassword();
    };
    <?php endif; ?>
    
    // Check if logo loaded
    window.addEventListener('load', function() {
      const logoImg = document.querySelector('.logo-img img');
      const fallback = document.getElementById('logo-fallback');
      
      if (logoImg && logoImg.naturalWidth === 0) {
        logoImg.style.display = 'none';
        if (fallback) fallback.style.display = 'flex';
      }
    });
    
    // Clear URL parameters to prevent resubmission
    if (window.history.replaceState) {
      const cleanURL = window.location.href.split('?')[0];
      window.history.replaceState(null, null, cleanURL);
    }
  </script>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>