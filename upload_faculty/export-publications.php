<?php
session_start();
require_once 'config.php';
require_once 'admin-guard.php';

$search = trim($_GET['search'] ?? '');

$conn = getDbConnection();

if ($search !== '') {
    $stmt = $conn->prepare(
        'SELECT rp.*, u.name AS faculty_name
         FROM research_publications rp
         LEFT JOIN users u ON rp.uid = u.uid
         WHERE u.name LIKE CONCAT("%", ?, "%") OR rp.uid LIKE CONCAT("%", ?, "%")
         ORDER BY rp.created_at DESC'
    );
    $stmt->bind_param('ss', $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $result = $conn->query(
        'SELECT rp.*, u.name AS faculty_name
         FROM research_publications rp
         LEFT JOIN users u ON rp.uid = u.uid
         ORDER BY rp.created_at DESC'
    );
    $rows = $result->fetch_all(MYSQLI_ASSOC);
}
$conn->close();

$filename = 'research_publications_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // BOM so Excel reads special characters correctly

if (!empty($rows)) {
    // Put faculty_name first, drop internal uid clutter from the header order
    $columns = array_keys($rows[0]);
    fputcsv($output, $columns);

    foreach ($rows as $row) {
        if (!empty($row['proof_file'])) {
            $row['proof_file'] = 'uploads/research-publications/' . $row['proof_file'];
        }
        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;