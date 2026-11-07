<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT rp.*, u.name AS faculty_name, u.email AS faculty_email,
                   fp.highest_qualification, fp.current_designation
            FROM research_projects rp
            LEFT JOIN users u ON rp.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON rp.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') 
                  OR rp.uid LIKE CONCAT('%',?,'%')
                  OR rp.project_title LIKE CONCAT('%',?,'%') 
                  OR rp.role LIKE CONCAT('%',?,'%')
                  OR rp.funding_agency LIKE CONCAT('%',?,'%')
                  OR rp.collaboration LIKE CONCAT('%',?,'%')
                  OR rp.team_members LIKE CONCAT('%',?,'%')
                  OR fp.highest_qualification LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($statusFilter !== '') {
    $baseSql .= " AND rp.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if ($roleFilter !== '') {
    $baseSql .= " AND rp.role = ?";
    $params[] = $roleFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (rp.project_file IS NOT NULL AND rp.project_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (rp.project_file IS NULL OR rp.project_file = '')";
}

$baseSql .= " ORDER BY rp.id DESC";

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

$filename = 'research_projects_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel

// CSV Header Row
fputcsv($output, [
    'Record ID',
    'Faculty Name',
    'Faculty UID',
    'Faculty Email',
    'Highest Qualification',
    'Current Designation',
    'Project Title',
    'Role',
    'Status',
    'Amount Sanctioned (INR)',
    'Sanctioned Date',
    'Duration (Months)',
    'Funding Agency',
    'Team Member(s)',
    'Collaboration',
    'Document Path'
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
            $r['project_title'],
            $r['role'],
            $r['status'],
            $r['amount_sanctioned'] ?? '0.00',
            $r['sanctioned_date'],
            $r['duration'] ?? '',
            $r['funding_agency'] ?? '',
            $r['team_members'] ?? '',
            $r['collaboration'] ?? '',
            !empty($r['project_file']) ? 'uploads/research-projects/' . $r['project_file'] : 'None'
        ]);
    }
}

fclose($output);
exit;