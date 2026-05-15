<?php
// bulk_upload.php - Bulk upload records via CSV
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';
$uploadedCount = 0;
$failedCount = 0;
$failedRows = [];
$failedReasons = [];

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'File upload failed. Please try again.';
    } else {
        // Check file extension - ONLY CSV
        $fileInfo = pathinfo($file['name']);
        $extension = strtolower($fileInfo['extension']);
        
        if ($extension !== 'csv') {
            $error = 'Only CSV files are allowed. Please convert your Excel file to CSV format first.';
        } else {
            // Process CSV file
            $result = processCSV($file['tmp_name']);
            
            $uploadedCount = $result['success'];
            $failedCount = $result['failed'];
            $failedRows = $result['failed_rows'];
            $failedReasons = $result['failed_reasons'];
            
            if ($uploadedCount > 0) {
                $message = "Successfully uploaded {$uploadedCount} records!";
            }
            if ($failedCount > 0) {
                $error = "Failed to upload {$failedCount} records. Please check the data format.";
            }
        }
    }
}

// Function to process CSV file
function processCSV($filePath) {
    global $pdo;
    $success = 0;
    $failed = 0;
    $failedRows = [];
    $failedReasons = [];
    $rowNumber = 0;
    
    // Set memory limit higher for large files
    ini_set('memory_limit', '256M');
    ini_set('max_execution_time', 300);
    
    if (($handle = fopen($filePath, "r")) !== FALSE) {
        // Get header row and clean header names
        $headers = fgetcsv($handle);
        if ($headers === FALSE) {
            return ['success' => 0, 'failed' => 0, 'failed_rows' => [], 'failed_reasons' => ['Empty file']];
        }
        
        // Clean headers: remove BOM, trim, and standardize
        $headers = array_map(function($header) {
            $header = str_replace("\xEF\xBB\xBF", '', $header);
            return trim($header);
        }, $headers);
        
        $rowNumber++;
        
        // Start transaction for better performance
        $pdo->beginTransaction();
        
        while (($data = fgetcsv($handle)) !== FALSE) {
            $rowNumber++;
            
            // Skip empty rows
            if (empty(array_filter($data))) {
                continue;
            }
            
            // Ensure data has same number of columns as headers
            $data = array_pad($data, count($headers), '');
            
            // Combine headers with data
            $rowData = array_combine($headers, $data);
            if ($rowData === FALSE) {
                $failed++;
                $failedRows[] = $rowNumber;
                $failedReasons[] = "Row $rowNumber: Invalid data format";
                continue;
            }
            
            // Validate required fields
            $customerName = trim($rowData['Customer_Name'] ?? $rowData['first_name'] ?? $rowData['customer_name'] ?? '');
            $mobileNumber = trim($rowData['Mobile_No_1'] ?? $rowData['mobile_number'] ?? $rowData['mobile'] ?? '');
            
            if (empty($customerName)) {
                $failed++;
                $failedRows[] = $rowNumber;
                $failedReasons[] = "Row $rowNumber: Customer Name is required";
                continue;
            }
            
            if (empty($mobileNumber)) {
                $failed++;
                $failedRows[] = $rowNumber;
                $failedReasons[] = "Row $rowNumber: Mobile Number is required";
                continue;
            }
            
            // Insert record
            if (insertRecord($rowData)) {
                $success++;
            } else {
                $failed++;
                $failedRows[] = $rowNumber;
                $failedReasons[] = "Row $rowNumber: Database insert failed";
            }
            
            // Commit every 100 rows to avoid memory issues
            if ($success > 0 && $success % 100 == 0) {
                $pdo->commit();
                $pdo->beginTransaction();
            }
        }
        
        // Final commit
        $pdo->commit();
        fclose($handle);
    }
    
    return [
        'success' => $success, 
        'failed' => $failed, 
        'failed_rows' => $failedRows,
        'failed_reasons' => $failedReasons
    ];
}

