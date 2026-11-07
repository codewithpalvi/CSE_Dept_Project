<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$uid = (string) $user['uid'];
$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// 1. Delete Workload Record
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare('DELETE FROM faculty_workload WHERE id = ? AND uid = ?');
        if ($stmt) {
            $stmt->bind_param('is', $id, $uid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['workload_success'] = 'Workload record deleted successfully.';
        } else {
            $_SESSION['workload_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: faculty-workload.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: faculty-workload.php');
    exit;
}

$action = $_POST['form_action'] ?? '';

// Helper to sanitize float hours safely
function parseHours($val)
{
    return (!empty($val) && (float) $val > 0) ? (float) $val : null;
}

// 2. Add New Workload Record
if ($action === 'add_workload') {
    $semester = clean($_POST['semester'] ?? '');
    $year = clean($_POST['year'] ?? $_POST['academic_year'] ?? '');

    // Course 1 (Compulsory)
    $c1_code = clean($_POST['course1_code'] ?? '');
    $c1_title = clean($_POST['course1_title'] ?? '');
    $c1_hours = parseHours($_POST['course1_hours'] ?? 0);
    $c1_batch = clean($_POST['course1_batch'] ?? '');
    $c1_result = clean($_POST['course1_result'] ?? '');

    // Course 2 (Optional)
    $c2_code = clean($_POST['course2_code'] ?? '');
    $c2_title = clean($_POST['course2_title'] ?? '');
    $c2_hours = parseHours($_POST['course2_hours'] ?? 0);
    $c2_batch = clean($_POST['course2_batch'] ?? '');
    $c2_result = clean($_POST['course2_result'] ?? '');

    // Course 3 (Optional)
    $c3_code = clean($_POST['course3_code'] ?? '');
    $c3_title = clean($_POST['course3_title'] ?? '');
    $c3_hours = parseHours($_POST['course3_hours'] ?? 0);
    $c3_batch = clean($_POST['course3_batch'] ?? '');
    $c3_result = clean($_POST['course3_result'] ?? '');

    // Course 4 (Optional)
    $c4_code = clean($_POST['course4_code'] ?? '');
    $c4_title = clean($_POST['course4_title'] ?? '');
    $c4_hours = parseHours($_POST['course4_hours'] ?? 0);
    $c4_batch = clean($_POST['course4_batch'] ?? '');
    $c4_result = clean($_POST['course4_result'] ?? '');

    if (empty($semester) || empty($year) || empty($c1_code) || empty($c1_title) || !$c1_hours || empty($c1_batch) || empty($c1_result)) {
        $_SESSION['workload_error'] = 'Please fill all mandatory fields for Course 1 (Code, Title, Hours, Batch, Result).';
        $conn->close();
        header('Location: faculty-workload.php');
        exit;
    }

    $sql = 'INSERT INTO faculty_workload (
        uid, semester, academic_year,
        course_code, course_title, hours_per_week, batch_section, result,
        course1_code, course1_title, course1_hours, course1_batch, course1_result,
        course2_code, course2_title, course2_hours, course2_batch, course2_result,
        course3_code, course3_title, course3_hours, course3_batch, course3_result,
        course4_code, course4_title, course4_hours, course4_batch, course4_result
    ) VALUES (
        ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?
    )';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $_SESSION['workload_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: faculty-workload.php');
        exit;
    }

    $params = [
        $uid,
        $semester,
        $year,
        $c1_code,
        $c1_title,
        $c1_hours,
        $c1_batch,
        $c1_result,
        $c1_code,
        $c1_title,
        $c1_hours,
        $c1_batch,
        $c1_result,
        $c2_code,
        $c2_title,
        $c2_hours,
        $c2_batch,
        $c2_result,
        $c3_code,
        $c3_title,
        $c3_hours,
        $c3_batch,
        $c3_result,
        $c4_code,
        $c4_title,
        $c4_hours,
        $c4_batch,
        $c4_result
    ];

    // Exactly 28 characters matching 28 parameters: 'sss' + 5 * 'ssdss'
    $typeStr = 'sss' . str_repeat('ssdss', 5);
    $stmt->bind_param($typeStr, ...$params);

    if ($stmt->execute()) {
        $_SESSION['workload_success'] = 'Faculty workload record added successfully.';
    } else {
        $_SESSION['workload_error'] = 'Failed to save workload: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: faculty-workload.php');
    exit;
}

