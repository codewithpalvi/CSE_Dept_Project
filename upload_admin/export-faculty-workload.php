<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterYear = trim($_GET['year'] ?? '');

$conn = getDbConnection();

$baseSql = "SELECT 
                fw.id AS `Workload ID`,
                CONCAT_WS(' ', fp.title, fp.first_name, fp.last_name) AS `Faculty Name`,
                fp.email AS `Email`,
                fp.employee_no AS `Employee No`,
                fp.current_designation AS `Designation`,
                fw.semester AS `Semester`,
                fw.academic_year AS `Year`,
                COALESCE(fw.course1_code, fw.course_code) AS `Course 1 Code`,
                COALESCE(fw.course1_title, fw.course_title) AS `Course 1 Title`,
                COALESCE(fw.course1_hours, fw.hours_per_week) AS `Course 1 Hours`,
                COALESCE(fw.course1_batch, fw.batch_section) AS `Course 1 Batch`,
                COALESCE(fw.course1_result, fw.result) AS `Course 1 Result`,
                COALESCE(fw.course2_code, '') AS `Course 2 Code`,
                COALESCE(fw.course2_title, '') AS `Course 2 Title`,
                COALESCE(fw.course2_hours, '') AS `Course 2 Hours`,
                COALESCE(fw.course2_batch, '') AS `Course 2 Batch`,
                COALESCE(fw.course2_result, '') AS `Course 2 Result`,
                COALESCE(fw.course3_code, '') AS `Course 3 Code`,
                COALESCE(fw.course3_title, '') AS `Course 3 Title`,
                COALESCE(fw.course3_hours, '') AS `Course 3 Hours`,
                COALESCE(fw.course3_batch, '') AS `Course 3 Batch`,
                COALESCE(fw.course3_result, '') AS `Course 3 Result`,
                COALESCE(fw.course4_code, '') AS `Course 4 Code`,
                COALESCE(fw.course4_title, '') AS `Course 4 Title`,
                COALESCE(fw.course4_hours, '') AS `Course 4 Hours`,
                COALESCE(fw.course4_batch, '') AS `Course 4 Batch`,
                COALESCE(fw.course4_result, '') AS `Course 4 Result`,
                fw.created_at AS `Added Date`
            FROM faculty_workload fw
            LEFT JOIN faculty_profiles fp ON fw.uid = fp.uid
            WHERE 1=1";

$params = [];
$types = '';

if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
    $baseSql .= " AND fw.semester = ?";
    $params[] = $filterSemester;
    $types .= 's';
}

if ($filterYear !== '') {
    $baseSql .= " AND fw.academic_year = ?";
    $params[] = $filterYear;
    $types .= 's';
}

if ($search !== '') {
    $baseSql .= " AND (fp.first_name LIKE CONCAT('%',?,'%') OR fp.last_name LIKE CONCAT('%',?,'%')
                  OR fp.employee_no LIKE CONCAT('%',?,'%') OR fp.email LIKE CONCAT('%',?,'%')
                  OR fw.course1_code LIKE CONCAT('%',?,'%') OR fw.course1_title LIKE CONCAT('%',?,'%')
                  OR fw.course2_code LIKE CONCAT('%',?,'%') OR fw.course2_title LIKE CONCAT('%',?,'%')
                  OR fw.batch_section LIKE CONCAT('%',?,'%') OR fw.course1_batch LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 10; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY fw.academic_year DESC, fw.id DESC";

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

$filename = 'faculty_workload_' . date('Y-m-d_His') . '.csv';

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
    fputcsv($output, ['No faculty workload records found']);
}

fclose($output);
exit;