// Function to insert record into database
function insertRecord($data) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO records (
                Customer_Name, Customer_Spouse_Name, Customer_Father__Name,
                Mobile_No_1, Mobile_No_2, Mobile_No_3,
                Alt_Mobile_No_1, Alt_Mobile_No_2, Alt_Mobile_No_3,
                Home_Mobile_No_1, Home_Mobile_No_2, Home_Mobile_No_3,
                Office_Mobile_No_1, Office_Mobile_No_2, Office_Mobile_No_3,
                Email_Id_1, Email_Id_2, Email_Id_3,
                Address_1, Address_2, Address_3,
                Home_Address_1, Home_Address_2, Home_Address_3,
                Office_Address_2, Office_Address_3,
                Cibil_Address_1, Cibil_Address_2, Cibil_Address_3,
                Refrance_No_1_Name, Refrance_No_1_Mobile,
                Refrance_No_2_Name, Refrance_No_2_Mobile,
                Refrance_No_3_Name, Refrance_No_3_Mobile,
                Last_Contact_Date, Last_Contact_Number, Last_Contact_Address,
                Last_Payment_Mode, Last_Payment_Status,
                Last_Payment_Agent_Feedback_Or_Remarks,
                Additional_Details
            ) VALUES (
                :Customer_Name, :Customer_Spouse_Name, :Customer_Father__Name,
                :Mobile_No_1, :Mobile_No_2, :Mobile_No_3,
                :Alt_Mobile_No_1, :Alt_Mobile_No_2, :Alt_Mobile_No_3,
                :Home_Mobile_No_1, :Home_Mobile_No_2, :Home_Mobile_No_3,
                :Office_Mobile_No_1, :Office_Mobile_No_2, :Office_Mobile_No_3,
                :Email_Id_1, :Email_Id_2, :Email_Id_3,
                :Address_1, :Address_2, :Address_3,
                :Home_Address_1, :Home_Address_2, :Home_Address_3,
                :Office_Address_2, :Office_Address_3,
                :Cibil_Address_1, :Cibil_Address_2, :Cibil_Address_3,
                :Refrance_No_1_Name, :Refrance_No_1_Mobile,
                :Refrance_No_2_Name, :Refrance_No_2_Mobile,
                :Refrance_No_3_Name, :Refrance_No_3_Mobile,
                :Last_Contact_Date, :Last_Contact_Number, :Last_Contact_Address,
                :Last_Payment_Mode, :Last_Payment_Status,
                :Last_Payment_Agent_Feedback_Or_Remarks,
                :Additional_Details
            )
        ");
        
        // Map data fields with multiple possible column name variations
        $stmt->execute([
            ':Customer_Name' => $data['Customer_Name'] ?? $data['first_name'] ?? $data['customer_name'] ?? $data['name'] ?? '',
            ':Customer_Spouse_Name' => $data['Customer_Spouse_Name'] ?? $data['spouse_name'] ?? $data['spouse'] ?? '',
            ':Customer_Father__Name' => $data['Customer_Father__Name'] ?? $data['father_name'] ?? $data['father'] ?? '',
            ':Mobile_No_1' => $data['Mobile_No_1'] ?? $data['mobile_number'] ?? $data['mobile'] ?? $data['phone'] ?? '',
            ':Mobile_No_2' => $data['Mobile_No_2'] ?? $data['mobile_number_2'] ?? '',
            ':Mobile_No_3' => $data['Mobile_No_3'] ?? $data['mobile_number_3'] ?? '',
            ':Alt_Mobile_No_1' => $data['Alt_Mobile_No_1'] ?? $data['alternate_mobile'] ?? '',
            ':Alt_Mobile_No_2' => $data['Alt_Mobile_No_2'] ?? '',
            ':Alt_Mobile_No_3' => $data['Alt_Mobile_No_3'] ?? '',
            ':Home_Mobile_No_1' => $data['Home_Mobile_No_1'] ?? $data['home_mobile'] ?? '',
            ':Home_Mobile_No_2' => $data['Home_Mobile_No_2'] ?? '',
            ':Home_Mobile_No_3' => $data['Home_Mobile_No_3'] ?? '',
            ':Office_Mobile_No_1' => $data['Office_Mobile_No_1'] ?? $data['office_mobile'] ?? '',
            ':Office_Mobile_No_2' => $data['Office_Mobile_No_2'] ?? '',
            ':Office_Mobile_No_3' => $data['Office_Mobile_No_3'] ?? '',
            ':Email_Id_1' => $data['Email_Id_1'] ?? $data['email'] ?? $data['email_id'] ?? '',
            ':Email_Id_2' => $data['Email_Id_2'] ?? $data['email_2'] ?? '',
            ':Email_Id_3' => $data['Email_Id_3'] ?? $data['email_3'] ?? '',
            ':Address_1' => $data['Address_1'] ?? $data['address'] ?? $data['address_line_1'] ?? '',
            ':Address_2' => $data['Address_2'] ?? $data['address_line_2'] ?? '',
            ':Address_3' => $data['Address_3'] ?? $data['address_line_3'] ?? '',
            ':Home_Address_1' => $data['Home_Address_1'] ?? $data['home_address'] ?? '',
            ':Home_Address_2' => $data['Home_Address_2'] ?? '',
            ':Home_Address_3' => $data['Home_Address_3'] ?? '',
            ':Office_Address_2' => $data['Office_Address_2'] ?? $data['office_address'] ?? '',
            ':Office_Address_3' => $data['Office_Address_3'] ?? '',
            ':Cibil_Address_1' => $data['Cibil_Address_1'] ?? $data['cibil_address'] ?? '',
            ':Cibil_Address_2' => $data['Cibil_Address_2'] ?? '',
            ':Cibil_Address_3' => $data['Cibil_Address_3'] ?? '',
            ':Refrance_No_1_Name' => $data['Refrance_No_1_Name'] ?? $data['reference_1_name'] ?? $data['ref_1_name'] ?? '',
            ':Refrance_No_1_Mobile' => $data['Refrance_No_1_Mobile'] ?? $data['reference_1_mobile'] ?? $data['ref_1_mobile'] ?? '',
            ':Refrance_No_2_Name' => $data['Refrance_No_2_Name'] ?? $data['reference_2_name'] ?? $data['ref_2_name'] ?? '',
            ':Refrance_No_2_Mobile' => $data['Refrance_No_2_Mobile'] ?? $data['reference_2_mobile'] ?? $data['ref_2_mobile'] ?? '',
            ':Refrance_No_3_Name' => $data['Refrance_No_3_Name'] ?? $data['reference_3_name'] ?? $data['ref_3_name'] ?? '',
            ':Refrance_No_3_Mobile' => $data['Refrance_No_3_Mobile'] ?? $data['reference_3_mobile'] ?? $data['ref_3_mobile'] ?? '',
            ':Last_Contact_Date' => $data['Last_Contact_Date'] ?? date('Y-m-d'),
            ':Last_Contact_Number' => $data['Last_Contact_Number'] ?? ($data['Mobile_No_1'] ?? $data['mobile_number'] ?? ''),
            ':Last_Contact_Address' => $data['Last_Contact_Address'] ?? $data['Address_1'] ?? '',
            ':Last_Payment_Mode' => $data['Last_Payment_Mode'] ?? $data['payment_mode'] ?? 'Pending',
            ':Last_Payment_Status' => $data['Last_Payment_Status'] ?? $data['payment_status'] ?? 'Pending',
            ':Last_Payment_Agent_Feedback_Or_Remarks' => $data['Last_Payment_Agent_Feedback_Or_Remarks'] ?? $data['remarks'] ?? $data['feedback'] ?? '',
            ':Additional_Details' => $data['Additional_Details'] ?? $data['additional_details'] ?? $data['notes'] ?? ''
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Insert failed: " . $e->getMessage());
        return false;
    }
}

