<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$filterType = trim($_GET['project_type'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterYear = trim($_GET['year'] ?? '');
$filterSupervisor = trim($_GET['supervisor'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT 
                bp.id AS `Project ID`,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', fp.title, fp.first_name, fp.last_name)), ''), u.name, bp.uid) AS `Supervisor Name`,
                COALESCE(NULLIF(fp.email, ''), u.email, '—') AS `Supervisor Email`,
                COALESCE(NULLIF(fp.employee_no, ''), '—') AS `Employee No`,
                COALESCE(NULLIF(fp.current_designation, ''), 'Faculty') AS `Designation`,
                bp.project_name AS `Project Name`,
                bp.project_type AS `Major / Minor`,
                bp.semester AS `Semester`,
                bp.academic_year AS `Year`,
                bp.class_section AS `Class / Section`,
                bp.student_name AS `Student Name(s) [Roll No.]`,
                bp.created_at AS `Added Date`
            FROM btech_projects_guided bp
            LEFT JOIN users u ON bp.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON bp.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";

$params = [];
$types = '';

if ($filterType === 'Major' || $filterType === 'Minor') {
    $baseSql .= " AND bp.project_type = ?";
    $params[] = $filterType;
    $types .= 's';
}

if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
    $baseSql .= " AND bp.semester = ?";
    $params[] = $filterSemester;
    $types .= 's';
}

if ($filterYear !== '') {
    $baseSql .= " AND bp.academic_year = ?";
    $params[] = $filterYear;
    $types .= 's';
}

if ($filterSupervisor !== '') {
    $baseSql .= " AND bp.uid = ?";
    $params[] = $filterSupervisor;
    $types .= 's';
}

if ($search !== '') {
    $baseSql .= " AND (bp.project_name LIKE CONCAT('%',?,'%')
                  OR bp.student_name LIKE CONCAT('%',?,'%')
                  OR bp.class_section LIKE CONCAT('%',?,'%')
                  OR bp.uid LIKE CONCAT('%',?,'%')
                  OR u.name LIKE CONCAT('%',?,'%')
                  OR u.email LIKE CONCAT('%',?,'%')
                  OR fp.first_name LIKE CONCAT('%',?,'%')
                  OR fp.last_name LIKE CONCAT('%',?,'%')
                  OR fp.employee_no LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 9; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY bp.academic_year DESC, bp.id DESC";

$rows = [];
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

$filename = 'btech_projects_guided_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");

if (!empty($rows)) {
    $headers = array_merge(['S.NO.'], array_keys($rows[0]));
    fputcsv($output, $headers);

    $sno = 1;
    foreach ($rows as $row) {
        $rowWithSno = array_merge([$sno++], array_values($row));
        fputcsv($output, $rowWithSno);
    }
} else {
    fputcsv($output, ['No B.Tech project records found']);
}

fclose($output);
exit;