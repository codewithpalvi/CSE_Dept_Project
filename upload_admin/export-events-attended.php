<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$levelFilter = trim($_GET['level'] ?? '');
$invFilter = trim($_GET['invited_deputed'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT pa.*, u.name AS faculty_name, u.email AS faculty_email,
                   fp.highest_qualification, fp.current_designation
            FROM programs_attended pa
            LEFT JOIN users u ON pa.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON pa.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') 
                  OR pa.uid LIKE CONCAT('%',?,'%')
                  OR pa.program_title LIKE CONCAT('%',?,'%') 
                  OR pa.event_organizer LIKE CONCAT('%',?,'%')
                  OR pa.venue LIKE CONCAT('%',?,'%')
                  OR pa.your_role LIKE CONCAT('%',?,'%')
                  OR pa.invited_deputed LIKE CONCAT('%',?,'%')
                  OR fp.highest_qualification LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($typeFilter !== '') {
    $baseSql .= " AND pa.program_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($levelFilter !== '') {
    $baseSql .= " AND pa.level = ?";
    $params[] = $levelFilter;
    $types .= 's';
}

if ($invFilter !== '') {
    $baseSql .= " AND pa.invited_deputed = ?";
    $params[] = $invFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (pa.document_file IS NOT NULL AND pa.document_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (pa.document_file IS NULL OR pa.document_file = '')";
}

$baseSql .= " ORDER BY pa.created_at DESC";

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

$filename = 'events_attended_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility

// CSV Header row
fputcsv($output, [
    'Record ID',
    'Faculty Name',
    'Faculty UID',
    'Faculty Email',
    'Highest Qualification',
    'Current Designation',
    'Program Title',
    'Program Type',
    'Level',
    'Your Role',
    'Invited / Deputed',
    'Event Organizer',
    'Start Date',
    'End Date',
    'Venue',
    'Document Path',
    'Submitted On'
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
            $r['program_title'],
            $r['program_type'],
            $r['level'],
            $r['your_role'],
            $r['invited_deputed'],
            $r['event_organizer'] ?? '',
            $r['start_date'],
            $r['end_date'] ?? '',
            $r['venue'] ?? '',
            !empty($r['document_file']) ? 'uploads/programs-attended/' . $r['document_file'] : 'None',
            $r['created_at']
        ]);
    }
}

fclose($output);
exit;