<?php
require 'auth.php';
require 'db.php';

// Get event ID
$id = $_GET['id'] ?? null;
if (!$id) {
  header('Location: dashboard.php');
  exit;
}

// Fetch existing event
$stmt = $pdo->prepare("SELECT e.*, u.username FROM events e LEFT JOIN users u ON e.created_by = u.id WHERE e.id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
  die("Event not found.");
}

// Get current user info
$user_id = $_SESSION['user_id'];
$user_stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();
$user_name = $user['username'] ?? 'User';

$errors = [];

// Handle update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['event_name'] ?? '');
  $date = $_POST['event_date'] ?? '';
  $umrah = (int)($_POST['umrah_packs'] ?? 0);
  $holiday = (int)($_POST['holiday_packs'] ?? 0);
  $total = $umrah + $holiday;

  if ($name === '' || $date === '') $errors[] = "Event name and date are required.";
  if ($umrah < 0 || $holiday < 0) $errors[] = "Pack values cannot be negative.";

  if (!$errors) {
    $year = (int)date('Y', strtotime($date));
    $stmt = $pdo->prepare("
      UPDATE events 
      SET event_name = :n, event_date = :d, year = :y, 
          umrah_packs = :u, holiday_packs = :h, total_participants = :t 
      WHERE id = :id
    ");
    $stmt->execute([
      ':n' => $name,
      ':d' => $date,
      ':y' => $year,
      ':u' => $umrah,
      ':h' => $holiday,
      ':t' => $total,
      ':id' => $id
    ]);

    header('Location: dashboard.php?success=Event updated successfully');
    exit;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Andalusia Events</title>
    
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
        
        /* EDIT EVENT CONTENT */
        .edit-event-content {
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
        
        /* Form Container */
        .form-container {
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
        
        .form-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 10px;
        }
        
        .form-subtitle {
            color: #64748b;
            margin-bottom: 30px;
            font-size: 1rem;
        }
        
        /* Event Info Card */
        .event-info-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid #e2e8f0;
            width: 100%;
        }
        
        .event-info-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .event-info-header i {
            color: #3b82f6;
            font-size: 1.2rem;
        }
        
        .event-info-header h5 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
        }
        
        .event-info-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            width: 100%;
        }
        
        .info-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        
        .info-label {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
        }
        
        /* Form Fields */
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
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: #475569;
            font-size: 0.95rem;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 18px;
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
        
        .form-control-lg {
            padding: 16px 20px;
            font-size: 1rem;
        }
        
        /* Error Styling */
        .error-container {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            width: 100%;
        }
        
        .error-container ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .error-container li {
            margin-bottom: 5px;
        }
        
        /* Pack Information */
        .packs-info {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            padding: 25px;
            margin: 30px 0;
            border: 1px solid #e2e8f0;
            width: 100%;
        }
        
        .packs-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .packs-title i {
            color: #3b82f6;
        }
        
        .pack-stats {
            display: flex;
            gap: 20px;
            align-items: center;
            width: 100%;
        }
        
        .stat-box {
            flex: 1;
            background: white;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            text-align: center;
            min-width: 0;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1e40af;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #64748b;
            font-weight: 500;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            width: 100%;
        }
        
        .btn-update {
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
            flex: 1;
        }
        
        .btn-update:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.3);
        }
        
        .btn-cancel {
            background: linear-gradient(135deg, #64748b 0%, #475569 100%);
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
            text-decoration: none;
            flex: 1;
            text-align: center;
            justify-content: center;
        }
        
        .btn-cancel:hover {
            background: linear-gradient(135deg, #475569 0%, #334155 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(100, 116, 139, 0.3);
            color: white;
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
            .form-container {
                max-width: 900px;
            }
            
            .event-info-details {
                grid-template-columns: repeat(3, 1fr);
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
            
            .form-container {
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
            
            .edit-event-content {
                padding: 30px;
            }
            
            .profile-header {
                padding: 30px 20px;
                min-height: 180px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .event-info-details {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .pack-stats {
                flex-direction: column;
                gap: 15px;
            }
            
            .form-container {
                padding: 30px;
                max-width: 100%;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 10px;
            }
        }
        
        @media (max-width: 768px) {
            .edit-event-content {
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
            
            .form-container {
                padding: 25px;
            }
            
            .form-title {
                font-size: 1.6rem;
            }
            
            .stat-value {
                font-size: 1.6rem;
            }
            
            .btn-update, .btn-cancel {
                padding: 14px 30px;
                font-size: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .edit-event-content {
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
            
            .form-container {
                padding: 20px;
            }
            
            .btn-update, .btn-cancel {
                width: 100%;
                justify-content: center;
                padding: 16px 20px;
            }
            
            .event-info-card {
                padding: 20px;
            }
            
            .info-item {
                padding: 12px;
            }
            
            .info-value {
                font-size: 1rem;
            }
            
            .packs-info {
                padding: 20px;
            }
            
            .stat-box {
                padding: 15px;
            }
            
            .stat-value {
                font-size: 1.5rem;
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
                <a href="profile.php" class="nav-link">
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
            <h1>Edit Event</h1>
            <p>Update event details and package information</p>
        </div>
        
        <!-- Edit Event Content Area -->
        <div class="edit-event-content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="section-header">
                    <h2>Edit Event Details</h2>
                    <p>Modify the event information below</p>
                </div>
                
                <div class="welcome-badge">
                    <i class="fas fa-edit"></i> Editing Event #<?= $id ?>
                </div>
            </div>
            
            <!-- Form Container -->
            <div class="form-container animate-fade-in">
                <?php if ($errors): ?>
                    <div class="error-container">
                        <strong>Please fix the following errors:</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <!-- Event Information Card -->
                <div class="event-info-card">
                    <div class="event-info-header">
                        <i class="fas fa-info-circle"></i>
                        <h5>Original Event Information</h5>
                    </div>
                    <div class="event-info-details">
                        <div class="info-item">
                            <div class="info-label">Created By</div>
                            <div class="info-value"><?= htmlspecialchars($event['username'] ?? '-') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Original Year</div>
                            <div class="info-value"><?= htmlspecialchars($event['year'] ?? '') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Original Total Packs</div>
                            <div class="info-value"><?= ($event['umrah_packs'] + $event['holiday_packs']) ?></div>
                        </div>
                    </div>
                </div>
                
                <h3 class="form-title">Update Event Information</h3>
                <p class="form-subtitle">Modify the details for this event</p>
                
                <form method="post">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label class="form-label">Event Name *</label>
                            <input type="text" name="event_name" class="form-control form-control-lg" 
                                   placeholder="e.g., Ramadan Umrah Special, Summer Holiday Package, etc."
                                   value="<?= htmlspecialchars($_POST['event_name'] ?? $event['event_name']) ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Event Date *</label>
                            <input type="date" name="event_date" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['event_date'] ?? $event['event_date']) ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Umrah Packs *</label>
                            <input type="number" name="umrah_packs" class="form-control" 
                                   min="0" step="1"
                                   value="<?= htmlspecialchars($_POST['umrah_packs'] ?? $event['umrah_packs']) ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Holiday Packs *</label>
                            <input type="number" name="holiday_packs" class="form-control" 
                                   min="0" step="1"
                                   value="<?= htmlspecialchars($_POST['holiday_packs'] ?? $event['holiday_packs']) ?>" 
                                   required>
                        </div>
                    </div>
                    
                    <!-- Packs Information Display -->
                    <div class="packs-info">
                        <div class="packs-title">
                            <i class="fas fa-info-circle"></i>
                            <span>Package Summary</span>
                        </div>
                        <div class="pack-stats">
                            <div class="stat-box">
                                <div class="stat-value" id="display-umrah"><?= $event['umrah_packs'] ?></div>
                                <div class="stat-label">Umrah Packs</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value" id="display-holiday"><?= $event['holiday_packs'] ?></div>
                                <div class="stat-label">Holiday Packs</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value" id="display-total"><?= ($event['umrah_packs'] + $event['holiday_packs']) ?></div>
                                <div class="stat-label">Total Packs</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button type="submit" class="btn-update">
                            <i class="fas fa-save"></i>
                            Update Event
                        </button>
                        <a href="dashboard.php" class="btn-cancel">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>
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
        const editEventContent = document.querySelector('.edit-event-content');
        
        if (window.innerWidth > 992) {
            const sidebarWidth = sidebar.offsetWidth;
            content.style.width = `calc(100% - ${sidebarWidth}px)`;
            editEventContent.style.maxWidth = '100%';
        } else {
            content.style.width = '100%';
            editEventContent.style.maxWidth = '100%';
        }
    });
    
    // Initial adjustment
    window.dispatchEvent(new Event('resize'));
    
    // Real-time pack calculations
    document.addEventListener('DOMContentLoaded', function() {
        const umrahInput = document.querySelector('input[name="umrah_packs"]');
        const holidayInput = document.querySelector('input[name="holiday_packs"]');
        const displayUmrah = document.getElementById('display-umrah');
        const displayHoliday = document.getElementById('display-holiday');
        const displayTotal = document.getElementById('display-total');
        
        function updatePackDisplay() {
            const umrah = parseInt(umrahInput.value) || 0;
            const holiday = parseInt(holidayInput.value) || 0;
            const total = umrah + holiday;
            
            displayUmrah.textContent = umrah;
            displayHoliday.textContent = holiday;
            displayTotal.textContent = total;
        }
        
        umrahInput.addEventListener('input', updatePackDisplay);
        holidayInput.addEventListener('input', updatePackDisplay);
        
        // Form validation
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const eventName = document.querySelector('input[name="event_name"]').value.trim();
            const eventDate = document.querySelector('input[name="event_date"]').value;
            const umrahValue = parseInt(umrahInput.value) || 0;
            const holidayValue = parseInt(holidayInput.value) || 0;
            
            if (!eventName) {
                e.preventDefault();
                alert('Please enter an event name.');
                return;
            }
            
            if (!eventDate) {
                e.preventDefault();
                alert('Please select an event date.');
                return;
            }
            
            if (umrahValue < 0 || holidayValue < 0) {
                e.preventDefault();
                alert('Pack values cannot be negative.');
                return;
            }
            
            // Optional: Show confirmation
            if (confirm('Are you sure you want to update this event?')) {
                // Change button to loading state
                const submitBtn = document.querySelector('.btn-update');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                submitBtn.disabled = true;
            } else {
                e.preventDefault();
            }
        });
    });
</script>

</body>
</html>