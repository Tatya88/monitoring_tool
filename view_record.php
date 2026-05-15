<?php
// view_record.php - View single record details with inline editing
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Error: No record ID provided.");
}

$customer_id = intval($_GET['id']);

// Handle AJAX update request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    
    $field = $_POST['field'] ?? '';
    $value = $_POST['value'] ?? '';
    
    // Whitelist allowed fields for security
    $allowed_fields = [
        'Customer_Name', 'Customer_Spouse_Name', 'Customer_Father__Name',
        'Mobile_No_1', 'Mobile_No_2', 'Mobile_No_3',
        'Alt_Mobile_No_1', 'Alt_Mobile_No_2', 'Alt_Mobile_No_3',
        'Home_Mobile_No_1', 'Home_Mobile_No_2', 'Home_Mobile_No_3',
        'Office_Mobile_No_1', 'Office_Mobile_No_2', 'Office_Mobile_No_3',
        'Refrance_No_1_Name', 'Refrance_No_1_Mobile',
        'Refrance_No_2_Name', 'Refrance_No_2_Mobile',
        'Refrance_No_3_Name', 'Refrance_No_3_Mobile',
        'Address_1', 'Address_2', 'Address_3',
        'Home_Address_1', 'Home_Address_2', 'Home_Address_3',
        'Office_Address_2', 'Office_Address_3', 'Office_Address_3_2',
        'Cibil_Address_1', 'Cibil_Address_2', 'Cibil_Address_3',
        'Email_Id_1', 'Email_Id_2', 'Email_Id_3',
        'Social_Media_Email_Id_1', 'Social_Media_Email_Id_2', 'Social_Media_Email_Id_3',
        'Last_Contact_Date', 'Last_Contact_Number', 'Last_Contact_Address',
        'Last_Payment_Mode', 'Last_Payment_Status',
        'Last_Payment_Agent_Feedback_Or_Remarks', 'Additional_Details'
    ];
    
    if (!in_array($field, $allowed_fields)) {
        echo json_encode(['success' => false, 'error' => 'Invalid field']);
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE records SET $field = :value WHERE id = :id");
        $stmt->execute([':value' => $value, ':id' => $customer_id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

$query = "SELECT * FROM records WHERE id = $customer_id";
$result = $pdo->query($query);
if (!$result) die("Database error");
if ($result->rowCount() == 0) die("Record not found.");

$customer = $result->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Customer Details - Data Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: linear-gradient(135deg, #fff5f0 0%, #ffffff 100%);
            padding: 20px; 
        }

        .container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            max-width: 1200px;
            margin: auto;
            border: 2px solid #ff6b35;
            box-shadow: 0 10px 30px rgba(255, 107, 53, 0.1);
        }

        h2 { 
            color: #ff6b35; 
            border-bottom: 3px solid #ff6b35; 
            padding-bottom: 10px; 
            margin-bottom: 20px;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border: none;
            border-radius: 6px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .back-btn:hover { 
            background: linear-gradient(135deg, #f55a20 0%, #e68212 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }

        /* TABLE STYLES */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
            table-layout: fixed; 
        }

        th {
            background: linear-gradient(135deg, #fff5f0 0%, #ffffff 100%);
            width: 220px;
            min-width: 180px;
            max-width: 220px;
            padding: 12px 15px;
            text-align: left;
            border-bottom: 2px solid #ff6b35;
            vertical-align: top;
            font-weight: 600;
            color: #333;
        }

        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            word-break: break-word;
            overflow-wrap: break-word;
            background: white;
        }

        tr:hover td {
            background: #fff5f0;
        }

        /* EDITABLE FIELD STYLES */
        .editable-field {
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s ease;
            display: inline-block;
            min-width: 100px;
        }
        .editable-field:hover {
            background: #fff3cd;
            outline: 1px dashed #ff6b35;
        }
        .editable-field i.edit-icon {
            opacity: 0;
            margin-left: 8px;
            font-size: 12px;
            color: #ff6b35;
            transition: opacity 0.2s;
        }
        .editable-field:hover i.edit-icon {
            opacity: 1;
        }
        .edit-input {
            width: 100%;
            padding: 6px 10px;
            border: 2px solid #ff6b35;
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
        }
        .edit-textarea {
            width: 100%;
            padding: 6px 10px;
            border: 2px solid #ff6b35;
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
        }
        .edit-select {
            width: 100%;
            padding: 6px 10px;
            border: 2px solid #ff6b35;
            border-radius: 4px;
            font-size: 14px;
            font-family: inherit;
            background: white;
        }
        .saving-indicator {
            font-size: 11px;
            color: #ff6b35;
            margin-left: 8px;
            display: inline-block;
        }
        .save-success {
            color: #28a745;
            font-size: 11px;
            margin-left: 8px;
        }
        .save-error {
            color: #dc3545;
            font-size: 11px;
            margin-left: 8px;
        }

        /* SECTION HEADERS */
        .section-header {
            background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            margin: 20px 0 10px 0;
            font-weight: bold;
            font-size: 18px;
        }
        .section-header i {
            margin-right: 8px;
        }

        /* STATUS BADGES */
        .badge-completed { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #155724; 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 13px; 
            font-weight: 600; 
            display: inline-block;
        }
        .badge-pending { 
            background: #fff3cd; 
            color: #856404; 
            border: 1px solid #856404; 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 13px; 
            font-weight: 600; 
            display: inline-block;
        }
        .badge-failed { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #721c24; 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 13px; 
            font-weight: 600; 
            display: inline-block;
        }
        .badge-cash {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #0c5460;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-online {
            background: #cfe2ff;
            color: #084298;
            border: 1px solid #084298;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-card {
            background: #e7d4f5;
            color: #4a1d6d;
            border: 1px solid #4a1d6d;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }

        /* EMPTY VALUE */
        .empty-val { 
            color: #bbb; 
            font-style: italic; 
            font-size: 13px; 
        }

        /* CONTACT GRID */
        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 5px;
        }
        .contact-item {
            background: #f9f9f9;
            padding: 8px 12px;
            border-radius: 6px;
            border-left: 3px solid #ff6b35;
        }
        .contact-label {
            font-weight: 600;
            color: #ff6b35;
            font-size: 11px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .contact-value {
            font-size: 14px;
            color: #333;
            word-break: break-all;
        }

        /* ADDRESS GRID */
        .address-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }
        .address-card {
            background: #f9f9f9;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .address-title {
            font-weight: 700;
            color: #ff6b35;
            margin-bottom: 8px;
            font-size: 14px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 5px;
        }
        .address-text {
            font-size: 13px;
            line-height: 1.5;
            color: #555;
        }

        /* INFO GRID */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }
        .info-card {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
        }
        .info-title {
            font-weight: 700;
            color: #ff6b35;
            margin-bottom: 10px;
            font-size: 16px;
            border-left: 3px solid #ff6b35;
            padding-left: 10px;
        }

        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</head>
<body>
<div class="container">
    <h2><i class="fas fa-user-circle" style="color:#ff6b35;"></i> Customer Details &nbsp;<small style="font-size:16px;color:#555;">(ID: <?= $customer['id'] ?>)</small></h2>

    <!-- Personal Information Section -->
    <div class="section-header">
        <i class="fas fa-user"></i> Personal Information
    </div>
    <table>
        <tr>
            <th><i class="fas fa-user"></i> Customer Name</th>
            <td class="editable-cell" data-field="Customer_Name" data-type="text"><?= htmlspecialchars($customer['Customer_Name'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-ring"></i> Spouse Name</th>
            <td class="editable-cell" data-field="Customer_Spouse_Name" data-type="text"><?= htmlspecialchars($customer['Customer_Spouse_Name'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-male"></i> Father's Name</th>
            <td class="editable-cell" data-field="Customer_Father__Name" data-type="text"><?= htmlspecialchars($customer['Customer_Father__Name'] ?? '') ?></td>
        </tr>
    </table>

    <!-- Contact Information Section -->
    <div class="section-header">
        <i class="fas fa-phone-alt"></i> Contact Information
    </div>
    <div class="contact-grid">
        <?php
        $contacts = [
            'Mobile Number 1' => ['field' => 'Mobile_No_1', 'value' => $customer['Mobile_No_1'] ?? ''],
            'Mobile Number 2' => ['field' => 'Mobile_No_2', 'value' => $customer['Mobile_No_2'] ?? ''],
            'Mobile Number 3' => ['field' => 'Mobile_No_3', 'value' => $customer['Mobile_No_3'] ?? ''],
            'Alternate Mobile 1' => ['field' => 'Alt_Mobile_No_1', 'value' => $customer['Alt_Mobile_No_1'] ?? ''],
            'Alternate Mobile 2' => ['field' => 'Alt_Mobile_No_2', 'value' => $customer['Alt_Mobile_No_2'] ?? ''],
            'Alternate Mobile 3' => ['field' => 'Alt_Mobile_No_3', 'value' => $customer['Alt_Mobile_No_3'] ?? ''],
            'Home Mobile 1' => ['field' => 'Home_Mobile_No_1', 'value' => $customer['Home_Mobile_No_1'] ?? ''],
            'Home Mobile 2' => ['field' => 'Home_Mobile_No_2', 'value' => $customer['Home_Mobile_No_2'] ?? ''],
            'Home Mobile 3' => ['field' => 'Home_Mobile_No_3', 'value' => $customer['Home_Mobile_No_3'] ?? ''],
            'Office Mobile 1' => ['field' => 'Office_Mobile_No_1', 'value' => $customer['Office_Mobile_No_1'] ?? ''],
            'Office Mobile 2' => ['field' => 'Office_Mobile_No_2', 'value' => $customer['Office_Mobile_No_2'] ?? ''],
            'Office Mobile 3' => ['field' => 'Office_Mobile_No_3', 'value' => $customer['Office_Mobile_No_3'] ?? ''],
        ];
        foreach ($contacts as $label => $contact):
        ?>
        <div class="contact-item">
            <div class="contact-label"><?= $label ?></div>
            <div class="contact-value editable-cell" data-field="<?= $contact['field'] ?>" data-type="text">
                <?= htmlspecialchars($contact['value'] ?: '-') ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Email Information -->
    <div class="section-header">
        <i class="fas fa-envelope"></i> Email Information
    </div>
    <table>
        <tr>
            <th><i class="fas fa-envelope"></i> Email ID 1</th>
            <td class="editable-cell" data-field="Email_Id_1" data-type="email"><?= htmlspecialchars($customer['Email_Id_1'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-envelope"></i> Email ID 2</th>
            <td class="editable-cell" data-field="Email_Id_2" data-type="email"><?= htmlspecialchars($customer['Email_Id_2'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-envelope"></i> Email ID 3</th>
            <td class="editable-cell" data-field="Email_Id_3" data-type="email"><?= htmlspecialchars($customer['Email_Id_3'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fab fa-facebook"></i> Social Media Email 1</th>
            <td class="editable-cell" data-field="Social_Media_Email_Id_1" data-type="email"><?= htmlspecialchars($customer['Social_Media_Email_Id_1'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fab fa-twitter"></i> Social Media Email 2</th>
            <td class="editable-cell" data-field="Social_Media_Email_Id_2" data-type="email"><?= htmlspecialchars($customer['Social_Media_Email_Id_2'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fab fa-instagram"></i> Social Media Email 3</th>
            <td class="editable-cell" data-field="Social_Media_Email_Id_3" data-type="email"><?= htmlspecialchars($customer['Social_Media_Email_Id_3'] ?? '') ?></td>
        </tr>
    </table>

    <!-- Address Information Section -->
    <div class="section-header">
        <i class="fas fa-map-marker-alt"></i> Address Information
    </div>
    <div class="address-grid">
        <?php
        $addresses = [
            'Current Address' => ['field' => 'Address_1', 'value' => $customer['Address_1'] ?? ''],
            'Address Line 2' => ['field' => 'Address_2', 'value' => $customer['Address_2'] ?? ''],
            'Address Line 3' => ['field' => 'Address_3', 'value' => $customer['Address_3'] ?? ''],
            'Home Address' => ['field' => 'Home_Address_1', 'value' => $customer['Home_Address_1'] ?? ''],
            'Home Address 2' => ['field' => 'Home_Address_2', 'value' => $customer['Home_Address_2'] ?? ''],
            'Home Address 3' => ['field' => 'Home_Address_3', 'value' => $customer['Home_Address_3'] ?? ''],
            'Office Address' => ['field' => 'Office_Address_2', 'value' => $customer['Office_Address_2'] ?? ''],
            'Office Address 2' => ['field' => 'Office_Address_3', 'value' => $customer['Office_Address_3'] ?? ''],
            'CIBIL Address' => ['field' => 'Cibil_Address_1', 'value' => $customer['Cibil_Address_1'] ?? ''],
            'CIBIL Address 2' => ['field' => 'Cibil_Address_2', 'value' => $customer['Cibil_Address_2'] ?? ''],
            'CIBIL Address 3' => ['field' => 'Cibil_Address_3', 'value' => $customer['Cibil_Address_3'] ?? ''],
        ];
        foreach ($addresses as $title => $address):
        ?>
        <div class="address-card">
            <div class="address-title"><i class="fas fa-location-dot"></i> <?= $title ?></div>
            <div class="address-text editable-cell" data-field="<?= $address['field'] ?>" data-type="textarea">
                <?= nl2br(htmlspecialchars($address['value'] ?: '-')) ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Reference Information Section -->
    <div class="section-header">
        <i class="fas fa-users"></i> Reference Information
    </div>
    <div class="info-grid">
        <?php for ($i = 1; $i <= 3; $i++): ?>
        <div class="info-card">
            <div class="info-title">Reference <?= $i ?></div>
            <div><strong>Name:</strong> <span class="editable-cell" data-field="Refrance_No_<?= $i ?>_Name" data-type="text"><?= htmlspecialchars($customer["Refrance_No_{$i}_Name"] ?? '-') ?></span></div>
            <div><strong>Mobile:</strong> <span class="editable-cell" data-field="Refrance_No_<?= $i ?>_Mobile" data-type="text"><?= htmlspecialchars($customer["Refrance_No_{$i}_Mobile"] ?? '-') ?></span></div>
        </div>
        <?php endfor; ?>
    </div>

    <!-- Payment Information Section -->
    <div class="section-header">
        <i class="fas fa-credit-card"></i> Payment & Status Information
    </div>
    <table>
        <tr>
            <th><i class="fas fa-calendar-alt"></i> Last Contact Date</th>
            <td class="editable-cell" data-field="Last_Contact_Date" data-type="date"><?= htmlspecialchars($customer['Last_Contact_Date'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-phone"></i> Last Contact Number</th>
            <td class="editable-cell" data-field="Last_Contact_Number" data-type="text"><?= htmlspecialchars($customer['Last_Contact_Number'] ?? '') ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-map-marker-alt"></i> Last Contact Address</th>
            <td class="editable-cell" data-field="Last_Contact_Address" data-type="textarea"><?= nl2br(htmlspecialchars($customer['Last_Contact_Address'] ?? '')) ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-money-bill-wave"></i> Last Payment Mode</th>
            <td class="editable-cell" data-field="Last_Payment_Mode" data-type="select" data-options='["Cash","Online","Card","Cheque"]'>
                <?php 
                $mode = $customer['Last_Payment_Mode'] ?? '';
                if ($mode == 'Cash'): ?>
                    <span class="badge-cash"><i class="fas fa-money-bill-wave"></i> Cash</span>
                <?php elseif ($mode == 'Online'): ?>
                    <span class="badge-online"><i class="fas fa-globe"></i> Online</span>
                <?php elseif ($mode == 'Card'): ?>
                    <span class="badge-card"><i class="fas fa-credit-card"></i> Card</span>
                <?php else: ?>
                    <?= htmlspecialchars($mode ?: '-') ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th><i class="fas fa-check-circle"></i> Last Payment Status</th>
            <td class="editable-cell" data-field="Last_Payment_Status" data-type="select" data-options='["Pending","Completed","Failed"]'>
                <?php 
                $status = $customer['Last_Payment_Status'] ?? '';
                if ($status == 'Completed'): ?>
                    <span class="badge-completed"><i class="fas fa-check-circle"></i> Completed</span>
                <?php elseif ($status == 'Pending'): ?>
                    <span class="badge-pending"><i class="fas fa-clock"></i> Pending</span>
                <?php elseif ($status == 'Failed'): ?>
                    <span class="badge-failed"><i class="fas fa-times-circle"></i> Failed</span>
                <?php else: ?>
                    <?= htmlspecialchars($status ?: '-') ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th><i class="fas fa-comment"></i> Agent Feedback / Remarks</th>
            <td class="editable-cell" data-field="Last_Payment_Agent_Feedback_Or_Remarks" data-type="textarea"><?= nl2br(htmlspecialchars($customer['Last_Payment_Agent_Feedback_Or_Remarks'] ?? '')) ?></td>
        </tr>
        <tr>
            <th><i class="fas fa-info-circle"></i> Additional Details</th>
            <td class="editable-cell" data-field="Additional_Details" data-type="textarea"><?= nl2br(htmlspecialchars($customer['Additional_Details'] ?? '')) ?></td>
        </tr>
    </table>

    <div style="display: flex; gap: 15px; margin-top: 30px;">
        <a href="javascript:history.back()" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <button onclick="window.print()" class="back-btn" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
            <i class="fas fa-print"></i> Print
        </button>
    </div>
</div>

<script>
// Inline editing functionality
document.addEventListener('DOMContentLoaded', function() {
    const editableCells = document.querySelectorAll('.editable-cell');
    
    editableCells.forEach(cell => {
        // Skip if already has editor
        if (cell.querySelector('.edit-input')) return;
        
        const originalValue = cell.innerText.trim();
        const field = cell.dataset.field;
        const type = cell.dataset.type || 'text';
        const options = cell.dataset.options ? JSON.parse(cell.dataset.options) : [];
        
        // Create wrapper for edit icon
        const wrapper = document.createElement('div');
        wrapper.className = 'editable-field';
        wrapper.style.display = 'inline-block';
        
        // Move content to wrapper
        while (cell.firstChild) {
            wrapper.appendChild(cell.firstChild);
        }
        cell.appendChild(wrapper);
        
        // Add edit icon
        const editIcon = document.createElement('i');
        editIcon.className = 'fas fa-pencil-alt edit-icon';
        wrapper.appendChild(editIcon);
        
        // Store original content
        let isEditing = false;
        
        wrapper.addEventListener('click', function(e) {
            if (isEditing) return;
            e.stopPropagation();
            
            const currentValue = wrapper.childNodes[0]?.nodeType === 3 ? 
                wrapper.childNodes[0].textContent.trim() : 
                wrapper.innerText.replace('✎', '').trim();
            
            let inputElement;
            
            if (type === 'textarea') {
                inputElement = document.createElement('textarea');
                inputElement.className = 'edit-textarea';
                inputElement.value = currentValue === '-' ? '' : currentValue;
                inputElement.rows = 3;
            } else if (type === 'select') {
                inputElement = document.createElement('select');
                inputElement.className = 'edit-select';
                options.forEach(opt => {
                    const option = document.createElement('option');
                    option.value = opt;
                    option.textContent = opt;
                    if (opt === currentValue) option.selected = true;
                    inputElement.appendChild(option);
                });
            } else if (type === 'date') {
                inputElement = document.createElement('input');
                inputElement.type = 'date';
                inputElement.className = 'edit-input';
                inputElement.value = currentValue === '-' ? '' : currentValue;
            } else if (type === 'email') {
                inputElement = document.createElement('input');
                inputElement.type = 'email';
                inputElement.className = 'edit-input';
                inputElement.value = currentValue === '-' ? '' : currentValue;
            } else {
                inputElement = document.createElement('input');
                inputElement.type = 'text';
                inputElement.className = 'edit-input';
                inputElement.value = currentValue === '-' ? '' : currentValue;
            }
            
            // Clear wrapper and add input
            wrapper.innerHTML = '';
            wrapper.appendChild(inputElement);
            
            // Add save button for textarea
            if (type === 'textarea') {
                const saveBtn = document.createElement('button');
                saveBtn.innerHTML = '<i class="fas fa-save"></i> Save';
                saveBtn.style.cssText = 'margin-top: 8px; padding: 4px 12px; background: #ff6b35; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;';
                saveBtn.onclick = () => saveChanges(inputElement, wrapper, field, originalValue);
                wrapper.appendChild(saveBtn);
                
                const cancelBtn = document.createElement('button');
                cancelBtn.innerHTML = '<i class="fas fa-times"></i> Cancel';
                cancelBtn.style.cssText = 'margin-top: 8px; margin-left: 8px; padding: 4px 12px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;';
                cancelBtn.onclick = () => cancelEdit(wrapper, originalValue);
                wrapper.appendChild(cancelBtn);
            } else {
                // Auto-save on blur for inputs
                inputElement.addEventListener('blur', function() {
                    setTimeout(() => saveChanges(inputElement, wrapper, field, originalValue), 100);
                });
                
                inputElement.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        saveChanges(inputElement, wrapper, field, originalValue);
                    }
                    if (e.key === 'Escape') {
                        cancelEdit(wrapper, originalValue);
                    }
                });
            }
            
            inputElement.focus();
            isEditing = true;
        });
    });
    
    function saveChanges(inputElement, wrapper, field, originalValue) {
        const newValue = inputElement.value;
        
        // Show saving indicator
        const indicator = document.createElement('span');
        indicator.className = 'saving-indicator';
        indicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        wrapper.appendChild(indicator);
        
        // Send AJAX request
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `field=${encodeURIComponent(field)}&value=${encodeURIComponent(newValue)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Restore wrapper with new value
                const displayValue = newValue || '-';
                wrapper.innerHTML = displayValue;
                
                // Re-add edit icon
                const editIcon = document.createElement('i');
                editIcon.className = 'fas fa-pencil-alt edit-icon';
                wrapper.appendChild(editIcon);
                
                // Show success toast
                showToast('Saved successfully!', 'success');
            } else {
                cancelEdit(wrapper, originalValue);
                showToast('Error saving: ' + (data.error || 'Unknown error'), 'error');
            }
        })
        .catch(error => {
            cancelEdit(wrapper, originalValue);
            showToast('Network error. Please try again.', 'error');
        });
    }
    
    function cancelEdit(wrapper, originalValue) {
        const displayValue = originalValue || '-';
        wrapper.innerHTML = displayValue;
        
        // Re-add edit icon
        const editIcon = document.createElement('i');
        editIcon.className = 'fas fa-pencil-alt edit-icon';
        wrapper.appendChild(editIcon);
    }
    
    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.style.background = type === 'success' ? '#28a745' : '#dc3545';
        toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
});
</script>
</body>
</html>