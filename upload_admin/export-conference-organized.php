<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$levelFilter = trim($_GET['level'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT po.*, u.name AS faculty_name, u.email AS faculty_email,
                   fp.highest_qualification, fp.current_designation
            FROM programs_organized po
            LEFT JOIN users u ON po.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON po.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') 
                  OR po.uid LIKE CONCAT('%',?,'%')
                  OR po.program_title LIKE CONCAT('%',?,'%') 
                  OR po.event_organizer LIKE CONCAT('%',?,'%')
                  OR po.venue LIKE CONCAT('%',?,'%')
                  OR po.sponsored_by LIKE CONCAT('%',?,'%')
                  OR po.your_role LIKE CONCAT('%',?,'%')
                  OR fp.highest_qualification LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($typeFilter !== '') {
    $baseSql .= " AND po.program_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($levelFilter !== '') {
    $baseSql .= " AND po.level = ?";
    $params[] = $levelFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (po.document_file IS NOT NULL AND po.document_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (po.document_file IS NULL OR po.document_file = '')";
}

$baseSql .= " ORDER BY po.created_at DESC";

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

$filename = 'events_organized_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility

// CSV Column Headers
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
    'Event Organizer',
    'Collaboration',
    'No. of Participants',
    'Duration (Hours:Minutes)',
    'Start Date',
    'End Date',
    'Venue',
    'Sponsored By',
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
            $r['event_organizer'] ?? '',
            $r['collaboration'] ?? '',
            $r['no_of_participants'] ?? '',
            $r['duration_hours'] . 'h ' . $r['duration_minutes'] . 'm',
            $r['start_date'],
            $r['end_date'] ?? '',
            $r['venue'] ?? '',
            $r['sponsored_by'],
            !empty($r['document_file']) ? 'uploads/programs-organized/' . $r['document_file'] : 'None',
            $r['created_at']
        ]);
    }
}

fclose($output);
exit;