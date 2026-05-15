<?php
// manage_records.php - Manage records (CRUD operations)
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Handle CSV/Excel Download
if (isset($_GET['download']) && in_array($_GET['download'], ['csv', 'excel'])) {
    $dlSearch = isset($_GET['search']) ? $_GET['search'] : '';
    $dlCondition = "";
    $dlParams = [];

    if (!empty($dlSearch)) {
        $dlCondition = "WHERE Customer_Name LIKE :search 
                       OR Mobile_No_1 LIKE :search 
                       OR Email_Id_1 LIKE :search 
                       OR Customer_Spouse_Name LIKE :search";
        $dlParams['search'] = "%$dlSearch%";
    }

    $dlStmt = $pdo->prepare("SELECT * FROM records $dlCondition ORDER BY id DESC");
    $dlStmt->execute($dlParams);
    $dlRecords = $dlStmt->fetchAll(PDO::FETCH_ASSOC);

    $type = $_GET['download'];
    $filename = 'records_' . date('Y-m-d_H-i-s');

    if ($type === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        $out = fopen('php://output', 'w');
        if (!empty($dlRecords)) {
            fputcsv($out, array_keys($dlRecords[0]));
            foreach ($dlRecords as $row) {
                fputcsv($out, $row);
            }
        }
        fclose($out);
        exit();
    } elseif ($type === 'excel') {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
        echo "<table border='1'>";
        if (!empty($dlRecords)) {
            echo "<tr>";
            foreach (array_keys($dlRecords[0]) as $col) {
                echo "<th>" . htmlspecialchars($col) . "</th>";
            }
            echo "</tr>";
            foreach ($dlRecords as $row) {
                echo "<tr>";
                foreach ($row as $cell) {
                    echo "<td>" . htmlspecialchars($cell ?? '') . "</td>";
                }
                echo "</tr>";
            }
        }
        echo "</table>";
        exit();
    }
}

$message = '';
$messageType = '';
$searchTerm = '';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM records WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Record deleted successfully!";
        $messageType = "success";
    } catch (PDOException $e) {
        $message = "Error deleting record: " . $e->getMessage();
        $messageType = "error";
    }
}