// 3. Update Existing Workload Record
if ($action === 'edit_workload') {
    $id = (int) ($_POST['id'] ?? 0);
    $semester = clean($_POST['semester'] ?? '');
    $year = clean($_POST['year'] ?? $_POST['academic_year'] ?? '');

    $c1_code = clean($_POST['course1_code'] ?? '');
    $c1_title = clean($_POST['course1_title'] ?? '');
    $c1_hours = parseHours($_POST['course1_hours'] ?? 0);
    $c1_batch = clean($_POST['course1_batch'] ?? '');
    $c1_result = clean($_POST['course1_result'] ?? '');

    $c2_code = clean($_POST['course2_code'] ?? '');
    $c2_title = clean($_POST['course2_title'] ?? '');
    $c2_hours = parseHours($_POST['course2_hours'] ?? 0);
    $c2_batch = clean($_POST['course2_batch'] ?? '');
    $c2_result = clean($_POST['course2_result'] ?? '');

    $c3_code = clean($_POST['course3_code'] ?? '');
    $c3_title = clean($_POST['course3_title'] ?? '');
    $c3_hours = parseHours($_POST['course3_hours'] ?? 0);
    $c3_batch = clean($_POST['course3_batch'] ?? '');
    $c3_result = clean($_POST['course3_result'] ?? '');

    $c4_code = clean($_POST['course4_code'] ?? '');
    $c4_title = clean($_POST['course4_title'] ?? '');
    $c4_hours = parseHours($_POST['course4_hours'] ?? 0);
    $c4_batch = clean($_POST['course4_batch'] ?? '');
    $c4_result = clean($_POST['course4_result'] ?? '');

    if ($id <= 0 || empty($semester) || empty($year) || empty($c1_code) || empty($c1_title) || !$c1_hours || empty($c1_batch) || empty($c1_result)) {
        $_SESSION['workload_error'] = 'Please fill all mandatory fields for Course 1 (Code, Title, Hours, Batch, Result).';
        $conn->close();
        header('Location: faculty-workload.php');
        exit;
    }

    $sql = 'UPDATE faculty_workload SET
        semester = ?, academic_year = ?,
        course_code = ?, course_title = ?, hours_per_week = ?, batch_section = ?, result = ?,
        course1_code = ?, course1_title = ?, course1_hours = ?, course1_batch = ?, course1_result = ?,
        course2_code = ?, course2_title = ?, course2_hours = ?, course2_batch = ?, course2_result = ?,
        course3_code = ?, course3_title = ?, course3_hours = ?, course3_batch = ?, course3_result = ?,
        course4_code = ?, course4_title = ?, course4_hours = ?, course4_batch = ?, course4_result = ?
    WHERE id = ? AND uid = ?';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $_SESSION['workload_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: faculty-workload.php');
        exit;
    }

    $params = [
        $semester,
        $year,
        $c1_code,
        $c1_title,
        $c1_hours,
        $c1_batch,
        $c1_result,
        $c1_code,
        $c1_title,
        $c1_hours,
        $c1_batch,
        $c1_result,
        $c2_code,
        $c2_title,
        $c2_hours,
        $c2_batch,
        $c2_result,
        $c3_code,
        $c3_title,
        $c3_hours,
        $c3_batch,
        $c3_result,
        $c4_code,
        $c4_title,
        $c4_hours,
        $c4_batch,
        $c4_result,
        $id,
        $uid
    ];

    // Exactly 29 characters matching 29 parameters: 'ss' + 5 * 'ssdss' + 'is'
    $typeStr = 'ss' . str_repeat('ssdss', 5) . 'is';
    $stmt->bind_param($typeStr, ...$params);

    if ($stmt->execute()) {
        $_SESSION['workload_success'] = 'Faculty workload record updated successfully.';
    } else {
        $_SESSION['workload_error'] = 'Failed to update workload: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: faculty-workload.php');
    exit;
}

$conn->close();
header('Location: faculty-workload.php');
exit;