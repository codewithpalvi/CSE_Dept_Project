<?php
if (ob_get_level()) {
    ob_end_clean();
}
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');

$conn = getDbConnection();

$sql = "SELECT iow.*, u.email AS faculty_email 
        FROM interaction_outside_world iow 
        LEFT JOIN users u ON iow.uid = u.uid COLLATE utf8mb4_unicode_ci 
        WHERE 1=1";
$params = [];
$types = '';

if ($typeFilter !== '') {
    $sql .= " AND iow.interaction_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (iow.faculty_name LIKE CONCAT('%',?,'%') 
              OR iow.entity_name LIKE CONCAT('%',?,'%') 
              OR u.email LIKE CONCAT('%',?,'%')
              OR iow.year LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 4; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$sql .= " ORDER BY iow.year DESC, iow.created_at DESC";

$records = [];
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $res = $conn->query($sql);
    if ($res) {
        $records = $res->fetch_all(MYSQLI_ASSOC);
    }
}
$conn->close();

$filename = 'interactions_outside_world_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel

fputcsv($output, [
    'ID',
    'Faculty Name',
    'Faculty UID',
    'Faculty Email',
    'Category',
    'Name of Journal / Conf / Inst',
    'Year',
    'Document File',
    'Created At'
]);

if (!empty($records)) {
    foreach ($records as $r) {
        $docPath = !empty($r['document_file']) ? 'uploads/interactions/' . $r['document_file'] : 'None';
        fputcsv($output, [
            $r['id'],
            $r['faculty_name'],
            $r['uid'],
            $r['faculty_email'] ?: 'None',
            $r['interaction_type'],
            $r['entity_name'],
            $r['year'],
            $docPath,
            $r['created_at']
        ]);
    }
} else {
    fputcsv($output, ['No records found matching filters']);
}

fclose($output);
exit;