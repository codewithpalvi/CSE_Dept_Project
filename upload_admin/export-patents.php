<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT p.*, u.name AS faculty_name
            FROM patent_innovation p
            LEFT JOIN users u ON p.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') OR p.uid LIKE CONCAT('%',?,'%')
                  OR p.title LIKE CONCAT('%',?,'%') OR p.patent_no LIKE CONCAT('%',?,'%')
                  OR p.status LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 5; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY p.created_at DESC";

if ($search !== '') {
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

$filename = 'patents_innovation_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");

if (!empty($rows)) {
    $columns = array_keys($rows[0]);
    fputcsv($output, $columns);

    foreach ($rows as $row) {
        if (!empty($row['document_file'])) {
            $row['document_file'] = 'uploads/patents/' . $row['document_file'];
        }
        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;