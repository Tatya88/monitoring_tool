<?php
// admin_dashboard.php - Admin dashboard
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM records");
$totalRecords = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalUsers = $stmt->fetch()['total'];

// Get recent records (last 5)
$stmt = $pdo->query("SELECT id, Customer_Name as full_name, Mobile_No_1 as primary_mobile FROM records ORDER BY id DESC LIMIT 5");
$recentRecords = $stmt->fetchAll();

// Get today's active users count
$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as count FROM user_activity WHERE DATE(login_time) = CURDATE()");
$todayActiveUsers = $stmt->fetch()['count'];

// Get total visits
$stmt = $pdo->query("SELECT COUNT(*) as total FROM user_activity");
$totalVisits = $stmt->fetch()['total'];

// Get today's user activities with user role
$stmt = $pdo->prepare("
    SELECT ua.*, 
           u.role,
           TIMEDIFF(ua.logout_time, ua.login_time) as duration 
    FROM user_activity ua 
    LEFT JOIN users u ON ua.user_id = u.id
    WHERE DATE(ua.login_time) = CURDATE() 
    ORDER BY ua.login_time DESC 
    LIMIT 20
");
$stmt->execute();
$todayActivities = $stmt->fetchAll();

// Get user visit statistics
$stmt = $pdo->prepare("
    SELECT u.username, 
           u.role,
           COUNT(ua.id) as visit_count,
           MAX(ua.login_time) as last_visit,
           AVG(ua.session_duration) as avg_duration
    FROM users u
    LEFT JOIN user_activity ua ON u.id = ua.user_id
    GROUP BY u.id
    ORDER BY visit_count DESC
    LIMIT 10
");
$stmt->execute();
$userVisitStats = $stmt->fetchAll();

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Data Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f8fafc;
            font-family: system-ui, -apple-system, sans-serif;
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: #e2e8f0;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #ea580c;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #c2410c;
        }
        
        /* Professional Sidebar Styles */
        .sidebar {
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        
        .sidebar::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 1px;
            height: 100%;
            background: linear-gradient(180deg, #ea580c 0%, #f97316 50%, #ea580c 100%);
            opacity: 0.3;
        }
        
        /* Logo Section */
        .logo-container {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        
        .logo-icon {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.3);
        }
        
        /* Navigation Items */
        .nav-item {
            position: relative;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 4px 12px;
            border-radius: 12px;
        }
        
        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            border-radius: 12px;
            color: #94a3b8;
            transition: all 0.3s ease;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .nav-link-custom i {
            width: 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .nav-link-custom:hover {
            background: rgba(234, 88, 12, 0.12);
            color: #f97316;
            transform: translateX(4px);
        }
        
        .nav-link-custom:hover i {
            color: #f97316;
            transform: scale(1.05);
        }
        
        .nav-item.active {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.3);
        }
        
        .nav-item.active .nav-link-custom {
            color: white;
        }
        
        .nav-item.active .nav-link-custom i {
            color: white;
        }
        
        /* User Profile Section */
        .user-profile {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(0, 0, 0, 0.2);
        }
        
        .user-avatar {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            box-shadow: 0 2px 8px rgba(234, 88, 12, 0.3);
        }
        
        .logout-btn {
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            transform: translateX(4px);
        }
        
        /* Stat Cards */
        .stat-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid #e2e8f0;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.15);
            border-color: #fed7aa;
        }
        
        .icon-gradient {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
        }
        
        /* Button Styles */
        .btn-primary-custom {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary-custom:hover {
            background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(234, 88, 12, 0.3);
        }
        
        .btn-outline-custom {
            border: 2px solid #ea580c;
            color: #ea580c;
            transition: all 0.3s ease;
        }
        
        .btn-outline-custom:hover {
            background: #ea580c;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.2);
        }
        
        .btn-secondary-custom {
            background: #f1f5f9;
            color: #475569;
            transition: all 0.3s ease;
        }
        
        .btn-secondary-custom:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }
        
        /* Table Styles */
        .data-table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }
        
        .data-table thead th {
            background: #f8fafc;
            color: #475569;
            font-weight: 600;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid #e2e8f0;
            padding: 12px 16px;
        }
        
        .data-table tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .data-table tbody tr {
            transition: all 0.2s ease;
        }
        
        .data-table tbody tr:hover {
            background: #fff7ed;
        }
        
        /* Badge Styles */
        .badge-admin {
            background: #fef3c7;
            color: #d97706;
            border: 1px solid #fde68a;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .badge-user {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .badge-online {
            background: #dcfce7;
            color: #166534;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .badge-offline {
            background: #f1f5f9;
            color: #64748b;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        /* Tab Content */
        .tab-content {
            display: none;
            animation: fadeIn 0.4s ease-out;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Action Buttons */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 500;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        
        .action-edit {
            background: #eff6ff;
            color: #3b82f6;
            border: 1px solid #bfdbfe;
        }
        
        .action-edit:hover {
            background: #3b82f6;
            color: white;
        }
        
        .action-view {
            background: #f0fdf4;
            color: #22c55e;
            border: 1px solid #bbf7d0;
        }
        
        .action-view:hover {
            background: #22c55e;
            color: white;
        }
        
        /* Table Hover Effect */
        .table-hover tr {
            transition: all 0.2s ease;
        }
        
        .table-hover tr:hover {
            background: #fff7ed;
        }
        
        /* Customer Info */
        .customer-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .customer-icon {
            width: 32px;
            height: 32px;
            background: #fff7ed;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ea580c;
        }
    </style>
</head>
<body>
    <div class="flex h-screen">
        <!-- Professional Sidebar -->
        <aside class="w-72 sidebar flex flex-col">
            <div class="logo-container px-5 py-5">
                <div class="flex items-center gap-3">
                    <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-chart-line text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-white text-lg font-bold tracking-tight">Data Monitor</h1>
                        <p class="text-orange-400/70 text-xs font-medium">Admin Control Panel</p>
                    </div>
                </div>
            </div>
            
            <nav class="flex-1 py-5">
                <div class="px-3 mb-2">
                    <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Main</p>
                    <div class="nav-item <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">
                        <a href="?tab=dashboard" class="nav-link-custom">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>
                </div>
                
                <div class="px-3 mt-4">
                    <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Management</p>
                    <div class="nav-item">
                        <a href="manage_records.php" class="nav-link-custom">
                            <i class="fas fa-database"></i>
                            <span>Manage Records</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="bulk_upload.php" class="nav-link-custom">
                            <i class="fas fa-upload"></i>
                            <span>Bulk Upload</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="manage_users.php" class="nav-link-custom">
                            <i class="fas fa-users"></i>
                            <span>User Management</span>
                        </a>
                    </div>
                </div>
                
                <div class="px-3 mt-4">
                    <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Analytics</p>
                    <div class="nav-item <?php echo $active_tab == 'activity' ? 'active' : ''; ?>">
                        <a href="?tab=activity" class="nav-link-custom">
                            <i class="fas fa-chart-line"></i>
                            <span>User Activity</span>
                        </a>
                    </div>
                </div>
            </nav>
            
            <div class="user-profile p-4">
                <div class="flex items-center gap-3 mb-3">
                    <div class="user-avatar w-10 h-10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-user-circle text-white text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-white text-sm font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                        <div class="flex items-center gap-1">
                            <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>
                            <p class="text-white/50 text-xs">Administrator</p>
                        </div>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn flex items-center gap-2 px-3 py-2 text-sm text-white/60 hover:text-red-400 rounded-lg transition w-full">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
            <div class="p-8">
                <!-- Dashboard Tab Content -->
                <div id="dashboard-tab" class="tab-content <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">
                    <div class="mb-8">
                        <h1 class="text-3xl font-bold text-gray-800">
                            Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!
                        </h1>
                        <p class="text-gray-500 mt-1">Manage and monitor recovery operations</p>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        <div class="bg-white rounded-2xl shadow-lg p-6 stat-card">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-500 text-sm font-semibold mb-1">Total Records</p>
                                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalRecords); ?></p>
                                </div>
                                <div class="w-14 h-14 icon-gradient rounded-2xl flex items-center justify-center shadow-lg">
                                    <i class="fas fa-database text-white text-2xl"></i>
                                </div>
                            </div>
                            <div class="mt-4 flex items-center gap-2">
                                <span class="text-xs font-medium text-green-600 bg-green-50 px-2 py-1 rounded-full">
                                    <i class="fas fa-chart-line mr-1"></i> +12%
                                </span>
                                <span class="text-xs text-gray-500">vs last month</span>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-2xl shadow-lg p-6 stat-card">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-500 text-sm font-semibold mb-1">Total Users</p>
                                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalUsers); ?></p>
                                </div>
                                <div class="w-14 h-14 bg-gray-100 rounded-2xl flex items-center justify-center">
                                    <i class="fas fa-users text-gray-600 text-2xl"></i>
                                </div>
                            </div>
                            <div class="mt-4 flex items-center gap-2">
                                <span class="text-xs font-medium text-orange-600 bg-orange-50 px-2 py-1 rounded-full">
                                    <i class="fas fa-user-plus mr-1"></i> Active
                                </span>
                                <span class="text-xs text-gray-500">system accounts</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 mb-8">
                        <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-bolt text-orange-500 mr-2"></i>
                            Quick Actions
                        </h2>
                        <div class="flex flex-wrap gap-4">
                            <a href="bulk_upload.php" class="btn-primary-custom text-white px-6 py-3 rounded-lg font-semibold transition flex items-center">
                                <i class="fas fa-upload mr-2"></i>
                                Upload Data
                            </a>
                            <a href="manage_users.php" class="btn-outline-custom px-6 py-3 rounded-lg font-semibold transition flex items-center">
                                <i class="fas fa-user-plus mr-2"></i>
                                Manage Users
                            </a>
                            <a href="manage_records.php" class="btn-secondary-custom px-6 py-3 rounded-lg font-semibold transition flex items-center">
                                <i class="fas fa-edit mr-2"></i>
                                Manage Records
                            </a>
                        </div>
                    </div>
                    
                    <!-- Recent Records Table - Keep all columns -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-lg font-bold text-gray-800 flex items-center">
                                <i class="fas fa-database text-orange-500 mr-2"></i>
                                Recent Records
                            </h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold">ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold">Customer Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold">Mobile Number</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentRecords as $record): ?>
                                    <tr class="table-hover">
                                        <td class="px-6 py-3 text-sm font-mono text-gray-600">#<?php echo $record['id']; ?></td>
                                        <td class="px-6 py-3">
                                            <div class="customer-info">
                                                <div class="customer-icon">
                                                    <i class="fas fa-user text-orange-500 text-sm"></i>
                                                </div>
                                                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($record['full_name'] ?? 'N/A'); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-3">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-phone-alt text-gray-400 text-xs"></i>
                                                <span class="text-sm text-gray-600"><?php echo htmlspecialchars($record['primary_mobile'] ?? '-'); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-3">
                                            <div class="flex gap-2">
                                                <a href="manage_records.php?edit=<?php echo $record['id']; ?>" class="action-btn action-edit">
                                                    <i class="fas fa-edit text-xs"></i>
                                                    <span>Edit</span>
                                                </a>
                                                <a href="view_record.php?id=<?php echo $record['id']; ?>" class="action-btn action-view">
                                                    <i class="fas fa-eye text-xs"></i>
                                                    <span>View</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="px-6 py-3 bg-gray-50 border-t border-gray-200">
                            <a href="manage_records.php" class="text-orange-600 text-sm font-semibold hover:text-orange-700 flex items-center">
                                View All Records <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- User Activity Tab Content - ALL columns preserved (IP Address, Duration, etc.) -->
                <div id="activity-tab" class="tab-content <?php echo $active_tab == 'activity' ? 'active' : ''; ?>">
                    <div class="mb-8">
                        <h1 class="text-3xl font-bold text-gray-800">User Activity Monitoring</h1>
                        <p class="text-gray-500 mt-1">Track user logins, session duration, and system usage</p>
                    </div>
                    
                    <!-- Activity Statistics Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div class="bg-white rounded-2xl shadow-lg p-6 stat-card">
                            <div class="flex items-center justify-between mb-2">
                                <p class="text-sm font-medium text-gray-500">Today's Active Users</p>
                                <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-users text-green-500 text-lg"></i>
                                </div>
                            </div>
                            <p class="text-3xl font-bold text-gray-900"><?php echo $todayActiveUsers; ?></p>
                            <p class="text-xs text-gray-500 mt-2">users active today</p>
                        </div>
                        
                        <div class="bg-white rounded-2xl shadow-lg p-6 stat-card">
                            <div class="flex items-center justify-between mb-2">
                                <p class="text-sm font-medium text-gray-500">Total User Visits</p>
                                <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-chart-line text-blue-500 text-lg"></i>
                                </div>
                            </div>
                            <p class="text-3xl font-bold text-gray-900"><?php echo number_format($totalVisits); ?></p>
                            <p class="text-xs text-gray-500 mt-2">all-time visits</p>
                        </div>
                        
                        <div class="bg-white rounded-2xl shadow-lg p-6 stat-card">
                            <div class="flex items-center justify-between mb-2">
                                <p class="text-sm font-medium text-gray-500">Currently Online</p>
                                <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-circle text-green-500 text-lg"></i>
                                </div>
                            </div>
                            <p class="text-3xl font-bold text-green-600">
                                <?php 
                                $onlineCount = 0;
                                foreach ($todayActivities as $act) {
                                    if (!$act['logout_time']) $onlineCount++;
                                }
                                echo $onlineCount;
                                ?>
                            </p>
                            <p class="text-xs text-gray-500 mt-2">active now</p>
                        </div>
                    </div>
                    
                    <!-- Today's Detailed Activity - ALL columns: User, Role, Login Time, Logout Time, Duration, IP Address, Status -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden mb-8">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-lg font-bold text-gray-800 flex items-center">
                                <i class="fas fa-clock text-orange-500 mr-2"></i>
                                Today's User Activity (<?php echo date('F j, Y'); ?>)
                            </h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Role</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Login Time</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Logout Time</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Duration</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">IP Address</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($todayActivities)): ?>
                                        <tr>
                                            <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                                <i class="fas fa-info-circle mr-2"></i>No user activity recorded today
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($todayActivities as $activity): ?>
                                        <tr class="table-hover">
                                            <td class="px-6 py-3">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-user-circle text-gray-500"></i>
                                                    </div>
                                                    <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($activity['username']); ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-3">
                                                <?php if ($activity['role'] === 'admin'): ?>
                                                    <span class="badge-admin">
                                                        <i class="fas fa-shield-alt text-xs"></i> Admin
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge-user">
                                                        <i class="fas fa-user text-xs"></i> User
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-3 text-sm text-gray-600">
                                                <i class="fas fa-sign-in-alt text-gray-400 mr-1"></i>
                                                <?php echo date('h:i:s A', strtotime($activity['login_time'])); ?>
                                            </td>
                                            <td class="px-6 py-3 text-sm text-gray-600">
                                                <?php if ($activity['logout_time']): ?>
                                                    <i class="fas fa-sign-out-alt text-gray-400 mr-1"></i>
                                                    <?php echo date('h:i:s A', strtotime($activity['logout_time'])); ?>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-3 text-sm text-gray-600">
                                                <?php 
                                                if ($activity['duration']) {
                                                    echo '<i class="fas fa-hourglass-half text-gray-400 mr-1"></i>' . $activity['duration'];
                                                } elseif (!$activity['logout_time']) {
                                                    echo '<span class="text-green-600 font-medium flex items-center gap-1"><i class="fas fa-spinner fa-pulse"></i> Active</span>';
                                                } else {
                                                    echo '-';
                                                }
                                                ?>
                                            </td>
                                            <td class="px-6 py-3 text-sm text-gray-600">
                                                <i class="fas fa-network-wired text-gray-400 mr-1"></i>
                                                <?php echo htmlspecialchars($activity['ip_address'] ?? '-'); ?>
                                            </td>
                                            <td class="px-6 py-3">
                                                <?php if (!$activity['logout_time']): ?>
                                                    <span class="badge-online">
                                                        <i class="fas fa-circle text-xs mr-1"></i> Online
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge-offline">
                                                        <i class="fas fa-check-circle text-xs mr-1"></i> Offline
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- User Visit Statistics - All columns: User, Role, Total Visits, Last Visit, Avg Duration -->
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-lg font-bold text-gray-800 flex items-center">
                                <i class="fas fa-chart-bar text-orange-500 mr-2"></i>
                                User Visit Statistics (All Time)
                            </h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Role</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Total Visits</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Last Visit</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase">Avg Duration</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($userVisitStats as $stats): ?>
                                    <tr class="table-hover">
                                        <td class="px-6 py-3">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-user-circle text-gray-400"></i>
                                                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($stats['username']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-3">
                                            <span class="<?php echo $stats['role'] === 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                                                <?php echo ucfirst(htmlspecialchars($stats['role'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-3 text-sm font-semibold text-gray-800">
                                            <?php echo number_format($stats['visit_count']); ?> visits
                                        </td>
                                        <td class="px-6 py-3 text-sm text-gray-600">
                                            <i class="far fa-calendar-alt text-gray-400 mr-1"></i>
                                            <?php echo $stats['last_visit'] ? date('M d, Y h:i A', strtotime($stats['last_visit'])) : 'Never'; ?>
                                        </td>
                                        <td class="px-6 py-3 text-sm text-gray-600">
                                            <?php 
                                            if ($stats['avg_duration']) {
                                                $hours = floor($stats['avg_duration'] / 3600);
                                                $minutes = floor(($stats['avg_duration'] % 3600) / 60);
                                                echo $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Tab switching handled by URL parameter
    </script>
</body>
</html>