// Download sample CSV template
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="bulk_upload_template.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fputs($output, "\xEF\xBB\xBF");
    
    // Simplified headers for easier upload
    fputcsv($output, [
        'Customer_Name', 'Customer_Spouse_Name', 'Customer_Father__Name',
        'Mobile_No_1', 'Mobile_No_2', 'Mobile_No_3',
        'Email_Id_1', 'Email_Id_2',
        'Address_1', 'Home_Address_1',
        'Last_Payment_Mode', 'Last_Payment_Status',
        'Last_Payment_Agent_Feedback_Or_Remarks', 'Additional_Details'
    ]);
    
    // Add sample data row 1
    fputcsv($output, [
        'Rahul Sharma', 'Priya Sharma', 'Suresh Sharma',
        '9876543210', '9876543211', '',
        'rahul.sharma@email.com', '',
        'A-123, Sector 15, Andheri East, Mumbai', 'B-45, Green Park, New Delhi',
        'Cash', 'Completed',
        'Regular customer, good payment history', 'Verified documents'
    ]);
    
    // Add sample data row 2
    fputcsv($output, [
        'Neha Gupta', 'Amit Gupta', 'Rajesh Gupta',
        '8765432109', '', '',
        'neha.gupta@email.com', 'neha.work@email.com',
        '45, Civil Lines, Pune', '',
        'Online', 'Pending',
        'Follow-up required', 'New customer'
    ]);
    
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Upload | Data Monitor</title>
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
        
        /* Sidebar Styles */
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
        
        /* Upload Area */
        .upload-area {
            border: 2px dashed #ea580c;
            transition: all 0.3s ease;
            background: #fff7ed;
        }
        
        .upload-area:hover {
            background: #fffbeb;
            border-color: #c2410c;
            transform: translateY(-2px);
        }
        
        /* Message Animation */
        .message-container {
            transition: all 0.5s ease;
        }
        
        .message-container.fade-out {
            opacity: 0;
            transform: translateY(-10px);
        }
        
        /* Info Box */
        .info-box {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
        }
        
        .warning-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
        }
    </style>
