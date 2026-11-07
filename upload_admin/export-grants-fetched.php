<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT gf.id, gf.faculty_name, gf.uid, gf.level, gf.event_name, gf.duration, gf.funding_agency, gf.document_file, gf.created_at
            FROM grants_fetched gf
            LEFT JOIN users u ON gf.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (gf.faculty_name LIKE CONCAT('%',?,'%') 
                  OR gf.uid LIKE CONCAT('%',?,'%')
                  OR gf.event_name LIKE CONCAT('%',?,'%') 
                  OR gf.level LIKE CONCAT('%',?,'%')
                  OR gf.funding_agency LIKE CONCAT('%',?,'%') 
                  OR u.email LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 6; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY gf.created_at DESC";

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

$filename = 'grants_fetched_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

fputcsv($output, [
    'ID',
    'Faculty Name',
    'Faculty UID',
    'Level',
    'Event Name',
    'Duration (Days)',
    'Funding Agency',
    'Document File',
    'Submitted On'
]);

if (!empty($rows)) {
    foreach ($rows as $row) {
        if (!empty($row['document_file'])) {
            $row['document_file'] = 'uploads/grants-fetched/' . $row['document_file'];
        } else {
            $row['document_file'] = 'None';
        }
        fputcsv($output, [
            $row['id'],
            $row['faculty_name'],
            $row['uid'],
            $row['level'],
            $row['event_name'],
            $row['duration'],
            $row['funding_agency'],
            $row['document_file'],
            $row['created_at']
        ]);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;