<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterYear = trim($_GET['year'] ?? '');
$filterSupervisor = trim($_GET['supervisor'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT 
                pp.id AS `Project ID`,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', fp.title, fp.first_name, fp.last_name)), ''), u.name, pp.uid) AS `Supervisor Name`,
                COALESCE(NULLIF(fp.email, ''), u.email, '—') AS `Supervisor Email`,
                COALESCE(NULLIF(fp.employee_no, ''), '—') AS `Employee No`,
                COALESCE(NULLIF(fp.current_designation, ''), 'Faculty') AS `Designation`,
                pp.project_name AS `Project Name`,
                COALESCE(pp.research_title, '—') AS `Research Title`,
                pp.semester AS `Semester`,
                pp.academic_year AS `Year`,
                pp.university AS `University`,
                pp.class_section AS `Class / Section`,
                pp.student_name AS `Scholar Name(s) [Roll No.]`,
                COALESCE(pp.co_supervisor, '—') AS `Co-supervisor`,
                pp.created_at AS `Added Date`
            FROM phd_projects_guided pp
            LEFT JOIN users u ON pp.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON pp.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";

$params = [];
$types = '';

if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
    $baseSql .= " AND pp.semester = ?";
    $params[] = $filterSemester;
    $types .= 's';
}

if ($filterYear !== '') {
    $baseSql .= " AND pp.academic_year = ?";
    $params[] = $filterYear;
    $types .= 's';
}

if ($filterSupervisor !== '') {
    $baseSql .= " AND pp.uid = ?";
    $params[] = $filterSupervisor;
    $types .= 's';
}

if ($search !== '') {
    $baseSql .= " AND (pp.project_name LIKE CONCAT('%',?,'%') 
                  OR pp.research_title LIKE CONCAT('%',?,'%') 
                  OR pp.student_name LIKE CONCAT('%',?,'%') 
                  OR pp.university LIKE CONCAT('%',?,'%') 
                  OR pp.co_supervisor LIKE CONCAT('%',?,'%') 
                  OR pp.class_section LIKE CONCAT('%',?,'%')
                  OR pp.uid LIKE CONCAT('%',?,'%')
                  OR u.name LIKE CONCAT('%',?,'%')
                  OR u.email LIKE CONCAT('%',?,'%')
                  OR fp.first_name LIKE CONCAT('%',?,'%')
                  OR fp.last_name LIKE CONCAT('%',?,'%')
                  OR fp.employee_no LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 12; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY pp.academic_year DESC, pp.id DESC";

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

$filename = 'phd_projects_guided_' . date('Y-m-d_His') . '.csv';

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
    fputcsv($output, ['No Ph.D project records found']);
}

fclose($output);
exit;