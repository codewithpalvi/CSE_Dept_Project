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
                mp.id AS `Project ID`,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', fp.title, fp.first_name, fp.last_name)), ''), u.name, mp.uid) AS `Supervisor Name`,
                COALESCE(NULLIF(fp.email, ''), u.email, '—') AS `Supervisor Email`,
                COALESCE(NULLIF(fp.employee_no, ''), '—') AS `Employee No`,
                COALESCE(NULLIF(fp.current_designation, ''), 'Faculty') AS `Designation`,
                mp.project_name AS `Project Name`,
                COALESCE(mp.research_title, '—') AS `Research Title`,
                mp.semester AS `Semester`,
                mp.academic_year AS `Year`,
                mp.class_section AS `Class / Section`,
                mp.student_name AS `Student Name(s) [Roll No.]`,
                COALESCE(mp.co_supervisor, '—') AS `Co-supervisor`,
                mp.created_at AS `Added Date`
            FROM mtech_projects_guided mp
            LEFT JOIN users u ON mp.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON mp.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";

$params = [];
$types = '';

if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
    $baseSql .= " AND mp.semester = ?";
    $params[] = $filterSemester;
    $types .= 's';
}

if ($filterYear !== '') {
    $baseSql .= " AND mp.academic_year = ?";
    $params[] = $filterYear;
    $types .= 's';
}

if ($filterSupervisor !== '') {
    $baseSql .= " AND mp.uid = ?";
    $params[] = $filterSupervisor;
    $types .= 's';
}

if ($search !== '') {
    $baseSql .= " AND (mp.project_name LIKE CONCAT('%',?,'%') 
                  OR mp.research_title LIKE CONCAT('%',?,'%') 
                  OR mp.student_name LIKE CONCAT('%',?,'%') 
                  OR mp.co_supervisor LIKE CONCAT('%',?,'%') 
                  OR mp.class_section LIKE CONCAT('%',?,'%')
                  OR mp.uid LIKE CONCAT('%',?,'%')
                  OR u.name LIKE CONCAT('%',?,'%')
                  OR u.email LIKE CONCAT('%',?,'%')
                  OR fp.first_name LIKE CONCAT('%',?,'%')
                  OR fp.last_name LIKE CONCAT('%',?,'%')
                  OR fp.employee_no LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 11; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY mp.academic_year DESC, mp.id DESC";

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

$filename = 'mtech_projects_guided_' . date('Y-m-d_His') . '.csv';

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
    fputcsv($output, ['No M.Tech project records found']);
}

fclose($output);
exit;