</head>
<body>
    <div class="flex h-screen">
        <!-- Sidebar -->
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
                    <div class="nav-item">
                        <a href="admin_dashboard.php" class="nav-link-custom">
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
                    <div class="nav-item active">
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
                    <div class="nav-item">
                        <a href="admin_dashboard.php?tab=activity" class="nav-link-custom">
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
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Bulk Upload Records</h1>
                    <p class="text-gray-500 mt-1">Upload multiple records at once using CSV files</p>
                </div>
                
                <!-- Upload Card -->
                <div class="bg-white rounded-2xl border border-gray-100 p-8 mb-8">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center mr-3">
                            <i class="fas fa-cloud-upload-alt text-orange-500 text-lg"></i>
                        </div>
                        <h2 class="text-xl font-bold text-gray-800">Upload CSV File</h2>
                    </div>
                    
                    <!-- Success Message -->
                    <?php if ($message): ?>
                    <div id="messageContainer" class="mb-6 p-4 rounded-lg bg-green-50 border-l-4 border-green-500 text-green-700 message-container">
                        <div class="flex items-center justify-between">
                            <div>
                                <i class="fas fa-check-circle mr-2"></i>
                                <span><?php echo htmlspecialchars($message); ?></span>
                                <?php if ($failedCount > 0): ?>
                                    <div class="mt-2 text-sm">
                                        <strong>Failed rows:</strong> <?php echo implode(', ', $failedRows); ?>
                                        <?php if (!empty($failedReasons)): ?>
                                            <details class="mt-2">
                                                <summary class="cursor-pointer text-orange-600">View details</summary>
                                                <ul class="mt-2 ml-4 list-disc">
                                                    <?php foreach ($failedReasons as $reason): ?>
                                                        <li><?php echo htmlspecialchars($reason); ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </details>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <button onclick="hideMessage()" class="text-green-700 hover:text-green-900">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Error Message -->
                    <?php if ($error): ?>
                    <div id="messageContainer" class="mb-6 p-4 rounded-lg bg-red-50 border-l-4 border-red-500 text-red-700 message-container">
                        <div class="flex items-center justify-between">
                            <div>
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span><?php echo htmlspecialchars($error); ?></span>
                            </div>
                            <button onclick="hideMessage()" class="text-red-700 hover:text-red-900">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Info Box -->
                    <div class="info-box p-4 rounded-lg mb-6">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-500 mr-3 mt-0.5"></i>
                            <div class="text-sm text-blue-800">
                                <span class="font-semibold">CSV File Requirements:</span>
                                <ul class="mt-1 ml-4 list-disc">
                                    <li>Only <strong>CSV files</strong> are supported</li>
                                    <li>Maximum file size: <strong>10MB</strong></li>
                                    <li>Maximum records: <strong>5000</strong> per upload</li>
                                    <li>First row must contain column headers</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data" class="space-y-6">
                        <div class="upload-area rounded-xl p-8 text-center transition">
                            <input type="file" 
                                   name="file" 
                                   id="file" 
                                   accept=".csv" 
                                   required
                                   class="hidden">
                            <label for="file" class="cursor-pointer block">
                                <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-full shadow-md mb-4">
                                    <i class="fas fa-file-csv text-orange-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-700 font-semibold mb-1">Click to choose CSV file</p>
                                <p class="text-gray-500 text-sm">Supported format: CSV only</p>
                                <p class="text-gray-400 text-xs mt-2">Maximum file size: 10MB | Max records: 5000</p>
                            </label>
                            <div id="fileName" class="mt-4 text-sm text-orange-600 hidden"></div>
                        </div>
                        
                        <div class="flex gap-4">
                            <button type="submit" class="btn-primary-custom text-white px-6 py-2.5 rounded-xl font-medium text-sm flex items-center gap-2 transition">
                                <i class="fas fa-upload"></i>
                                Upload & Process
                            </button>
                            
                            <a href="?download_template=1" class="btn-outline-custom px-6 py-2.5 rounded-xl font-medium text-sm flex items-center gap-2 transition">
                                <i class="fas fa-download"></i>
                                Download CSV Template
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Instructions Card -->
                <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-info-circle text-orange-500"></i>
                            How to Upload Records
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                                    <i class="fas fa-check-circle text-green-500 text-sm"></i>
                                    Step-by-Step Guide
                                </h3>
                                <ul class="space-y-3 text-sm text-gray-600">
                                    <li class="flex items-start">
                                        <span class="font-bold text-orange-500 mr-2">1.</span>
                                        <span>Click <strong>"Download CSV Template"</strong> to get the sample file</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="font-bold text-orange-500 mr-2">2.</span>
                                        <span>Open the CSV file in Excel, Google Sheets, or any text editor</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="font-bold text-orange-500 mr-2">3.</span>
                                        <span>Add your data in the same format (don't change column headers)</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="font-bold text-orange-500 mr-2">4.</span>
                                        <span>Save the file as CSV format</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="font-bold text-orange-500 mr-2">5.</span>
                                        <span>Click "Choose CSV file" and select your file</span>
                                    </li>
                                    <li class="flex items-start">
                                        <span class="font-bold text-orange-500 mr-2">6.</span>
                                        <span>Click "Upload & Process" to import the records</span>
                                    </li>
                                </ul>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                                    <i class="fas fa-exclamation-triangle text-yellow-500 text-sm"></i>
                                    Important Notes
                                </h3>
                                <ul class="space-y-2 text-sm text-gray-600">
                                    <li><i class="fas fa-asterisk text-red-500 text-xs mr-2"></i> <strong>Customer_Name</strong> and <strong>Mobile_No_1</strong> are required fields</li>
                                    <li><i class="fas fa-mobile-alt text-orange-500 mr-2"></i> Mobile numbers should be 10 digits without spaces or special characters</li>
                                    <li><i class="fas fa-save text-blue-500 mr-2"></i> Save your Excel file as <strong>CSV UTF-8</strong> format for best compatibility</li>
                                    <li><i class="fas fa-chart-line text-green-500 mr-2"></i> Maximum 5000 records per upload for optimal performance</li>
                                    <li><i class="fas fa-database text-purple-500 mr-2"></i> First row must contain exact column headers as in the template</li>
                                </ul>
                                
                                <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                                    <p class="text-xs text-gray-500">
                                        <i class="fas fa-question-circle mr-1"></i>
                                        <strong>Excel to CSV:</strong> In Excel, go to File → Save As → Choose "CSV UTF-8 (Comma delimited)" format
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Auto-hide message after 3 seconds
        <?php if ($message || $error): ?>
        setTimeout(function() {
            const messageContainer = document.getElementById('messageContainer');
            if (messageContainer) {
                messageContainer.classList.add('fade-out');
                setTimeout(function() {
                    messageContainer.style.display = 'none';
                }, 500);
            }
        }, 3000);
        <?php endif; ?>
        
        function hideMessage() {
            const messageContainer = document.getElementById('messageContainer');
            if (messageContainer) {
                messageContainer.classList.add('fade-out');
                setTimeout(function() {
                    messageContainer.style.display = 'none';
                }, 500);
            }
        }
        
        // Show selected file name
        document.getElementById('file').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name;
            const fileNameDiv = document.getElementById('fileName');
            if (fileName) {
                fileNameDiv.textContent = `✓ Selected: ${fileName}`;
                fileNameDiv.classList.remove('hidden');
            } else {
                fileNameDiv.classList.add('hidden');
            }
        });
        
        // Form submission validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('file');
            if (!fileInput.files.length) {
                e.preventDefault();
                alert('Please select a CSV file to upload');
                return false;
            }
            
            const file = fileInput.files[0];
            const fileName = file.name.toLowerCase();
            
            // Check if file is CSV
            if (!fileName.endsWith('.csv')) {
                e.preventDefault();
                alert('Only CSV files are allowed. Please convert your Excel file to CSV format first.\n\nHow to convert:\n1. Open Excel file\n2. Go to File → Save As\n3. Choose "CSV UTF-8 (Comma delimited)"\n4. Save the file');
                return false;
            }
            
            const fileSize = file.size / 1024 / 1024;
            if (fileSize > 10) {
                e.preventDefault();
                alert('File size must be less than 10MB');
                return false;
            }
            
            const button = this.querySelector('button[type="submit"]');
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';
            button.disabled = true;
        });
    </script>
</body>
</html>