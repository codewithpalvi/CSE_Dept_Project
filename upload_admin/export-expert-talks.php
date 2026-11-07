<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT et.id, et.faculty_name, et.uid, et.topic, et.talk_date, et.organization, et.document_file, et.created_at
            FROM expert_talks et
            LEFT JOIN users u ON et.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (et.faculty_name LIKE CONCAT('%',?,'%') 
                  OR et.uid LIKE CONCAT('%',?,'%')
                  OR et.topic LIKE CONCAT('%',?,'%') 
                  OR et.organization LIKE CONCAT('%',?,'%') 
                  OR u.email LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 5; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY et.created_at DESC";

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

$filename = 'expert_talks_delivered_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel

fputcsv($output, [
    'ID',
    'Faculty Name',
    'Faculty UID',
    'Topic of Talk',
    'Date of Talk',
    'Organization / Institution',
    'Document File',
    'Submitted On'
]);

if (!empty($rows)) {
    foreach ($rows as $row) {
        $docPath = !empty($row['document_file']) ? 'uploads/expert-talks/' . $row['document_file'] : 'None';
        fputcsv($output, [
            $row['id'],
            $row['faculty_name'],
            $row['uid'],
            $row['topic'],
            $row['talk_date'],
            $row['organization'],
            $docPath,
            $row['created_at']
        ]);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;