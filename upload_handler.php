<?php
// upload_handler.php - Handle bulk file uploads
require_once 'auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['data_file'])) {
    header('Location: admin_dashboard.php?section=upload&error=1');
    exit();
}

$file = $_FILES['data_file'];
$filename = $file['tmp_name'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);

function detectDelimiter($file) {
    $handle = fopen($file, 'r');
    $line = fgets($handle);
    fclose($handle);
    $delimiters = [',', ';', "\t", '|'];
    $bestDelimiter = ',';
    $bestCount = 0;
    foreach ($delimiters as $delimiter) {
        $count = substr_count($line, $delimiter);
        if ($count > $bestCount) {
            $bestCount = $count;
            $bestDelimiter = $delimiter;
        }
    }
    return $bestDelimiter;
}

// Read CSV
if ($ext === 'csv') {
    $delimiter = detectDelimiter($filename);
    $handle = fopen($filename, 'r');
    $headers = fgetcsv($handle, 0, $delimiter);
    $headers = array_map('trim', $headers);
    
    $data = [];
    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        if (count($row) === count($headers)) {
            $data[] = array_combine($headers, $row);
        }
    }
    fclose($handle);
} else {
    // Excel support requires PhpSpreadsheet - fallback to CSV notice
    header('Location: admin_dashboard.php?section=upload&error=excel');
    exit();
}

if (empty($data)) {
    header('Location: admin_dashboard.php?section=upload&error=empty');
    exit();
}

// Add missing columns dynamically
$columns = getDynamicColumns($pdo);
foreach ($data[0] as $colName => $value) {
    if (!in_array($colName, $columns)) {
        // Auto-detect column type
        $colType = 'VARCHAR(255)';
        if (is_numeric($value) && strpos($value, '.') !== false) {
            $colType = 'DECIMAL(15,2)';
        } elseif (is_numeric($value)) {
            $colType = 'INT';
        } elseif (strtotime($value) !== false && strlen($value) <= 10) {
            $colType = 'DATE';
        }
        addColumnIfNotExists($pdo, $colName, $colType);
    }
}

// Refresh columns after additions
$columns = getDynamicColumns($pdo);

// Insert records
$insertCount = 0;
foreach ($data as $row) {
    $placeholders = [];
    $values = [];
    foreach ($columns as $col) {
        $placeholders[] = '?';
        $values[] = $row[$col] ?? null;
    }
    $sql = "INSERT INTO records (`" . implode('`,`', $columns) . "`) VALUES (" . implode(',', $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute($values)) {
        $insertCount++;
    }
}

header("Location: admin_dashboard.php?section=upload&success=$insertCount");
exit();
?>