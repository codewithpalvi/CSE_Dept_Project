<?php
if (ob_get_level()) {
    ob_end_clean();
}
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT pb.*, u.name AS faculty_name
            FROM professional_bodies pb
            LEFT JOIN users u ON pb.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') OR pb.uid LIKE CONCAT('%',?,'%')
                  OR pb.org_name LIKE CONCAT('%',?,'%') OR pb.membership_no LIKE CONCAT('%',?,'%')
                  OR pb.membership_type LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 5; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($typeFilter !== '') {
    $baseSql .= " AND pb.membership_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (pb.document_file IS NOT NULL AND pb.document_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (pb.document_file IS NULL OR pb.document_file = '')";
}

$baseSql .= " ORDER BY pb.created_at DESC";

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

$filename = 'professional_bodies_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel[cite: 26]

if (!empty($rows)) {
    $columns = array_keys($rows[0]);
    fputcsv($output, $columns);

    foreach ($rows as $row) {
        if (!empty($row['document_file'])) {
            $row['document_file'] = 'uploads/professional-bodies/' . $row['document_file'];
        }
        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;