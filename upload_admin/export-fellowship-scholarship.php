<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT fs.*, u.name AS faculty_name, u.email AS faculty_email,
                   fp.highest_qualification, fp.current_designation
            FROM fellowship_scholarship fs
            LEFT JOIN users u ON fs.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON fs.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') 
                  OR fs.uid LIKE CONCAT('%',?,'%')
                  OR fs.fellowship_for LIKE CONCAT('%',?,'%') 
                  OR fs.awarded_by LIKE CONCAT('%',?,'%')
                  OR fs.type LIKE CONCAT('%',?,'%')
                  OR fp.highest_qualification LIKE CONCAT('%',?,'%')
                  OR fp.current_designation LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 7; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($typeFilter !== '') {
    $baseSql .= " AND fs.type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (fs.document_file IS NOT NULL AND fs.document_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (fs.document_file IS NULL OR fs.document_file = '')";
}

$baseSql .= " ORDER BY fs.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($baseSql);
    if (!$stmt) {
        die('Query preparation failed: ' . $conn->error);
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $result = $conn->query($baseSql);
    if (!$result) {
        die('Query failed: ' . $conn->error);
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
}
$conn->close();

$filename = 'fellowship_scholarship_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

// Export formatted column headers
fputcsv($output, [
    'Record ID',
    'Faculty Name',
    'Faculty UID',
    'Faculty Email',
    'Highest Qualification',
    'Current Designation',
    'Fellowship / Scholarship For',
    'Type',
    'Awarded By',
    'Amount (INR)',
    'Start Date',
    'End Date',
    'Document Path',
    'Submitted On'
]);

if (!empty($rows)) {
    foreach ($rows as $r) {
        fputcsv($output, [
            $r['id'],
            $r['faculty_name'] ?? $r['uid'],
            $r['uid'],
            $r['faculty_email'] ?? '',
            $r['highest_qualification'] ?? '',
            $r['current_designation'] ?? '',
            $r['fellowship_for'],
            $r['type'],
            $r['awarded_by'] ?? '',
            $r['amount'] ?? '0.00',
            $r['start_date'],
            $r['end_date'] ?? '',
            !empty($r['document_file']) ? 'uploads/fellowship-scholarship/' . $r['document_file'] : 'None',
            $r['created_at']
        ]);
    }
}

fclose($output);
exit;