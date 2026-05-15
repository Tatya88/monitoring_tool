<?php
// user_dashboard.php - User dashboard for viewing recovery data records
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$records = [];
$searchPerformed = false;

// Get all records by default (page load)
$sql = "SELECT 
            id,
            Customer_Name,
            Customer_Spouse_Name,
            Customer_Father__Name,
            Mobile_No_1,
            Mobile_No_2,
            Mobile_No_3,
            Alt_Mobile_No_1,
            Alt_Mobile_No_2,
            Alt_Mobile_No_3,
            Home_Mobile_No_1,
            Home_Mobile_No_2,
            Home_Mobile_No_3,
            Office_Mobile_No_1,
            Office_Mobile_No_2,
            Office_Mobile_No_3,
            Refrance_No_1_Name,
            Refrance_No_1_Mobile,
            Refrance_No_2_Name,
            Refrance_No_2_Mobile,
            Refrance_No_3_Name,
            Refrance_No_3_Mobile,
            Address_1,
            Address_2,
            Address_3,
            Home_Address_1,
            Home_Address_2,
            Home_Address_3,
            Office_Address_2,
            Office_Address_3,
            Cibil_Address_1,
            Cibil_Address_2,
            Cibil_Address_3,
            Email_Id_1,
            Email_Id_2,
            Email_Id_3,
            Social_Media_Email_Id_1,
            Social_Media_Email_Id_2,
            Social_Media_Email_Id_3,
            Last_Contact_Date,
            Last_Contact_Number,
            Last_Contact_Address,
            Last_Payment_Mode,
            Last_Payment_Status,
            Last_Payment_Agent_Feedback_Or_Remarks,
            Additional_Details,
            created_at,
            updated_at
        FROM records 
        ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $records = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle search if performed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $searchPerformed = true;
    
    // Get search inputs
    $customer_name = trim($_POST['customer_name'] ?? '');
    $mobile_no = trim($_POST['mobile_no'] ?? '');
    $bank_name = trim($_POST['bank_name'] ?? '');
    $last_payment_status = trim($_POST['last_payment_status'] ?? '');
    $email_id = trim($_POST['email_id'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $last_contact_date = trim($_POST['last_contact_date'] ?? '');
    
    // Build search query
    $sql = "SELECT 
                id,
                Customer_Name,
                Customer_Spouse_Name,
                Customer_Father__Name,
                Mobile_No_1,
                Mobile_No_2,
                Mobile_No_3,
                Alt_Mobile_No_1,
                Alt_Mobile_No_2,
                Alt_Mobile_No_3,
                Home_Mobile_No_1,
                Home_Mobile_No_2,
                Home_Mobile_No_3,
                Office_Mobile_No_1,
                Office_Mobile_No_2,
                Office_Mobile_No_3,
                Refrance_No_1_Name,
                Refrance_No_1_Mobile,
                Refrance_No_2_Name,
                Refrance_No_2_Mobile,
                Refrance_No_3_Name,
                Refrance_No_3_Mobile,
                Address_1,
                Address_2,
                Address_3,
                Home_Address_1,
                Home_Address_2,
                Home_Address_3,
                Office_Address_2,
                Office_Address_3,
                Cibil_Address_1,
                Cibil_Address_2,
                Cibil_Address_3,
                Email_Id_1,
                Email_Id_2,
                Email_Id_3,
                Social_Media_Email_Id_1,
                Social_Media_Email_Id_2,
                Social_Media_Email_Id_3,
                Last_Contact_Date,
                Last_Contact_Number,
                Last_Contact_Address,
                Last_Payment_Mode,
                Last_Payment_Status,
                Last_Payment_Agent_Feedback_Or_Remarks,
                Additional_Details,
                created_at,
                updated_at
            FROM records WHERE 1=1";
    
    $params = [];
    
    if (!empty($customer_name)) {
        $sql .= " AND (Customer_Name LIKE ? OR Customer_Spouse_Name LIKE ? OR Customer_Father__Name LIKE ?)";
        $params[] = "%$customer_name%";
        $params[] = "%$customer_name%";
        $params[] = "%$customer_name%";
    }
    
    if (!empty($mobile_no)) {
        $sql .= " AND (Mobile_No_1 LIKE ? OR Mobile_No_2 LIKE ? OR Mobile_No_3 LIKE ? OR Alt_Mobile_No_1 LIKE ? OR Alt_Mobile_No_2 LIKE ? OR Alt_Mobile_No_3 LIKE ? OR Home_Mobile_No_1 LIKE ? OR Home_Mobile_No_2 LIKE ? OR Home_Mobile_No_3 LIKE ? OR Office_Mobile_No_1 LIKE ? OR Office_Mobile_No_2 LIKE ? OR Office_Mobile_No_3 LIKE ?)";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
        $params[] = "%$mobile_no%";
    }
    
    if (!empty($bank_name)) {
        $sql .= " AND (Additional_Details LIKE ? OR Last_Payment_Agent_Feedback_Or_Remarks LIKE ?)";
        $params[] = "%$bank_name%";
        $params[] = "%$bank_name%";
    }
    
    if (!empty($last_payment_status)) {
        $sql .= " AND Last_Payment_Status LIKE ?";
        $params[] = "%$last_payment_status%";
    }
    
    if (!empty($email_id)) {
        $sql .= " AND (Email_Id_1 LIKE ? OR Email_Id_2 LIKE ? OR Email_Id_3 LIKE ? OR Social_Media_Email_Id_1 LIKE ? OR Social_Media_Email_Id_2 LIKE ? OR Social_Media_Email_Id_3 LIKE ?)";
        $params[] = "%$email_id%";
        $params[] = "%$email_id%";
        $params[] = "%$email_id%";
        $params[] = "%$email_id%";
        $params[] = "%$email_id%";
        $params[] = "%$email_id%";
    }
    
    if (!empty($address)) {
        $sql .= " AND (Address_1 LIKE ? OR Address_2 LIKE ? OR Address_3 LIKE ? OR Home_Address_1 LIKE ? OR Home_Address_2 LIKE ? OR Home_Address_3 LIKE ? OR Office_Address_2 LIKE ? OR Office_Address_3 LIKE ? OR Cibil_Address_1 LIKE ? OR Cibil_Address_2 LIKE ? OR Cibil_Address_3 LIKE ? OR Last_Contact_Address LIKE ?)";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
        $params[] = "%$address%";
    }
    
    if (!empty($last_contact_date)) {
        $sql .= " AND Last_Contact_Date LIKE ?";
        $params[] = "%$last_contact_date%";
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $records = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get stats
$totalRecords = count($records);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard | Recovery Monitor</title>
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
        
        /* Button Styles */
        .search-btn {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            transition: all 0.3s ease;
        }
        
        .search-btn:hover {
            background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(234, 88, 12, 0.3);
        }
        
        .reset-btn {
            background: #64748b;
            transition: all 0.3s ease;
        }
        
        .reset-btn:hover {
            background: #475569;
            transform: translateY(-2px);
        }
        
        .table-header {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(234, 88, 12, 0.1);
        }
        
        input:focus, select:focus {
            border-color: #ea580c !important;
            outline: none;
            box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.1) !important;
        }
        
        .detail-label {
            font-weight: 600;
            color: #ea580c;
            background: #fff7ed;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
            text-transform: uppercase;
        }
        
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            max-width: 90%;
            width: 800px;
            max-height: 85%;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            padding: 20px;
            border-radius: 20px 20px 0 0;
            color: white;
        }
        
        .close-modal {
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .close-modal:hover {
            transform: scale(1.1);
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Data Table Styles */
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
    </style>
</head>
<body>
    <div class="flex h-screen">
        <!-- Professional Sidebar -->
        <aside class="w-72 sidebar flex flex-col">
            <!-- Logo Section -->
            <div class="logo-container px-5 py-5">
                <div class="flex items-center gap-3">
                    <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-chart-line text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-white text-lg font-bold tracking-tight">Recovery Monitor</h1>
                        <p class="text-orange-400/70 text-xs font-medium">User Dashboard</p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation Menu -->
            <nav class="flex-1 py-5">
                <div class="px-3 mb-2">
                    <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Main</p>
                    <div class="nav-item active">
                        <a href="user_dashboard.php" class="nav-link-custom">
                            <i class="fas fa-search"></i>
                            <span>Search Records</span>
                        </a>
                    </div>
                </div>
                
                <div class="px-3 mt-4">
                    <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Account</p>
                    <div class="nav-item">
                        <a href="logout.php" class="nav-link-custom">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </nav>
            
            <!-- User Profile Section -->
            <div class="user-profile p-4">
                <div class="flex items-center gap-3 mb-3">
                    <div class="user-avatar w-10 h-10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-user-circle text-white text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-white text-sm font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                        <div class="flex items-center gap-1">
                            <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>
                            <p class="text-white/50 text-xs"><?php echo htmlspecialchars($_SESSION['role'] ?? 'User'); ?></p>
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
                <!-- Welcome Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Welcome Back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                    <p class="text-gray-500 mt-1">Search and view recovery data records across all customer information</p>
                </div>
                
                <!-- Search Card -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-8 card-hover mb-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center mr-3">
                            <i class="fas fa-search text-orange-500 text-lg"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-800">Search Leads / Records</h2>
                    </div>
                    
                    <?php if (isset($error)): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg mb-6">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span><?php echo htmlspecialchars($error); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-user mr-2 text-orange-500"></i>
                                Customer Name
                            </label>
                            <input type="text" 
                                   name="customer_name" 
                                   value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="Name, Spouse or Father's name">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-phone mr-2 text-orange-500"></i>
                                Mobile Number
                            </label>
                            <input type="text" 
                                   name="mobile_no" 
                                   value="<?php echo htmlspecialchars($_POST['mobile_no'] ?? ''); ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="Search across all mobile numbers">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-university mr-2 text-orange-500"></i>
                                Bank / Remarks
                            </label>
                            <input type="text" 
                                   name="bank_name" 
                                   value="<?php echo htmlspecialchars($_POST['bank_name'] ?? ''); ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="Bank name or payment remarks">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-credit-card mr-2 text-orange-500"></i>
                                Payment Status
                            </label>
                            <input type="text" 
                                   name="last_payment_status" 
                                   value="<?php echo htmlspecialchars($_POST['last_payment_status'] ?? ''); ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="Paid, Pending, Partial">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-envelope mr-2 text-orange-500"></i>
                                Email ID
                            </label>
                            <input type="text" 
                                   name="email_id" 
                                   value="<?php echo htmlspecialchars($_POST['email_id'] ?? ''); ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="Search by email">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-map-marker-alt mr-2 text-orange-500"></i>
                                Address
                            </label>
                            <input type="text" 
                                   name="address" 
                                   value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="Any address field">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-calendar-alt mr-2 text-orange-500"></i>
                                Last Contact Date
                            </label>
                            <input type="text" 
                                   name="last_contact_date" 
                                   value="<?php echo htmlspecialchars($_POST['last_contact_date'] ?? ''); ?>" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="YYYY-MM-DD">
                        </div>
                        
                        <div class="flex gap-3 items-end">
                            <button type="submit" 
                                    name="search" 
                                    class="search-btn text-white px-6 py-2 rounded-lg font-semibold transition transform flex-1">
                                <i class="fas fa-search mr-2"></i>
                                Search
                            </button>
                            <a href="user_dashboard.php" 
                               class="reset-btn text-white px-6 py-2 rounded-lg font-semibold transition transform flex-1 text-center">
                                <i class="fas fa-sync-alt mr-2"></i>
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Results Section -->
                <div class="mt-8">
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                        <div class="table-header px-6 py-4">
                            <div class="flex items-center justify-between flex-wrap gap-3">
                                <h2 class="text-lg font-bold text-white">
                                    <i class="fas fa-database mr-2"></i>
                                    <?php echo $searchPerformed ? 'Search Results' : 'All Records / Leads'; ?>
                                </h2>
                                <div class="flex gap-2">
                                    <span class="bg-white/20 px-3 py-1 rounded-full text-white text-sm">
                                        <i class="fas fa-chart-line mr-1"></i>
                                        Total: <?php echo $totalRecords; ?> records
                                    </span>
                                    <?php if($searchPerformed): ?>
                                    <span class="bg-orange-700 px-3 py-1 rounded-full text-white text-sm">
                                        <i class="fas fa-filter mr-1"></i>
                                        Filtered
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (empty($records)): ?>
                            <div class="p-8 text-center">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-orange-100 rounded-full mb-4">
                                    <i class="fas fa-inbox text-orange-500 text-2xl"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-700 mb-2">No Records Found</h3>
                                <p class="text-gray-500">No records match your search criteria. Please try different keywords or <a href="user_dashboard.php" class="text-orange-500 font-semibold">reset</a> to see all records.</p>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-semibold">ID</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold">Customer Name</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold">Mobile Numbers</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold">Payment Status</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold">Last Contact</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($records as $record): ?>
                                            <tr class="hover:bg-orange-50 transition">
                                                <td class="px-6 py-3 text-sm text-gray-600 font-mono">#<?php echo $record['id']; ?></td>
                                                <td class="px-6 py-3">
                                                    <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($record['Customer_Name'] ?? '-'); ?></div>
                                                    <div class="text-xs text-gray-500">Spouse: <?php echo htmlspecialchars($record['Customer_Spouse_Name'] ?? '-'); ?></div>
                                                    <div class="text-xs text-gray-500">Father: <?php echo htmlspecialchars($record['Customer_Father__Name'] ?? '-'); ?></div>
                                                </td>
                                                <td class="px-6 py-3">
                                                    <?php 
                                                    $mobiles = [];
                                                    for($i=1;$i<=3;$i++) {
                                                        if(!empty($record["Mobile_No_$i"])) $mobiles[] = $record["Mobile_No_$i"];
                                                        if(!empty($record["Alt_Mobile_No_$i"])) $mobiles[] = $record["Alt_Mobile_No_$i"];
                                                        if(!empty($record["Home_Mobile_No_$i"])) $mobiles[] = $record["Home_Mobile_No_$i"];
                                                        if(!empty($record["Office_Mobile_No_$i"])) $mobiles[] = $record["Office_Mobile_No_$i"];
                                                    }
                                                    ?>
                                                    <div class="text-sm text-gray-700">
                                                        <?php echo !empty($mobiles) ? htmlspecialchars(implode(', ', array_slice($mobiles, 0, 3))) : '-'; ?>
                                                        <?php if(count($mobiles) > 3): ?>
                                                            <span class="text-orange-500 text-xs"> +<?php echo count($mobiles)-3; ?> more</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-3">
                                                    <?php 
                                                    $status = strtolower($record['Last_Payment_Status'] ?? '');
                                                    $statusClass = '';
                                                    if(strpos($status, 'paid') !== false || strpos($status, 'success') !== false) {
                                                        $statusClass = 'bg-green-100 text-green-700';
                                                    } elseif(strpos($status, 'pending') !== false) {
                                                        $statusClass = 'bg-yellow-100 text-yellow-700';
                                                    } elseif(strpos($status, 'partial') !== false) {
                                                        $statusClass = 'bg-blue-100 text-blue-700';
                                                    } else {
                                                        $statusClass = 'bg-gray-100 text-gray-700';
                                                    }
                                                    ?>
                                                    <span class="status-badge <?php echo $statusClass; ?>">
                                                        <i class="fas fa-circle text-[8px] mr-1"></i>
                                                        <?php echo htmlspecialchars($record['Last_Payment_Status'] ?? 'N/A'); ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-3 text-sm text-gray-600">
                                                    <?php echo !empty($record['Last_Contact_Date']) ? date('d M Y', strtotime($record['Last_Contact_Date'])) : '-'; ?>
                                                    <div class="text-xs text-gray-400"><?php echo htmlspecialchars(substr($record['Last_Contact_Number'] ?? '', 0, 20)); ?></div>
                                                </td>
                                                <td class="px-6 py-3">
                                                    <button onclick='viewDetails(<?php echo json_encode($record); ?>)' 
                                                            class="text-orange-600 hover:text-orange-800 font-semibold text-sm transition flex items-center gap-1">
                                                        <i class="fas fa-eye"></i> View Full
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 text-center text-sm text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            Showing <?php echo count($records); ?> of <?php echo $totalRecords; ?> total records
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Modal for Detailed View -->
    <div id="detailsModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header flex justify-between items-center">
                <div>
                    <i class="fas fa-user-circle mr-2"></i>
                    <span class="font-bold text-lg">Complete Customer Details</span>
                </div>
                <i class="fas fa-times close-modal text-2xl hover:opacity-80" onclick="closeModal()"></i>
            </div>
            <div class="p-6" id="modalBody">
                <!-- Dynamic content -->
            </div>
            <div class="p-4 border-t border-gray-200 text-right">
                <button onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">Close</button>
            </div>
        </div>
    </div>
    
    <script>
        function viewDetails(record) {
            const modal = document.getElementById('detailsModal');
            const modalBody = document.getElementById('modalBody');
            
            let html = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <div class="detail-label mb-3"><i class="fas fa-user mr-2"></i>Personal Information</div>
                        <div class="space-y-2 text-sm">
                            <p><strong>Customer Name:</strong> ${escapeHtml(record.Customer_Name || '-')}</p>
                            <p><strong>Spouse Name:</strong> ${escapeHtml(record.Customer_Spouse_Name || '-')}</p>
                            <p><strong>Father's Name:</strong> ${escapeHtml(record.Customer_Father__Name || '-')}</p>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label mb-3"><i class="fas fa-phone mr-2"></i>Contact Numbers</div>
                        <div class="space-y-1 text-sm">
                            <p><strong>Mobile:</strong> ${escapeHtml(record.Mobile_No_1 || '-')}, ${escapeHtml(record.Mobile_No_2 || '-')}, ${escapeHtml(record.Mobile_No_3 || '-')}</p>
                            <p><strong>Alternative:</strong> ${escapeHtml(record.Alt_Mobile_No_1 || '-')}, ${escapeHtml(record.Alt_Mobile_No_2 || '-')}, ${escapeHtml(record.Alt_Mobile_No_3 || '-')}</p>
                            <p><strong>Home:</strong> ${escapeHtml(record.Home_Mobile_No_1 || '-')}, ${escapeHtml(record.Home_Mobile_No_2 || '-')}, ${escapeHtml(record.Home_Mobile_No_3 || '-')}</p>
                            <p><strong>Office:</strong> ${escapeHtml(record.Office_Mobile_No_1 || '-')}, ${escapeHtml(record.Office_Mobile_No_2 || '-')}, ${escapeHtml(record.Office_Mobile_No_3 || '-')}</p>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-5">
                    <div>
                        <div class="detail-label mb-3"><i class="fas fa-map-marker-alt mr-2"></i>Addresses</div>
                        <div class="space-y-2 text-sm">
                            <p><strong>Current Address:</strong> ${escapeHtml(record.Address_1 || '')} ${escapeHtml(record.Address_2 || '')} ${escapeHtml(record.Address_3 || '')}</p>
                            <p><strong>Home Address:</strong> ${escapeHtml(record.Home_Address_1 || '')} ${escapeHtml(record.Home_Address_2 || '')} ${escapeHtml(record.Home_Address_3 || '')}</p>
                            <p><strong>Office Address:</strong> ${escapeHtml(record.Office_Address_2 || '')} ${escapeHtml(record.Office_Address_3 || '')}</p>
                            <p><strong>CIBIL Address:</strong> ${escapeHtml(record.Cibil_Address_1 || '')} ${escapeHtml(record.Cibil_Address_2 || '')} ${escapeHtml(record.Cibil_Address_3 || '')}</p>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label mb-3"><i class="fas fa-envelope mr-2"></i>Emails & References</div>
                        <div class="space-y-2 text-sm">
                            <p><strong>Email IDs:</strong> ${escapeHtml(record.Email_Id_1 || '-')}, ${escapeHtml(record.Email_Id_2 || '-')}, ${escapeHtml(record.Email_Id_3 || '-')}</p>
                            <p><strong>Social Emails:</strong> ${escapeHtml(record.Social_Media_Email_Id_1 || '-')}, ${escapeHtml(record.Social_Media_Email_Id_2 || '-')}</p>
                            <hr class="my-2">
                            <p><strong>Reference 1:</strong> ${escapeHtml(record.Refrance_No_1_Name || '-')} - ${escapeHtml(record.Refrance_No_1_Mobile || '-')}</p>
                            <p><strong>Reference 2:</strong> ${escapeHtml(record.Refrance_No_2_Name || '-')} - ${escapeHtml(record.Refrance_No_2_Mobile || '-')}</p>
                            <p><strong>Reference 3:</strong> ${escapeHtml(record.Refrance_No_3_Name || '-')} - ${escapeHtml(record.Refrance_No_3_Mobile || '-')}</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-5">
                    <div class="detail-label mb-3"><i class="fas fa-credit-card mr-2"></i>Payment & Recovery Information</div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <p><strong>Last Contact Date:</strong> ${escapeHtml(record.Last_Contact_Date || '-')}</p>
                        <p><strong>Last Contact Number:</strong> ${escapeHtml(record.Last_Contact_Number || '-')}</p>
                        <p><strong>Last Contact Address:</strong> ${escapeHtml(record.Last_Contact_Address || '-')}</p>
                        <p><strong>Last Payment Mode:</strong> ${escapeHtml(record.Last_Payment_Mode || '-')}</p>
                        <p><strong>Last Payment Status:</strong> <span class="px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">${escapeHtml(record.Last_Payment_Status || '-')}</span></p>
                        <p><strong>Agent Feedback/Remarks:</strong> ${escapeHtml(record.Last_Payment_Agent_Feedback_Or_Remarks || '-')}</p>
                    </div>
                </div>
                
                <div class="mt-5">
                    <div class="detail-label mb-3"><i class="fas fa-info-circle mr-2"></i>Additional Information</div>
                    <p class="text-sm bg-gray-50 p-3 rounded-lg">${escapeHtml(record.Additional_Details || 'No additional details available')}</p>
                    <p class="text-xs text-gray-400 mt-2">Created: ${escapeHtml(record.created_at)} | Last Updated: ${escapeHtml(record.updated_at)}</p>
                </div>
            `;
            
            modalBody.innerHTML = html;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal() {
            document.getElementById('detailsModal').style.display = 'none';
            document.body.style.overflow = '';
        }
        
        function escapeHtml(str) {
            if(!str) return '';
            return String(str).replace(/[&<>]/g, function(m) {
                if(m === '&') return '&amp;';
                if(m === '<') return '&lt;';
                if(m === '>') return '&gt;';
                return m;
            });
        }
        
        // Close modal on overlay click
        document.getElementById('detailsModal').addEventListener('click', function(e) {
            if(e.target === this) closeModal();
        });
    </script>
</body>
</html>