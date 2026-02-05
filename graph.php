<?php
require 'auth.php';
require 'db.php';

// Get available years for filter
$years = $pdo->query("SELECT DISTINCT year FROM events ORDER BY year DESC")->fetchAll(PDO::FETCH_COLUMN);
$selected_year = $_GET['year'] ?? ($years[0] ?? date('Y'));

// Get packs by year data for the selected year
$monthly_data = $pdo->prepare("
    SELECT 
        MONTH(event_date) as month,
        SUM(umrah_packs) as umrah,
        SUM(holiday_packs) as holiday
    FROM events 
    WHERE year = :year
    GROUP BY MONTH(event_date)
    ORDER BY month
");
$monthly_data->execute([':year' => $selected_year]);
$monthly_stats = $monthly_data->fetchAll(PDO::FETCH_ASSOC);

// Initialize arrays for all months (Jan-Dec)
$all_months = range(1, 12);
$month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$umrah_monthly = array_fill(0, 12, 0);
$holiday_monthly = array_fill(0, 12, 0);

// Fill data for months that have events
foreach ($monthly_stats as $row) {
    $month_index = (int)$row['month'] - 1; // Convert to 0-based index
    $umrah_monthly[$month_index] = (int)$row['umrah'];
    $holiday_monthly[$month_index] = (int)$row['holiday'];
}

// Get packs by year summary (for the first card)
$packs_by_year = $pdo->prepare("
    SELECT year, SUM(umrah_packs) as umrah, SUM(holiday_packs) as holiday 
    FROM events 
    WHERE year = :year
    GROUP BY year
");
$packs_by_year->execute([':year' => $selected_year]);
$year_data = $packs_by_year->fetch(PDO::FETCH_ASSOC);

// Calculate totals for the selected year
$total_umrah = $year_data ? (int)$year_data['umrah'] : 0;
$total_holiday = $year_data ? (int)$year_data['holiday'] : 0;
$total_year = $total_umrah + $total_holiday;

// Calculate percentages for distribution
$umrah_percentage = $total_year > 0 ? round(($total_umrah / $total_year) * 100) : 0;
$holiday_percentage = $total_year > 0 ? round(($total_holiday / $total_year) * 100) : 0;

// Get packs by year for all years (for summary)
$all_years_summary = $pdo->query("
    SELECT year, SUM(umrah_packs) as umrah, SUM(holiday_packs) as holiday 
    FROM events 
    GROUP BY year 
    ORDER BY year DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Andalusia Events</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
            --pink: #ec4899;
            --soft-pink: #fce7f3;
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
        
        /* ANALYTICS CONTENT */
        .analytics-content {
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
            gap: 15px;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
            width: 100%;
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
        
        /* Analytics Cards Grid */
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-bottom: 40px;
            width: 100%;
        }
        
        /* Analytics Card */
        .analytics-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            min-width: 0;
        }
        
        .analytics-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.08);
        }
        
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }
        
        .card-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e293b;
        }
        
        .year-total {
            font-size: 1.1rem;
            font-weight: 600;
            color: #3b82f6;
            background: #dbeafe;
            padding: 6px 12px;
            border-radius: 6px;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        /* Monthly Chart Card */
        .analytics-card:nth-child(1) .card-icon {
            background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
        }
        
        /* Pack Distribution Card */
        .analytics-card:nth-child(2) .card-icon {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }
        
        /* Chart Containers */
        .chart-container {
            height: 300px;
            position: relative;
            margin: 20px 0;
        }
        
        /* Monthly Summary */
        .monthly-summary {
            margin-top: 20px;
            width: 100%;
        }
        
        .summary-title {
            font-weight: 600;
            color: #475569;
            margin-bottom: 15px;
            font-size: 1rem;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            width: 100%;
        }
        
        .summary-item {
            text-align: center;
            padding: 15px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        
        .summary-label {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 5px;
        }
        
        .summary-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1e40af;
        }
        
        /* Distribution Stats */
        .distribution-stats {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 20px;
            width: 100%;
        }
        
        .distribution-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid transparent;
        }
        
        .distribution-item:nth-child(1) {
            border-left-color: #3b82f6;
        }
        
        .distribution-item:nth-child(2) {
            border-left-color: #8b5cf6;
        }
        
        .distribution-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500,
            color: #475569;
        }
        
        .label-color {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }
        
        .distribution-item:nth-child(1) .label-color {
            background: #3b82f6;
        }
        
        .distribution-item:nth-child(2) .label-color {
            background: #8b5cf6;
        }
        
        .distribution-value {
            font-weight: 600;
            color: #1e293b;
            font-size: 1.1rem;
        }
        
        .distribution-percentage {
            font-weight: 700;
            color: #1e40af;
            font-size: 1.3rem;
        }
        
        /* Legend */
        .legend-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 30px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            width: 100%;
        }
        
        .legend-title {
            font-weight: 600;
            color: #475569;
            font-size: 1rem;
            margin-bottom: 10px;
            width: 100%;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: white;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        
        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }
        
        .legend-color.umrah {
            background: #3b82f6;
        }
        
        .legend-color.holiday {
            background: #8b5cf6;
        }
        
        .legend-text {
            font-size: 0.9rem;
            color: #475569;
        }
        
        /* Footer */
        .analytics-footer {
            text-align: center;
            padding: 25px;
            color: #94a3b8;
            font-size: 0.9rem;
            margin-top: 50px;
            border-top: 1px solid #e2e8f0;
            width: 100%;
        }
        
        /* Responsive Design */
        @media (max-width: 1400px) {
            .analytics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .summary-grid {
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
            
            .card-title {
                font-size: 1.2rem;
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
            
            .analytics-content {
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
            
            .analytics-grid {
                gap: 20px;
            }
            
            .analytics-card {
                padding: 25px;
            }
        }
        
        @media (max-width: 768px) {
            .analytics-content {
                padding: 20px;
            }
            
            .welcome-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .analytics-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-container {
                height: 250px;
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
            
            .card-title {
                font-size: 1.2rem;
            }
            
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
        
        @media (max-width: 576px) {
            .analytics-content {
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
            
            .analytics-card {
                padding: 20px;
            }
            
            .summary-grid {
                grid-template-columns: 1fr;
            }
            
            .distribution-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .legend-container {
                padding: 15px;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .card-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
            
            .chart-container {
                height: 220px;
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
        
        /* Ensure charts are responsive */
        canvas {
            width: 100% !important;
            height: 100% !important;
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
                        <a href="graph.php" class="nav-link active">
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
            <h1>Analytics</h1>
            <p>Visual representation of event data</p>
        </div>
        
        <!-- Analytics Content Area -->
        <div class="analytics-content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="section-header">
                    <h2>Pack Analytics</h2>
                    <p>Monthly distribution and statistics</p>
                </div>
                
                <div class="welcome-badge">
                    <i class="fas fa-chart-line"></i> Analytics Dashboard
                </div>
            </div>
            
            <!-- Year Filter Section -->
            <form method="GET" class="filter-section">
                <span class="filter-label">Select Year:</span>
                <select name="year" class="form-select">
                    <?php foreach ($years as $year): ?>
                        <option value="<?= $year ?>" <?= $year == $selected_year ? 'selected' : '' ?>>
                            <?= $year ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-apply">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
            </form>
            
            <!-- Analytics Cards Grid -->
            <div class="analytics-grid animate-fade-in">
                <!-- Card 1: Monthly Packs Chart -->
                <div class="analytics-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Monthly Packs Distribution - <?= $selected_year ?></h3>
                            <div class="year-total">Total: <?= $total_year ?> packs</div>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                    </div>
                    
                    <!-- Monthly Chart -->
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                    
                    <!-- Monthly Summary -->
                    <div class="monthly-summary">
                        <div class="summary-title">Year <?= $selected_year ?> Summary:</div>
                        <div class="summary-grid">
                            <div class="summary-item">
                                <div class="summary-label">Umrah Packs</div>
                                <div class="summary-value"><?= $total_umrah ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-label">Holiday Packs</div>
                                <div class="summary-value"><?= $total_holiday ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="summary-label">Total Packs</div>
                                <div class="summary-value"><?= $total_year ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Card 2: Pack Distribution -->
                <div class="analytics-card">
                    <div class="card-header">
                        <h3 class="card-title">Pack Distribution - <?= $selected_year ?></h3>
                        <div class="card-icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                    </div>
                    
                    <!-- Distribution Stats -->
                    <div class="distribution-stats">
                        <div class="distribution-item">
                            <div class="distribution-label">
                                <span class="label-color"></span>
                                <span>Umrah Packs</span>
                            </div>
                            <div>
                                <span class="distribution-percentage"><?= $umrah_percentage ?>%</span>
                                <span class="distribution-value">(<?= $total_umrah ?>)</span>
                            </div>
                        </div>
                        
                        <div class="distribution-item">
                            <div class="distribution-label">
                                <span class="label-color"></span>
                                <span>Holiday Packs</span>
                            </div>
                            <div>
                                <span class="distribution-percentage"><?= $holiday_percentage ?>%</span>
                                <span class="distribution-value">(<?= $total_holiday ?>)</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pie Chart -->
                    <div class="chart-container">
                        <canvas id="distributionChart"></canvas>
                    </div>
                    
                    <!-- Legend -->
                    <div class="legend-container">
                        <div class="legend-title">Legend:</div>
                        <div class="legend-item">
                            <span class="legend-color umrah"></span>
                            <span class="legend-text">Umrah Packs</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color holiday"></span>
                            <span class="legend-text">Holiday Packs</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="analytics-footer">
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
        const analyticsContent = document.querySelector('.analytics-content');
        
        if (window.innerWidth > 992) {
            const sidebarWidth = sidebar.offsetWidth;
            content.style.width = `calc(100% - ${sidebarWidth}px)`;
            analyticsContent.style.maxWidth = '100%';
        } else {
            content.style.width = '100%';
            analyticsContent.style.maxWidth = '100%';
        }
    });
    
    // Initial adjustment
    window.dispatchEvent(new Event('resize'));
    
    // Chart.js Implementation
    document.addEventListener('DOMContentLoaded', function() {
        // Monthly Chart - Line chart for Jan-Dec
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($month_names) ?>,
                datasets: [
                    {
                        label: 'Umrah Packs',
                        data: <?= json_encode($umrah_monthly) ?>,
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderColor: '#3b82f6',
                        borderWidth: 3,
                        tension: 0.3,
                        fill: true,
                        pointBackgroundColor: '#3b82f6',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    },
                    {
                        label: 'Holiday Packs',
                        data: <?= json_encode($holiday_monthly) ?>,
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        borderColor: '#8b5cf6',
                        borderWidth: 3,
                        tension: 0.3,
                        fill: true,
                        pointBackgroundColor: '#8b5cf6',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: '#475569',
                            font: {
                                size: 12,
                                weight: '500'
                            },
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#3b82f6',
                        borderWidth: 1,
                        cornerRadius: 6,
                        callbacks: {
                            label: function(context) {
                                return `${context.dataset.label}: ${context.parsed.y} packs`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: '#e2e8f0'
                        },
                        ticks: {
                            color: '#64748b'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e2e8f0'
                        },
                        ticks: {
                            color: '#64748b',
                            callback: function(value) {
                                return value + ' packs';
                            }
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });
        
        // Pie Chart - Pack Distribution
        const distributionCtx = document.getElementById('distributionChart').getContext('2d');
        
        const distributionChart = new Chart(distributionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Umrah Packs', 'Holiday Packs'],
                datasets: [{
                    data: [<?= $umrah_percentage ?>, <?= $holiday_percentage ?>],
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(139, 92, 246, 0.8)'
                    ],
                    borderColor: [
                        'rgba(59, 130, 246, 1)',
                        'rgba(139, 92, 246, 1)'
                    ],
                    borderWidth: 2,
                    borderRadius: 10,
                    spacing: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.dataset.data[context.dataIndex];
                                const total = <?= $total_year ?>;
                                const count = context.label === 'Umrah Packs' ? <?= $total_umrah ?> : <?= $total_holiday ?>;
                                return `${context.label}: ${value}% (${count} packs)`;
                            }
                        },
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#3b82f6',
                        borderWidth: 1,
                        cornerRadius: 6
                    }
                }
            }
        });
        
        // Add animations to cards
        const cards = document.querySelectorAll('.analytics-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.2}s`;
            card.classList.add('animate-fade-in');
        });
        
        // Make charts responsive when window resizes
        window.addEventListener('resize', function() {
            monthlyChart.resize();
            distributionChart.resize();
        });
    });
</script>

</body>
</html>