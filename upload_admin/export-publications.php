<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');

$conn = getDbConnection();

if ($search !== '') {
    $stmt = $conn->prepare(
        'SELECT rp.*, u.name AS faculty_name
         FROM research_publications rp
         LEFT JOIN users u ON rp.uid = u.uid COLLATE utf8mb4_unicode_ci
         WHERE u.name LIKE CONCAT("%", ?, "%") OR rp.uid LIKE CONCAT("%", ?, "%")
         ORDER BY rp.created_at DESC'
    );
    if (!$stmt) {
        die('Query preparation failed: ' . $conn->error);
    }
    $stmt->bind_param('ss', $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $result = $conn->query(
        'SELECT rp.*, u.name AS faculty_name
         FROM research_publications rp
         LEFT JOIN users u ON rp.uid = u.uid COLLATE utf8mb4_unicode_ci
         ORDER BY rp.created_at DESC'
    );
    if (!$result) {
        die('Query failed: ' . $conn->error);
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
}
$conn->close();

$filename = 'research_publications_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // BOM so Excel reads special characters correctly

if (!empty($rows)) {
    $columns = array_keys($rows[0]);
    fputcsv($output, $columns);

    foreach ($rows as $row) {
        if (!empty($row['document_file'])) {
            $row['document_file'] = 'uploads/research-publications/' . $row['document_file'];
        }
        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;