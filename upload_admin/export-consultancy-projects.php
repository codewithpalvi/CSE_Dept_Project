<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT cp.*, u.name AS faculty_name
            FROM consultancy_projects cp
            LEFT JOIN users u ON cp.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') OR cp.uid LIKE CONCAT('%',?,'%')
                  OR cp.project_title LIKE CONCAT('%',?,'%') OR cp.project_type LIKE CONCAT('%',?,'%')
                  OR cp.funding_agency LIKE CONCAT('%',?,'%') OR cp.client LIKE CONCAT('%',?,'%')
                  OR cp.your_role LIKE CONCAT('%',?,'%') OR cp.co_consultants LIKE CONCAT('%',?,'%')
                  OR cp.status LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 9; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY cp.created_at DESC";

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

$filename = 'consultancy_projects_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");

if (!empty($rows)) {
    $columns = array_keys($rows[0]);
    fputcsv($output, $columns);

    foreach ($rows as $row) {
        if (!empty($row['sanction_letter'])) {
            $row['sanction_letter'] = 'uploads/consultancy-projects/' . $row['sanction_letter'];
        }
        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;