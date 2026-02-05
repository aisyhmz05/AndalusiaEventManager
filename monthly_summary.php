<?php
require 'auth.php';
require 'db.php';

// Get available years for filter
$years = $pdo->query("SELECT DISTINCT YEAR(event_date) FROM events ORDER BY YEAR(event_date) DESC")->fetchAll(PDO::FETCH_COLUMN);
$filter_year = $_GET['year'] ?? date('Y'); // default current year

// Query monthly summary including umrah_packs & holiday_packs
$stmt = $pdo->prepare("
    SELECT 
        MONTH(event_date) AS month,
        SUM(umrah_packs) AS umrah_packs,
        SUM(holiday_packs) AS holiday_packs,
        SUM(umrah_packs + holiday_packs) AS total_packs
    FROM events
    WHERE YEAR(event_date) = :year
    GROUP BY MONTH(event_date)
    ORDER BY month ASC
");
$stmt->execute([':year' => $filter_year]);
$monthly = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate yearly totals
$yearly_total = $pdo->prepare("
    SELECT 
        SUM(umrah_packs) AS total_umrah,
        SUM(holiday_packs) AS total_holiday,
        SUM(umrah_packs + holiday_packs) AS total_all
    FROM events
    WHERE YEAR(event_date) = :year
");
$yearly_total->execute([':year' => $filter_year]);
$year_totals = $yearly_total->fetch(PDO::FETCH_ASSOC);

// Prepare data for display
$month_names_full = ['January', 'February', 'March', 'April', 'May', 'June', 
                     'July', 'August', 'September', 'October', 'November', 'December'];

// Initialize arrays for all months
$all_months_data = [];
for ($i = 1; $i <= 12; $i++) {
    $all_months_data[$i] = [
        'month' => $i,
        'umrah_packs' => 0,
        'holiday_packs' => 0,
        'total_packs' => 0
    ];
}

// Fill with actual data
foreach ($monthly as $m) {
    $month_index = (int)$m['month'];
    $all_months_data[$month_index] = $m;
}

// Calculate yearly statistics
$total_umrah_year = $year_totals['total_umrah'] ?? 0;
$total_holiday_year = $year_totals['total_holiday'] ?? 0;
$total_all_year = $year_totals['total_all'] ?? 0;

// Find top performing month
$top_month_value = 0;
$top_month_name = 'N/A';
foreach ($all_months_data as $month_data) {
    if ($month_data['total_packs'] > $top_month_value) {
        $top_month_value = $month_data['total_packs'];
        $top_month_name = $month_names_full[$month_data['month'] - 1];
    }
}

// Calculate average per month (only months with data)
$months_with_data = array_filter($all_months_data, fn($val) => $val['total_packs'] > 0);
$average_monthly = count($months_with_data) > 0 ? round($total_all_year / count($months_with_data)) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Summary - Andalusia Events</title>
    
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
        
        /* MONTHLY SUMMARY CONTENT */
        .summary-content {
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
        
        /* Year Filter Section */
        .filter-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
            flex-wrap: wrap;
            width: 100%;
        }
        
        .filter-left {
            display: flex;
            align-items: center;
            gap: 15px;
            width: 100%;
            justify-content: space-between;
        }
        
        .filter-label {
            font-weight: 600;
            color: #475569;
            font-size: 1rem;
        }
        
        .form-select {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 15px;
            font-size: 0.95rem;
            min-width: 150px;
            background: white;
            color: #475569;
            transition: all 0.2s;
        }
        
        .form-select:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 2px rgba(96, 165, 250, 0.1);
            outline: none;
        }
        
        .btn-apply {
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
        }
        
        .btn-apply:hover {
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
            transform: translateY(-1px);
        }
        
        .year-stats {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .stat-badge {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            color: #475569;
        }
        
        .stat-badge strong {
            color: #1e40af;
        }
        
        /* Stats Cards Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
            width: 100%;
        }
        
        .stat-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            min-width: 0;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.08);
        }
        
        .stat-title {
            font-size: 0.9rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1;
            margin-bottom: 5px;
        }
        
        .stat-subtitle {
            font-size: 0.85rem;
            color: #94a3b8;
            font-weight: 400;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 15px;
        }
        
        /* Stats Card Colors */
        .stat-card:nth-child(1) .stat-icon {
            background: #dbeafe;
            color: #1d4ed8;
        }
        
        .stat-card:nth-child(2) .stat-icon {
            background: #d1fae5;
            color: #059669;
        }
        
        .stat-card:nth-child(3) .stat-icon {
            background: #fef3c7;
            color: #d97706;
        }
        
        .stat-card:nth-child(4) .stat-icon {
            background: #ede9fe;
            color: #7c3aed;
        }
        
        /* Monthly Table Section */
        .table-section {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04);
            width: 100%;
            min-width: 0;
            overflow-x: auto;
        }
        
        .table-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 25px;
        }
        
        /* Table Styling */
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 800px;
        }
        
        .summary-table thead {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        }
        
        .summary-table thead th {
            color: #475569;
            padding: 18px 20px;
            font-weight: 600;
            font-size: 0.95rem;
            text-align: left;
            border: none;
            border-bottom: 1px solid #cbd5e1;
            white-space: nowrap;
        }
        
        .summary-table tbody tr {
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.2s;
        }
        
        .summary-table tbody tr:hover {
            background-color: #f8fafc;
        }
        
        .summary-table tbody td {
            padding: 18px 20px;
            font-size: 0.95rem;
            color: #475569;
            border-bottom: 1px solid #f1f5f9;
            white-space: nowrap;
        }
        
        .summary-table tbody td:first-child {
            font-weight: 500;
            color: #1e293b;
        }
        
        .summary-table tbody td:nth-child(4) {
            font-weight: 600;
            color: #1e40af;
        }
        
        /* Performance Indicators */
        .performance-indicator {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            white-space: nowrap;
        }
        
        .performance-top {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }
        
        .performance-above {
            background: rgba(59, 130, 246, 0.1);
            color: #1d4ed8;
        }
        
        .performance-below {
            background: rgba(100, 116, 139, 0.1);
            color: #475569;
        }
        
        .performance-none {
            background: rgba(148, 163, 184, 0.1);
            color: #94a3b8;
        }
        
        /* No Data Message */
        .no-data {
            text-align: center;
            padding: 50px 20px;
            color: #94a3b8;
            width: 100%;
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.4;
        }
        
        .no-data p {
            font-size: 1.1rem;
            font-weight: 500;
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
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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
            
            .stat-number {
                font-size: 1.8rem;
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
            
            .summary-content {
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
            
            .filter-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .filter-left {
                width: 100%;
                justify-content: space-between;
            }
        }
        
        @media (max-width: 768px) {
            .summary-content {
                padding: 20px;
            }
            
            .welcome-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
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
            
            .table-section {
                padding: 20px;
            }
            
            .filter-left {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .year-stats {
                width: 100%;
                justify-content: space-between;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-number {
                font-size: 1.8rem;
            }
        }
        
        @media (max-width: 576px) {
            .summary-content {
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
            }
            
            .table-section {
                padding: 15px;
            }
            
            .summary-table thead th,
            .summary-table tbody td {
                padding: 12px 15px;
                font-size: 0.9rem;
            }
            
            .performance-indicator {
                padding: 4px 8px;
                font-size: 0.8rem;
            }
            
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.1rem;
            }
            
            .stat-number {
                font-size: 1.6rem;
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
        
        /* Fix for table responsiveness */
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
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
                        <a href="monthly_summary.php" class="nav-link active">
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
            <h1>Monthly Summary</h1>
            <p>Comprehensive overview of monthly event data</p>
        </div>
        
        <!-- Summary Content Area -->
        <div class="summary-content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="section-header">
                    <h2>Monthly Analytics</h2>
                    <p>Detailed breakdown of packs by month</p>
                </div>
                
                <div class="welcome-badge">
                    <i class="fas fa-chart-bar"></i> Year <?= $filter_year ?> Summary
                </div>
            </div>
            
            <!-- Year Filter Section -->
            <form method="GET" class="filter-section">
                <div class="filter-left">
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <span class="filter-label">Select Year:</span>
                        <select name="year" class="form-select">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y ?>" <?= $y == $filter_year ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-apply">
                            <i class="fas fa-filter"></i> Apply Filter
                        </button>
                    </div>
                    
                    <div class="year-stats">
                        <div class="stat-badge">
                            <strong><?= count($months_with_data) ?></strong> Active Months
                        </div>
                        <div class="stat-badge">
                            <strong><?= $top_month_name ?></strong> Top Month
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Stats Cards -->
            <div class="stats-grid animate-fade-in">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-mosque"></i>
                    </div>
                    <h6 class="stat-title">Total Umrah Packs</h6>
                    <div class="stat-number"><?= $total_umrah_year ?></div>
                    <div class="stat-subtitle">Year <?= $filter_year ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-umbrella-beach"></i>
                    </div>
                    <h6 class="stat-title">Total Holiday Packs</h6>
                    <div class="stat-number"><?= $total_holiday_year ?></div>
                    <div class="stat-subtitle">Year <?= $filter_year ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <h6 class="stat-title">Total All Packs</h6>
                    <div class="stat-number"><?= $total_all_year ?></div>
                    <div class="stat-subtitle">Year <?= $filter_year ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h6 class="stat-title">Avg Monthly</h6>
                    <div class="stat-number"><?= $average_monthly ?></div>
                    <div class="stat-subtitle">Packs per active month</div>
                </div>
            </div>
            
            <!-- Monthly Table Section -->
            <div class="table-section animate-fade-in">
                <h3 class="table-title">Monthly Summary - <?= $filter_year ?></h3>
                
                <?php if (count($months_with_data) === 0): ?>
                    <div class="no-data">
                        <i class="fas fa-chart-bar"></i>
                        <p>No data found for <?= $filter_year ?></p>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="summary-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Umrah Packs</th>
                                    <th>Holiday Packs</th>
                                    <th>Total Packs</th>
                                    <th>Performance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_months_data as $month_data): 
                                    $month_name = $month_names_full[$month_data['month'] - 1];
                                    $month_total = $month_data['total_packs'];
                                    $is_top_month = $month_total === $top_month_value && $month_total > 0;
                                ?>
                                    <tr>
                                        <td><?= $month_name ?></td>
                                        <td><?= $month_data['umrah_packs'] ?></td>
                                        <td><?= $month_data['holiday_packs'] ?></td>
                                        <td><?= $month_total ?></td>
                                        <td>
                                            <?php if ($month_total > 0): ?>
                                                <?php if ($is_top_month): ?>
                                                    <span class="performance-indicator performance-top">
                                                        <i class="fas fa-crown"></i> Top Month
                                                    </span>
                                                <?php elseif ($month_total >= $average_monthly): ?>
                                                    <span class="performance-indicator performance-above">
                                                        <i class="fas fa-arrow-up"></i> Above Avg
                                                    </span>
                                                <?php else: ?>
                                                    <span class="performance-indicator performance-below">
                                                        <i class="fas fa-arrow-down"></i> Below Avg
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="performance-indicator performance-none">
                                                    <i class="fas fa-minus"></i> No Data
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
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
    
    // Add animations to cards
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.stat-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            card.classList.add('animate-fade-in');
        });
    });
    
    // Auto-adjust content width on window resize
    window.addEventListener('resize', function() {
        const sidebar = document.querySelector('.sidebar-left');
        const content = document.querySelector('.content-right');
        const summaryContent = document.querySelector('.summary-content');
        
        if (window.innerWidth > 992) {
            const sidebarWidth = sidebar.offsetWidth;
            content.style.width = `calc(100% - ${sidebarWidth}px)`;
            summaryContent.style.maxWidth = '100%';
        } else {
            content.style.width = '100%';
            summaryContent.style.maxWidth = '100%';
        }
    });
    
    // Initial adjustment
    window.dispatchEvent(new Event('resize'));
</script>

</body>
</html>