$editRecord = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM records WHERE id = ?");
    $stmt->execute([$id]);
    $editRecord = $stmt->fetch();
    if (!$editRecord) {
        $message = "Record not found!";
        $messageType = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recordId = isset($_POST['record_id']) ? $_POST['record_id'] : '';
    $data = [
        'Customer_Name' => $_POST['Customer_Name'] ?? null,
        'Customer_Spouse_Name' => $_POST['Customer_Spouse_Name'] ?? null,
        'Customer_Father__Name' => $_POST['Customer_Father__Name'] ?? null,
        'Mobile_No_1' => $_POST['Mobile_No_1'] ?? null,
        'Mobile_No_2' => $_POST['Mobile_No_2'] ?? null,
        'Mobile_No_3' => $_POST['Mobile_No_3'] ?? null,
        'Alt_Mobile_No_1' => $_POST['Alt_Mobile_No_1'] ?? null,
        'Alt_Mobile_No_2' => $_POST['Alt_Mobile_No_2'] ?? null,
        'Alt_Mobile_No_3' => $_POST['Alt_Mobile_No_3'] ?? null,
        'Home_Mobile_No_1' => $_POST['Home_Mobile_No_1'] ?? null,
        'Home_Mobile_No_2' => $_POST['Home_Mobile_No_2'] ?? null,
        'Home_Mobile_No_3' => $_POST['Home_Mobile_No_3'] ?? null,
        'Office_Mobile_No_1' => $_POST['Office_Mobile_No_1'] ?? null,
        'Office_Mobile_No_2' => $_POST['Office_Mobile_No_2'] ?? null,
        'Office_Mobile_No_3' => $_POST['Office_Mobile_No_3'] ?? null,
        'Refrance_No_1_Name' => $_POST['Refrance_No_1_Name'] ?? null,
        'Refrance_No_1_Mobile' => $_POST['Refrance_No_1_Mobile'] ?? null,
        'Refrance_No_2_Name' => $_POST['Refrance_No_2_Name'] ?? null,
        'Refrance_No_2_Mobile' => $_POST['Refrance_No_2_Mobile'] ?? null,
        'Refrance_No_3_Name' => $_POST['Refrance_No_3_Name'] ?? null,
        'Refrance_No_3_Mobile' => $_POST['Refrance_No_3_Mobile'] ?? null,
        'Address_1' => $_POST['Address_1'] ?? null,
        'Address_2' => $_POST['Address_2'] ?? null,
        'Address_3' => $_POST['Address_3'] ?? null,
        'Home_Address_1' => $_POST['Home_Address_1'] ?? null,
        'Home_Address_2' => $_POST['Home_Address_2'] ?? null,
        'Home_Address_3' => $_POST['Home_Address_3'] ?? null,
        'Office_Address_3' => $_POST['Office_Address_3'] ?? null,
        'Office_Address_2' => $_POST['Office_Address_2'] ?? null,
        'Office_Address_3_2' => $_POST['Office_Address_3_2'] ?? null,
        'Cibil_Address_1' => $_POST['Cibil_Address_1'] ?? null,
        'Cibil_Address_2' => $_POST['Cibil_Address_2'] ?? null,
        'Cibil_Address_3' => $_POST['Cibil_Address_3'] ?? null,
        'Email_Id_1' => $_POST['Email_Id_1'] ?? null,
        'Email_Id_2' => $_POST['Email_Id_2'] ?? null,
        'Email_Id_3' => $_POST['Email_Id_3'] ?? null,
        'Social_Media_Email_Id_1' => $_POST['Social_Media_Email_Id_1'] ?? null,
        'Social_Media_Email_Id_2' => $_POST['Social_Media_Email_Id_2'] ?? null,
        'Social_Media_Email_Id_3' => $_POST['Social_Media_Email_Id_3'] ?? null,
        'Last_Contact_Date' => $_POST['Last_Contact_Date'] ?? null,
        'Last_Contact_Number' => $_POST['Last_Contact_Number'] ?? null,
        'Last_Contact_Address' => $_POST['Last_Contact_Address'] ?? null,
        'Last_Payment_Mode' => $_POST['Last_Payment_Mode'] ?? null,
        'Last_Payment_Status' => $_POST['Last_Payment_Status'] ?? null,
        'Last_Payment_Agent_Feedback_Or_Remarks' => $_POST['Last_Payment_Agent_Feedback_Or_Remarks'] ?? null,
        'Additional_Details' => $_POST['Additional_Details'] ?? null,
    ];
    
    try {
        if (empty($recordId)) {
            $columns = implode(", ", array_keys($data));
            $placeholders = ":" . implode(", :", array_keys($data));
            $sql = "INSERT INTO records ($columns) VALUES ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($data);
            $message = "Record created successfully!";
            $messageType = "success";
        } else {
            $setClause = "";
            foreach ($data as $key => $value) {
                $setClause .= "$key = :$key, ";
            }
            $setClause = rtrim($setClause, ", ");
            $sql = "UPDATE records SET $setClause WHERE id = :id";
            $data['id'] = $recordId;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($data);
            $message = "Record updated successfully!";
            $messageType = "success";
        }
        header("Location: manage_records.php?message=" . urlencode($message) . "&type=" . $messageType);
        exit();
    } catch (PDOException $e) {
        $message = "Error saving record: " . $e->getMessage();
        $messageType = "error";
    }
}

