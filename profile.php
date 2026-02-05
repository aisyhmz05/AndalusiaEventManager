<?php
require 'auth.php';
require 'db.php';

// Get current user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Validate username
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    // If changing password
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Current password is required to change password";
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = "Current password is incorrect";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "New passwords do not match";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters";
        }
    }
    
    if (empty($errors)) {
        // Update user data - REMOVED EMAIL from update
        $update_data = [
            ':username' => $username,
            ':id' => $user_id
        ];
        
        $update_query = "UPDATE users SET username = :username";
        
        // Update password if provided
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query .= ", password = :password";
            $update_data[':password'] = $hashed_password;
        }
        
        $update_query .= " WHERE id = :id";
        
        $update_stmt = $pdo->prepare($update_query);
        if ($update_stmt->execute($update_data)) {
            $success = "Profile updated successfully!";
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_id]);
            $user = $stmt->fetch();
            $_SESSION['username'] = $user['username'];
        } else {
            $errors[] = "Failed to update profile";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Andalusia Events</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-blue: #1e40af;
            --light-blue: #60a5fa;
            --soft-blue: #dbeafe;
            --navy: #1e293b;
            --soft-navy: #334155;
            --green: #10b981;
            --soft-green: #d1fae5;
            --orange: #f59e0b;
            --soft-orange: #fef3c7;
            --purple: #8b5cf6;
            --soft-purple: #ede9fe;
            --background: #f8fafc;
            --card-bg: #ffffff;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            height: 100%;
            width: 100%;
        }
        
        body {
            background: var(--background);
            display: flex;
            min-height: 100vh;
        }
        
        /* FULL SCREEN LAYOUT */
        .full-screen-container {
            display: flex;
            width: 100%;
            height: 100vh;
            overflow: hidden;
        }
        
        /* Left Sidebar */
        .sidebar-left {
            width: 280px;
            min-width: 280px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            padding: 30px 25px;
            display: flex;
            flex-direction: column;
            position: relative;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 10;
        }
        
        /* Right Content */
        .content-right {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            background: var(--background);
            width: calc(100% - 280px);
        }
        
        /* Header Section */
        .profile-header {
            background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
            color: var(--navy);
            padding: 40px 50px;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            border-bottom: 1px solid #e2e8f0;
            width: 100%;
        }
        
        .profile-header h1 {
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #1e40af;
        }
        
        .profile-header p {
            font-size: 1.2rem;
            color: #475569;
            font-weight: 400;
        }
        
        /* Logo in Sidebar */
        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .logo-container {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: white;
            box-shadow: 0 4px 10px rgba(96, 165, 250, 0.3);
        }
        
        .logo-container img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 5px;
        }
        
        .logo-text h2 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 2px;
            color: white;
        }
        
        .logo-text p {
            font-size: 0.85rem;
            color: #cbd5e1;
        }
        
        /* Menu Title */
        .nav-title {
            color: #94a3b8;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 30px 0 15px 0;
            padding-left: 10px;
            font-weight: 600;
        }
        
        /* Navigation Menu */
        .nav-menu {
            list-style: none;
            padding: 0;
            flex: 1;
        }
        
        .nav-item {
            margin: 8px 0;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #cbd5e1;
            text-decoration: none;
            padding: 14px 18px;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 1rem;
        }
        
        .nav-link:hover {
            background: rgba(255,255,255,0.08);
            color: white;
        }
        
        .nav-link.active {
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .nav-icon {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }
        
        /* Submenu */
        .nav-submenu {
            margin-left: 30px;
            margin-top: 5px;
            border-left: 2px solid rgba(255,255,255,0.05);
            padding-left: 10px;
        }
        
        .nav-submenu .nav-link {
            padding: 10px 18px;
            font-size: 0.95rem;
        }
        
        /* Logout Button */
        .logout-btn {
            margin-top: auto;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .logout-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #fca5a5;
            text-decoration: none;
            padding: 14px 18px;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 1rem;
            background: rgba(239, 68, 68, 0.08);
        }
        
        .logout-link:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
        }
        
        /* PROFILE CONTENT */
        .profile-content {
            flex: 1;
            padding: 40px 50px;
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
        }
        
        /* Welcome Section */
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
            width: 100%;
        }
        
        .section-header h2 {
            font-size: 2.2rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
        }
        
        .section-header p {
            color: #64748b;
            font-size: 1.1rem;
            font-weight: 400;
        }
        
        .welcome-badge {
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.2);
        }
        
        /* Profile Container */
        .profile-container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 40px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            animation: fadeInUp 0.6s ease-out;
            width: 100%;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Profile Header Info */
        .profile-header-info {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: bold;
            color: white;
            box-shadow: 0 8px 20px rgba(96, 165, 250, 0.3);
        }
        
        .profile-name h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 5px;
        }
        
        .profile-name p {
            color: #64748b;
            font-size: 1.1rem;
        }
        
        .role-badge {
            margin-left: auto;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
        }
        
        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 30px;
            width: 100%;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-label {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            font-weight: 600;
            color: #475569;
            font-size: 0.95rem;
        }
        
        .form-label i {
            color: #3b82f6;
            width: 20px;
            text-align: center;
        }
        
        /* Password Input Container */
        .password-input-container {
            position: relative;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 48px 14px 18px; /* Extra padding on right for toggle button */
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            color: #475569;
            transition: all 0.3s;
            background: white;
        }
        
        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            outline: none;
        }
        
        .form-control[readonly] {
            background-color: #f8fafc;
            color: #64748b;
            cursor: not-allowed;
        }
        
        /* Password Toggle Button */
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 5px;
            font-size: 1.1rem;
            transition: color 0.3s;
            z-index: 2;
        }
        
        .password-toggle:hover {
            color: #3b82f6;
        }
        
        .form-note {
            font-size: 0.85rem;
            color: #94a3b8;
            margin-top: 8px;
            font-style: italic;
        }
        
        /* Divider */
        .divider {
            height: 1px;
            background: linear-gradient(to right, transparent, #e2e8f0, transparent);
            margin: 40px 0;
            width: 100%;
        }
        
        /* Password Section */
        .password-section {
            margin-top: 40px;
            width: 100%;
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .section-title h5 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
        }
        
        .section-title i {
            color: #3b82f6;
        }
        
        .password-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-top: 25px;
            width: 100%;
        }
        
        /* Show All Passwords Button */
        .show-all-passwords {
            margin: 20px 0;
            text-align: center;
            width: 100%;
        }
        
        .toggle-passwords-btn {
            background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.2);
        }
        
        .toggle-passwords-btn:hover {
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        /* Alert Messages */
        .alert-container {
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out;
            width: 100%;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .alert {
            border-radius: 12px;
            padding: 20px 25px;
            border: none;
            font-weight: 500;
            font-size: 1rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .alert i {
            margin-right: 10px;
        }
        
        /* Submit Button */
        .btn-submit {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 16px 40px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }
        
        .btn-submit:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }
        
        /* Password Strength Indicator */
        .password-strength {
            margin-top: 8px;
            height: 4px;
            border-radius: 2px;
            background: #e2e8f0;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s;
            border-radius: 2px;
        }
        
        .strength-weak {
            background: #ef4444;
        }
        
        .strength-medium {
            background: #f59e0b;
        }
        
        .strength-strong {
            background: #10b981;
        }
        
        .strength-text {
            font-size: 0.85rem;
            margin-top: 4px;
            color: #64748b;
        }
        
        /* Footer */
        .summary-footer {
            text-align: center;
            padding: 25px;
            color: #94a3b8;
            font-size: 0.9rem;
            margin-top: 30px;
            border-top: 1px solid #e2e8f0;
            width: 100%;
        }
        
        /* Responsive Design */
        @media (max-width: 1400px) {
            .form-grid, .password-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-container {
                max-width: 900px;
            }
        }
        
        @media (max-width: 1200px) {
            .sidebar-left {
                width: 260px;
                min-width: 260px;
            }
            
            .content-right {
                width: calc(100% - 260px);
            }
            
            .profile-header h1 {
                font-size: 2.4rem;
            }
            
            .section-header h2 {
                font-size: 1.8rem;
            }
            
            .profile-container {
                max-width: 800px;
            }
        }
        
        @media (max-width: 992px) {
            .full-screen-container {
                flex-direction: column;
                height: auto;
                min-height: 100vh;
            }
            
            .sidebar-left {
                width: 100%;
                min-width: 100%;
                min-height: auto;
                padding: 20px;
            }
            
            .content-right {
                width: 100%;
                min-height: auto;
            }
            
            .profile-content {
                padding: 30px;
            }
            
            .profile-header {
                padding: 30px 20px;
                min-height: 180px;
            }
            
            .nav-menu {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }
            
            .nav-item {
                flex: 1;
                min-width: 180px;
            }
            
            .nav-submenu {
                margin-left: 40px;
            }
            
            .profile-header-info {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .role-badge {
                margin-left: 0;
                margin-top: 10px;
            }
            
            .profile-container {
                padding: 30px;
                max-width: 100%;
            }
            
            .password-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
        
        @media (max-width: 768px) {
            .profile-content {
                padding: 20px;
            }
            
            .welcome-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .profile-header h1 {
                font-size: 2rem;
            }
            
            .profile-header p {
                font-size: 1rem;
            }
            
            .section-header h2 {
                font-size: 1.6rem;
            }
            
            .profile-container {
                padding: 25px;
            }
            
            .profile-avatar {
                width: 80px;
                height: 80px;
                font-size: 2rem;
            }
            
            .profile-name h3 {
                font-size: 1.5rem;
            }
            
            .btn-submit {
                padding: 14px 30px;
                font-size: 1rem;
            }
            
            .alert-container {
                max-width: 100%;
            }
        }
        
        @media (max-width: 576px) {
            .profile-content {
                padding: 15px;
            }
            
            .profile-header {
                padding: 25px 20px;
                min-height: 150px;
            }
            
            .profile-header h1 {
                font-size: 1.8rem;
            }
            
            .section-header h2 {
                font-size: 1.4rem;
            }
            
            .welcome-badge {
                padding: 10px 20px;
                font-size: 0.9rem;
                width: 100%;
                justify-content: center;
            }
            
            .profile-container {
                padding: 20px;
            }
            
            .btn-submit {
                width: 100%;
                justify-content: center;
                padding: 16px 20px;
            }
            
            .profile-header-info {
                gap: 15px;
            }
            
            .toggle-passwords-btn {
                width: 100%;
                justify-content: center;
            }
            
            .password-strength {
                margin-top: 6px;
            }
            
            .form-note {
                font-size: 0.8rem;
            }
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* Additional utility classes */
        .text-center {
            text-align: center;
        }
        
        .w-100 {
            width: 100%;
        }
    </style>
</head>
<body>

<div class="full-screen-container">
    <!-- LEFT SIDEBAR -->
    <div class="sidebar-left">
        <!-- Logo -->
        <div class="sidebar-logo">
            <div class="logo-container">
                <img src="assets/images/andalusia_logo.png" alt="Andalusia Logo">
            </div>
            <div class="logo-text">
                <h2>Andalusia</h2>
                <p>Event Manager</p>
            </div>
        </div>
        
        <!-- Menu Title -->
        <div class="nav-title">MENU</div>
        
        <!-- Navigation Menu -->
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <span class="nav-icon"><i class="fas fa-calendar-alt"></i></span>
                    <span>Events Dashboard</span>
                </a>
                <ul class="nav-submenu">
                    <li class="nav-item">
                        <a href="monthly_summary.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
                            <span>Monthly Summary</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="add_event.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-plus-circle"></i></span>
                            <span>Add Event</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="graph.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-chart-line"></i></span>
                            <span>Analytics</span>
                        </a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a href="profile.php" class="nav-link active">
                    <span class="nav-icon"><i class="fas fa-user-circle"></i></span>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
        
        <!-- Logout Button -->
        <div class="logout-btn">
            <a href="logout.php" class="logout-link">
                <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <!-- RIGHT CONTENT -->
    <div class="content-right">
        <!-- Header -->
        <div class="profile-header">
            <h1>Profile Settings</h1>
            <p>Manage your account information and security</p>
        </div>
        
        <!-- Profile Content Area -->
        <div class="profile-content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="section-header">
                    <h2>My Profile</h2>
                    <p>Update your username and password</p>
                </div>
                
                <div class="welcome-badge">
                    <i class="fas fa-user-circle"></i> Welcome, <?= htmlspecialchars($_SESSION['username']) ?>
                </div>
            </div>
            
            <!-- Alert Messages -->
            <?php if (isset($success)): ?>
                <div class="alert-container">
                    <div class="alert alert-success animate-fade-in">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($errors) && !empty($errors)): ?>
                <div class="alert-container">
                    <div class="alert alert-danger animate-fade-in">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= implode('<br>', $errors) ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Profile Container -->
            <div class="profile-container animate-fade-in">
                <!-- Profile Header Info -->
                <div class="profile-header-info">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($user['username'] ?? 'A', 0, 1)) ?>
                    </div>
                    <div class="profile-name">
                        <h3><?= htmlspecialchars($user['username'] ?? 'User') ?></h3>
                        <p>Event Manager Account</p>
                    </div>
                    <div class="role-badge">Administrator</div>
                </div>
                
                <!-- Profile Information Form -->
                <form method="POST" action="">
                    <div class="form-grid">
                        <!-- Username -->
                        <div class="form-group full-width">
                            <label class="form-label">
                                <i class="fas fa-user"></i> Username
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   name="username" 
                                   value="<?= htmlspecialchars($user['username'] ?? '') ?>" 
                                   required>
                            <div class="form-note">This is your display name</div>
                        </div>
                        
                        <!-- Role -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user-tag"></i> Account Role
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   value="Administrator" 
                                   readonly>
                            <div class="form-note">Role cannot be changed</div>
                        </div>
                        
                        <!-- Account ID -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-id-card"></i> Account ID
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   value="USER-<?= str_pad($user['id'] ?? '000', 3, '0', STR_PAD_LEFT) ?>" 
                                   readonly>
                            <div class="form-note">Your unique identifier</div>
                        </div>
                    </div>
                    
                    <!-- Divider -->
                    <div class="divider"></div>
                    
                    <!-- Password Change Section -->
                    <div class="password-section">
                        <div class="section-title">
                            <i class="fas fa-lock"></i>
                            <h5>Change Password</h5>
                        </div>
                        <p style="color: #64748b; margin-bottom: 15px;">Leave blank if you don't want to change password</p>
                        
                        <!-- Show All Passwords Button -->
                        <div class="show-all-passwords">
                            <button type="button" class="toggle-passwords-btn" id="toggleAllPasswords">
                                <i class="fas fa-eye"></i> Show All Passwords
                            </button>
                        </div>
                        
                        <div class="password-grid">
                            <!-- Current Password -->
                            <div class="form-group">
                                <label class="form-label">Current Password</label>
                                <div class="password-input-container">
                                    <input type="password" 
                                           class="form-control password-field" 
                                           name="current_password" 
                                           id="current_password"
                                           placeholder="Enter current password"
                                           autocomplete="current-password">
                                    <button type="button" class="password-toggle" data-target="current_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- New Password -->
                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <div class="password-input-container">
                                    <input type="password" 
                                           class="form-control password-field" 
                                           name="new_password" 
                                           id="new_password"
                                           placeholder="Enter new password (min. 6 characters)"
                                           autocomplete="new-password">
                                    <button type="button" class="password-toggle" data-target="new_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength">
                                    <div class="strength-bar" id="passwordStrengthBar"></div>
                                </div>
                                <div class="strength-text" id="passwordStrengthText"></div>
                            </div>
                            
                            <!-- Confirm New Password -->
                            <div class="form-group">
                                <label class="form-label">Confirm New Password</label>
                                <div class="password-input-container">
                                    <input type="password" 
                                           class="form-control password-field" 
                                           name="confirm_password" 
                                           id="confirm_password"
                                           placeholder="Confirm new password"
                                           autocomplete="new-password">
                                    <button type="button" class="password-toggle" data-target="confirm_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div id="passwordMatch" class="strength-text"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="text-center">
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Footer -->
            <div class="summary-footer">
                <p>&copy; <?= date('Y') ?> Andalusia Event Manager. All rights reserved.</p>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Make sidebar full height
    function setSidebarHeight() {
        const sidebar = document.querySelector('.sidebar-left');
        const content = document.querySelector('.content-right');
        
        if (window.innerWidth > 992) {
            sidebar.style.height = '100vh';
            content.style.height = '100vh';
        } else {
            sidebar.style.height = 'auto';
            content.style.height = 'auto';
        }
    }
    
    setSidebarHeight();
    window.addEventListener('resize', setSidebarHeight);
    
    // Auto-adjust content width on window resize
    window.addEventListener('resize', function() {
        const sidebar = document.querySelector('.sidebar-left');
        const content = document.querySelector('.content-right');
        const profileContent = document.querySelector('.profile-content');
        
        if (window.innerWidth > 992) {
            const sidebarWidth = sidebar.offsetWidth;
            content.style.width = `calc(100% - ${sidebarWidth}px)`;
            profileContent.style.maxWidth = '100%';
        } else {
            content.style.width = '100%';
            profileContent.style.maxWidth = '100%';
        }
    });
    
    // Initial adjustment
    window.dispatchEvent(new Event('resize'));
    
    // Password visibility toggle
    function setupPasswordToggles() {
        // Individual toggle buttons
        document.querySelectorAll('.password-toggle').forEach(toggle => {
            toggle.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordField = document.getElementById(targetId);
                
                if (passwordField.type === 'password') {
                    passwordField.type = 'text';
                    this.innerHTML = '<i class="fas fa-eye-slash"></i>';
                } else {
                    passwordField.type = 'password';
                    this.innerHTML = '<i class="fas fa-eye"></i>';
                }
            });
        });
        
        // "Show All Passwords" button
        const toggleAllBtn = document.getElementById('toggleAllPasswords');
        let allPasswordsVisible = false;
        
        if (toggleAllBtn) {
            toggleAllBtn.addEventListener('click', function() {
                const passwordFields = document.querySelectorAll('.password-field');
                const toggleButtons = document.querySelectorAll('.password-toggle');
                
                allPasswordsVisible = !allPasswordsVisible;
                
                passwordFields.forEach(field => {
                    field.type = allPasswordsVisible ? 'text' : 'password';
                });
                
                toggleButtons.forEach(btn => {
                    btn.innerHTML = allPasswordsVisible ? 
                        '<i class="fas fa-eye-slash"></i>' : 
                        '<i class="fas fa-eye"></i>';
                });
                
                this.innerHTML = allPasswordsVisible ? 
                    '<i class="fas fa-eye-slash"></i> Hide All Passwords' : 
                    '<i class="fas fa-eye"></i> Show All Passwords';
            });
        }
    }
    
    // Password strength checker
    function checkPasswordStrength(password) {
        let strength = 0;
        const strengthBar = document.getElementById('passwordStrengthBar');
        const strengthText = document.getElementById('passwordStrengthText');
        
        if (!password || !strengthBar || !strengthText) return;
        
        // Criteria
        if (password.length >= 6) strength++;
        if (password.length >= 8) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        // Update UI
        let width = 0;
        let text = '';
        let colorClass = '';
        
        switch(strength) {
            case 0:
            case 1:
                width = 20;
                text = 'Very Weak';
                colorClass = 'strength-weak';
                break;
            case 2:
                width = 40;
                text = 'Weak';
                colorClass = 'strength-weak';
                break;
            case 3:
                width = 60;
                text = 'Medium';
                colorClass = 'strength-medium';
                break;
            case 4:
                width = 80;
                text = 'Strong';
                colorClass = 'strength-strong';
                break;
            case 5:
                width = 100;
                text = 'Very Strong';
                colorClass = 'strength-strong';
                break;
        }
        
        strengthBar.style.width = width + '%';
        strengthBar.className = 'strength-bar ' + colorClass;
        strengthText.textContent = text;
        strengthText.style.color = getComputedStyle(strengthBar).backgroundColor;
    }
    
    // Password match checker
    function checkPasswordMatch() {
        const newPassword = document.getElementById('new_password')?.value || '';
        const confirmPassword = document.getElementById('confirm_password')?.value || '';
        const matchElement = document.getElementById('passwordMatch');
        
        if (!matchElement) return;
        
        if (!newPassword && !confirmPassword) {
            matchElement.textContent = '';
            matchElement.style.color = '';
        } else if (newPassword === confirmPassword) {
            matchElement.textContent = '✓ Passwords match';
            matchElement.style.color = '#10b981';
        } else {
            matchElement.textContent = '✗ Passwords do not match';
            matchElement.style.color = '#ef4444';
        }
    }
    
    // Form validation
    function setupFormValidation() {
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const newPassword = document.querySelector('input[name="new_password"]')?.value || '';
            const confirmPassword = document.querySelector('input[name="confirm_password"]')?.value || '';
            const currentPassword = document.querySelector('input[name="current_password"]')?.value || '';
            
            // If any password field is filled, validate all
            if (newPassword || confirmPassword || currentPassword) {
                if (!currentPassword) {
                    alert('Please enter your current password to change password');
                    e.preventDefault();
                    return false;
                }
                
                if (newPassword !== confirmPassword) {
                    alert('New passwords do not match');
                    e.preventDefault();
                    return false;
                }
                
                if (newPassword.length < 6) {
                    alert('New password must be at least 6 characters');
                    e.preventDefault();
                    return false;
                }
            }
            
            // Change button to loading state
            const submitBtn = document.querySelector('.btn-submit');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            submitBtn.disabled = true;
        });
        
        // Real-time validation
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const currentPasswordInput = document.getElementById('current_password');
        
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                checkPasswordStrength(this.value);
                checkPasswordMatch();
            });
        }
        
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', checkPasswordMatch);
        }
        
        // Initialize password strength for existing values
        if (newPasswordInput && newPasswordInput.value) {
            checkPasswordStrength(newPasswordInput.value);
            checkPasswordMatch();
        }
    }
    
    // Initialize everything when DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        setupPasswordToggles();
        setupFormValidation();
    });
</script>

</body>
</html>