<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT fp.* FROM faculty_profiles fp WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (fp.first_name LIKE CONCAT('%',?,'%') OR fp.last_name LIKE CONCAT('%',?,'%')
              OR fp.employee_no LIKE CONCAT('%',?,'%') OR fp.email LIKE CONCAT('%',?,'%')
              OR fp.phd_supervisor LIKE CONCAT('%',?,'%') OR fp.phd_topic LIKE CONCAT('%',?,'%')
              OR fp.current_designation LIKE CONCAT('%',?,'%') OR fp.highest_qualification LIKE CONCAT('%',?,'%')
              OR fp.uid LIKE CONCAT('%',?,'%') OR fp.pan_number LIKE CONCAT('%',?,'%')
              OR fp.vidwan_id LIKE CONCAT('%',?,'%') OR fp.orcid LIKE CONCAT('%',?,'%')
              OR fp.scopus_id LIKE CONCAT('%',?,'%') OR fp.researcher_id LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 14; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY fp.created_at DESC";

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

$filename = 'faculty_profiles_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // BOM so Excel reads special characters correctly

if (!empty($rows)) {
    $columns = array_keys($rows[0]);
    fputcsv($output, $columns);

    foreach ($rows as $row) {
        if (!empty($row['profile_photo'])) {
            $row['profile_photo'] = 'uploads/profiles/' . $row['profile_photo'];
        }
        fputcsv($output, $row);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;