if (isset($_GET['message'])) {
    $message = $_GET['message'];
    $messageType = isset($_GET['type']) ? $_GET['type'] : 'info';
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
$searchCondition = "";
$searchParams = [];

if (!empty($searchTerm)) {
    $searchCondition = "WHERE Customer_Name LIKE :search 
                       OR Mobile_No_1 LIKE :search 
                       OR Email_Id_1 LIKE :search 
                       OR Customer_Spouse_Name LIKE :search";
    $searchParams['search'] = "%$searchTerm%";
}

$countSql = "SELECT COUNT(*) as total FROM records $searchCondition";
$stmt = $pdo->prepare($countSql);
$stmt->execute($searchParams);
$totalRecords = $stmt->fetch()['total'];
$totalPages = ceil($totalRecords / $limit);

$sql = "SELECT * FROM records $searchCondition ORDER BY id DESC LIMIT :offset, :limit";
$stmt = $pdo->prepare($sql);
if (!empty($searchTerm)) {
    $stmt->bindValue(':search', "%$searchTerm%", PDO::PARAM_STR);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Records | Data Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#f8fafc; font-family:system-ui,-apple-system,sans-serif; }

        ::-webkit-scrollbar { width:6px; height:6px; }
        ::-webkit-scrollbar-track { background:#e2e8f0; border-radius:10px; }
        ::-webkit-scrollbar-thumb { background:#ea580c; border-radius:10px; }
        ::-webkit-scrollbar-thumb:hover { background:#c2410c; }

        .sidebar { background:linear-gradient(180deg,#1e293b 0%,#0f172a 100%); box-shadow:4px 0 20px rgba(0,0,0,.1); position:relative; }
        .sidebar::after { content:''; position:absolute; top:0; right:0; width:1px; height:100%; background:linear-gradient(180deg,#ea580c 0%,#f97316 50%,#ea580c 100%); opacity:.3; }
        .logo-container { border-bottom:1px solid rgba(255,255,255,.08); }
        .logo-icon { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); box-shadow:0 4px 12px rgba(234,88,12,.3); }

        .nav-item { position:relative; transition:all .3s cubic-bezier(.4,0,.2,1); margin:4px 12px; border-radius:12px; }
        .nav-link-custom { display:flex; align-items:center; gap:12px; padding:10px 16px; border-radius:12px; color:#94a3b8; transition:all .3s ease; font-size:.875rem; font-weight:500; }
        .nav-link-custom i { width:20px; font-size:1rem; transition:all .3s ease; }
        .nav-link-custom:hover { background:rgba(234,88,12,.12); color:#f97316; transform:translateX(4px); }
        .nav-link-custom:hover i { color:#f97316; transform:scale(1.05); }
        .nav-item.active { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); box-shadow:0 4px 12px rgba(234,88,12,.3); }
        .nav-item.active .nav-link-custom { color:white; }
        .nav-item.active .nav-link-custom i { color:white; }

        .user-profile { border-top:1px solid rgba(255,255,255,.08); background:rgba(0,0,0,.2); }
        .user-avatar { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); box-shadow:0 2px 8px rgba(234,88,12,.3); }
        .logout-btn { transition:all .3s ease; }
        .logout-btn:hover { background:rgba(239,68,68,.15); color:#f87171; transform:translateX(4px); }

        .btn-primary-custom { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); transition:all .3s ease; }
        .btn-primary-custom:hover { background:linear-gradient(135deg,#c2410c 0%,#ea580c 100%); transform:translateY(-2px); box-shadow:0 8px 20px rgba(234,88,12,.3); }
        .btn-outline-custom { border:2px solid #ea580c; color:#ea580c; transition:all .3s ease; }
        .btn-outline-custom:hover { background:#ea580c; color:white; transform:translateY(-2px); box-shadow:0 4px 12px rgba(234,88,12,.2); }
        .btn-secondary-custom { background:#f1f5f9; color:#475569; transition:all .3s ease; }
        .btn-secondary-custom:hover { background:#e2e8f0; transform:translateY(-2px); }

        /* ── Action buttons: icon-only, square ── */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 0.75rem;
            transition: all 0.2s ease;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .action-edit  { background:#eff6ff; color:#3b82f6; border:1px solid #bfdbfe; }
        .action-edit:hover  { background:#3b82f6; color:white; transform:translateY(-1px); box-shadow:0 2px 8px rgba(59,130,246,.3); }
        .action-delete { background:#fef2f2; color:#ef4444; border:1px solid #fecaca; }
        .action-delete:hover { background:#ef4444; color:white; transform:translateY(-1px); box-shadow:0 2px 8px rgba(239,68,68,.3); }
        .action-view  { background:#f0fdf4; color:#22c55e; border:1px solid #bbf7d0; }
        .action-view:hover  { background:#22c55e; color:white; transform:translateY(-1px); box-shadow:0 2px 8px rgba(34,197,94,.3); }

        .data-table { border-collapse:separate; border-spacing:0; width:100%; }
        .data-table thead th { background:#f8fafc; color:#475569; font-weight:600; font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; border-bottom:2px solid #e2e8f0; padding:12px 16px; }
        .data-table tbody td { padding:12px 16px; border-bottom:1px solid #f1f5f9; }
        .data-table tbody tr { transition:all .2s ease; }
        .data-table tbody tr:hover { background:#fff7ed; }

        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,.5); backdrop-filter:blur(4px); z-index:1000; overflow-y:auto; align-items:center; justify-content:center; }
        .modal.active { display:flex; }
        .modal-content { background:white; border-radius:20px; max-width:90%; width:800px; max-height:90vh; overflow-y:auto; box-shadow:0 20px 40px rgba(0,0,0,.2); animation:slideIn .3s ease; }
        @keyframes slideIn { from { opacity:0; transform:translateY(-30px); } to { opacity:1; transform:translateY(0); } }
        .modal-header { position:sticky; top:0; background:white; border-bottom:1px solid #e2e8f0; padding:16px 24px; z-index:10; }

        input:focus, select:focus, textarea:focus { border-color:#ea580c !important; outline:none; box-shadow:0 0 0 3px rgba(234,88,12,.1); }

        .message-container { transition:all .5s ease; }
        .message-container.fade-out { opacity:0; transform:translateY(-10px); }

        .customer-info { display:flex; align-items:center; gap:10px; }
        .customer-icon { width:32px; height:32px; background:#fff7ed; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#ea580c; }
        .action-group { display:flex; align-items:center; gap:6px; }
        .pagination-btn { transition:all .2s ease; }
        .pagination-btn:hover { transform:translateY(-1px); }

        .btn-download-csv { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; transition:all .3s ease; }
        .btn-download-csv:hover { background:#16a34a; color:white; transform:translateY(-2px); box-shadow:0 4px 12px rgba(22,163,74,.3); }
        .btn-download-excel { background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; transition:all .3s ease; }
        .btn-download-excel:hover { background:#2563eb; color:white; transform:translateY(-2px); box-shadow:0 4px 12px rgba(37,99,235,.3); }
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
                        <a href="admin_dashboard.php" class="nav-link-custom"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                    </div>
                </div>
                <div class="px-3 mt-4">
                    <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Management</p>
                    <div class="nav-item active"><a href="manage_records.php" class="nav-link-custom"><i class="fas fa-database"></i><span>Manage Records</span></a></div>
                    <div class="nav-item"><a href="bulk_upload.php" class="nav-link-custom"><i class="fas fa-upload"></i><span>Bulk Upload</span></a></div>
                    <div class="nav-item"><a href="manage_users.php" class="nav-link-custom"><i class="fas fa-users"></i><span>User Management</span></a></div>
                </div>
                <div class="px-3 mt-4">
                    <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Analytics</p>
                    <div class="nav-item"><a href="admin_dashboard.php?tab=activity" class="nav-link-custom"><i class="fas fa-chart-line"></i><span>User Activity</span></a></div>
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
                    <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
            <div class="p-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Manage Records</h1>
                    <p class="text-gray-500 mt-1">View, edit, add, and delete customer records</p>
                </div>

                <?php if ($message): ?>
                <div id="messageContainer" class="mb-4 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-50 border-l-4 border-green-500 text-green-700' : 'bg-red-50 border-l-4 border-red-500 text-red-700'; ?> message-container">
                    <div class="flex items-center justify-between">
                        <div>
                            <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                        <button onclick="hideMessage()" class="text-gray-500 hover:text-gray-700"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Actions Bar -->
                <div class="bg-white rounded-2xl border border-gray-100 p-6 mb-8">
                    <div class="flex flex-wrap gap-4 justify-between items-center">
                        <div class="flex flex-wrap gap-3">
                            <button onclick="openAddModal()" class="btn-primary-custom text-white px-6 py-3 rounded-xl font-medium text-sm flex items-center gap-2 transition">
                                <i class="fas fa-plus"></i>Add New Record
                            </button>
                            <a href="bulk_upload.php" class="btn-secondary-custom px-6 py-3 rounded-xl font-medium text-sm flex items-center gap-2 transition">
                                <i class="fas fa-upload"></i>Bulk Upload
                            </a>
                            <a href="manage_records.php?download=csv&search=<?php echo urlencode($searchTerm); ?>" class="btn-download-csv px-6 py-3 rounded-xl font-medium text-sm flex items-center gap-2">
                                <i class="fas fa-file-csv"></i>Download CSV
                            </a>
                            <a href="manage_records.php?download=excel&search=<?php echo urlencode($searchTerm); ?>" class="btn-download-excel px-6 py-3 rounded-xl font-medium text-sm flex items-center gap-2">
                                <i class="fas fa-file-excel"></i>Download Excel
                            </a>
                        </div>
                        <form method="GET" class="flex gap-2">
                            <div class="relative">
                                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input type="text" name="search" placeholder="Search by name, mobile, email..."
                                       value="<?php echo htmlspecialchars($searchTerm); ?>"
                                       class="pl-10 pr-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:border-orange-500 w-80 text-sm">
                            </div>
                            <button type="submit" class="btn-primary-custom text-white px-4 py-2 rounded-xl text-sm font-medium">Search</button>
                            <?php if ($searchTerm): ?>
                            <a href="manage_records.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-xl text-sm font-medium hover:bg-gray-300 transition">Clear</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Records Table -->
                <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Customer Name</th>
                                    <th>Mobile No.</th>
                                    <th>Email</th>
                                    <th>Spouse Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($records)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-12 text-gray-500">
                                        <i class="fas fa-database mr-2"></i>No records found
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($records as $record): ?>
                                <tr>
                                    <td class="text-sm font-mono text-gray-600">#<?php echo $record['id']; ?></td>
                                    <td>
                                        <div class="customer-info">
                                            <div class="customer-icon">
                                                <i class="fas fa-user text-orange-500 text-sm"></i>
                                            </div>
                                            <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($record['Customer_Name'] ?? '-'); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-phone-alt text-gray-400 text-xs"></i>
                                            <span class="text-sm text-gray-600"><?php echo htmlspecialchars($record['Mobile_No_1'] ?? '-'); ?></span>
                                        </div>
                                    </td>
                                    <td class="text-sm text-gray-600"><?php echo htmlspecialchars($record['Email_Id_1'] ?? '-'); ?></td>
                                    <td class="text-sm text-gray-600"><?php echo htmlspecialchars($record['Customer_Spouse_Name'] ?? '-'); ?></td>
                                    <td>
                                        <!-- ICON-ONLY action buttons -->
                                        <div class="action-group">
                                            <a href="?edit=<?php echo $record['id']; ?>"
                                               class="action-btn action-edit"
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button onclick="confirmDelete(<?php echo $record['id']; ?>, '<?php echo htmlspecialchars(addslashes($record['Customer_Name'])); ?>')"
                                                    class="action-btn action-delete"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <a href="view_record.php?id=<?php echo $record['id']; ?>"
                                               class="action-btn action-view"
                                               title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                        <div class="flex justify-between items-center">
                            <div class="text-sm text-gray-600">
                                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $totalRecords); ?> of <?php echo $totalRecords; ?> records
                            </div>
                            <div class="flex gap-2">
                                <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($searchTerm); ?>" class="pagination-btn px-3 py-1 bg-white border border-gray-300 rounded-lg text-sm hover:bg-gray-50">Previous</a>
                                <?php endif; ?>
                                <?php for ($i = 1; $i <= min(5, $totalPages); $i++): ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($searchTerm); ?>" class="pagination-btn px-3 py-1 <?php echo $i == $page ? 'bg-orange-500 text-white' : 'bg-white border border-gray-300 hover:bg-gray-50'; ?> rounded-lg text-sm"><?php echo $i; ?></a>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($searchTerm); ?>" class="pagination-btn px-3 py-1 bg-white border border-gray-300 rounded-lg text-sm hover:bg-gray-50">Next</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-edit text-orange-500"></i>Edit Record
                </h2>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700"><i class="fas fa-times text-xl"></i></button>
            </div>
            <form method="POST" class="p-6">
                <input type="hidden" name="record_id" id="edit_record_id" value="<?php echo $editRecord['id'] ?? ''; ?>">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <h3 class="text-sm font-semibold text-gray-800 mb-3 border-b border-gray-200 pb-2">
                            <i class="fas fa-user text-orange-500 mr-2"></i>Personal Information
                        </h3>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Customer Name *</label>
                        <input type="text" name="Customer_Name" id="edit_Customer_Name" required
                               value="<?php echo htmlspecialchars($editRecord['Customer_Name'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Spouse Name</label>
                        <input type="text" name="Customer_Spouse_Name" id="edit_Customer_Spouse_Name"
                               value="<?php echo htmlspecialchars($editRecord['Customer_Spouse_Name'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Father's Name</label>
                        <input type="text" name="Customer_Father__Name" id="edit_Customer_Father__Name"
                               value="<?php echo htmlspecialchars($editRecord['Customer_Father__Name'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Mobile Number</label>
                        <input type="text" name="Mobile_No_1" id="edit_Mobile_No_1"
                               value="<?php echo htmlspecialchars($editRecord['Mobile_No_1'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Email ID</label>
                        <input type="email" name="Email_Id_1" id="edit_Email_Id_1"
                               value="<?php echo htmlspecialchars($editRecord['Email_Id_1'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="Address_1" id="edit_Address_1" rows="2"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"><?php echo htmlspecialchars($editRecord['Address_1'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-span-2 mb-4">
                        <h3 class="text-sm font-semibold text-gray-800 mb-3 border-b border-gray-200 pb-2">
                            <i class="fas fa-credit-card text-orange-500 mr-2"></i>Payment Information
                        </h3>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Payment Mode</label>
                        <select name="Last_Payment_Mode" id="edit_Last_Payment_Mode" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">Select</option>
                            <option value="Cash"   <?php echo ($editRecord['Last_Payment_Mode'] ?? '') == 'Cash'   ? 'selected' : ''; ?>>Cash</option>
                            <option value="Online" <?php echo ($editRecord['Last_Payment_Mode'] ?? '') == 'Online' ? 'selected' : ''; ?>>Online</option>
                            <option value="Card"   <?php echo ($editRecord['Last_Payment_Mode'] ?? '') == 'Card'   ? 'selected' : ''; ?>>Card</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Payment Status</label>
                        <select name="Last_Payment_Status" id="edit_Last_Payment_Status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">Select</option>
                            <option value="Pending"   <?php echo ($editRecord['Last_Payment_Status'] ?? '') == 'Pending'   ? 'selected' : ''; ?>>Pending</option>
                            <option value="Completed" <?php echo ($editRecord['Last_Payment_Status'] ?? '') == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="Failed"    <?php echo ($editRecord['Last_Payment_Status'] ?? '') == 'Failed'    ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-sm font-medium hover:bg-gray-200 transition">Cancel</button>
                    <button type="submit" class="btn-primary-custom text-white px-6 py-2 rounded-xl text-sm font-medium transition">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-plus text-orange-500"></i>Add New Record
                </h2>
                <button onclick="closeAddModal()" class="text-gray-500 hover:text-gray-700"><i class="fas fa-times text-xl"></i></button>
            </div>
            <form method="POST" class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <h3 class="text-sm font-semibold text-gray-800 mb-3 border-b border-gray-200 pb-2">
                            <i class="fas fa-user text-orange-500 mr-2"></i>Personal Information
                        </h3>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Customer Name *</label>
                        <input type="text" name="Customer_Name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Spouse Name</label>
                        <input type="text" name="Customer_Spouse_Name" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Father's Name</label>
                        <input type="text" name="Customer_Father__Name" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Mobile Number</label>
                        <input type="text" name="Mobile_No_1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Email ID</label>
                        <input type="email" name="Email_Id_1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-gray-700 mb-1">Address</label>
                        <textarea name="Address_1" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></textarea>
                    </div>
                    <div class="col-span-2 mb-4">
                        <h3 class="text-sm font-semibold text-gray-800 mb-3 border-b border-gray-200 pb-2">
                            <i class="fas fa-credit-card text-orange-500 mr-2"></i>Payment Information
                        </h3>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Payment Mode</label>
                        <select name="Last_Payment_Mode" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">Select</option>
                            <option value="Cash">Cash</option>
                            <option value="Online">Online</option>
                            <option value="Card">Card</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Payment Status</label>
                        <select name="Last_Payment_Status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">Select</option>
                            <option value="Pending">Pending</option>
                            <option value="Completed">Completed</option>
                            <option value="Failed">Failed</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-sm font-medium hover:bg-gray-200 transition">Cancel</button>
                    <button type="submit" class="btn-primary-custom text-white px-6 py-2 rounded-xl text-sm font-medium transition">
                        <i class="fas fa-save mr-2"></i>Save Record
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-auto">
            <div class="p-6 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Delete Record</h3>
                <p class="text-sm text-gray-500 mb-4" id="deleteMessage">Are you sure you want to delete this record?</p>
                <div class="flex gap-3 justify-center">
                    <button onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-sm font-medium hover:bg-gray-200 transition">Cancel</button>
                    <a href="#" id="deleteLink" class="px-4 py-2 bg-red-600 text-white rounded-xl text-sm font-medium hover:bg-red-700 transition">Delete</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        <?php if ($message): ?>
        setTimeout(function() {
            const mc = document.getElementById('messageContainer');
            if (mc) {
                mc.classList.add('fade-out');
                setTimeout(() => mc.style.display = 'none', 500);
            }
        }, 4000);
        <?php endif; ?>

        function hideMessage() {
            const mc = document.getElementById('messageContainer');
            if (mc) { mc.classList.add('fade-out'); setTimeout(() => mc.style.display = 'none', 500); }
        }
        function openEditModal()  { document.getElementById('editModal').classList.add('active'); }
        function closeEditModal() { document.getElementById('editModal').classList.remove('active'); }
        function openAddModal()   { document.getElementById('addModal').classList.add('active'); }
        function closeAddModal()  { document.getElementById('addModal').classList.remove('active'); }

        function confirmDelete(id, name) {
            document.getElementById('deleteMessage').innerHTML =
                `Are you sure you want to delete record "<strong>${name}</strong>"? This action cannot be undone.`;
            document.getElementById('deleteLink').href = `?delete=${id}`;
            document.getElementById('deleteModal').classList.add('active');
        }
        function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('active'); }

        window.onclick = function(e) {
            if (e.target.classList.contains('modal')) e.target.classList.remove('active');
        }

        <?php if ($editRecord): ?>
        document.addEventListener('DOMContentLoaded', () => openEditModal());
        <?php endif; ?>
    </script>
</body>
</html>