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

// 1. Delete
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare('DELETE FROM btech_projects_guided WHERE id = ? AND uid = ?');
        if ($stmt) {
            $stmt->bind_param('is', $id, $uid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['btech_success'] = 'Project record deleted successfully.';
        } else {
            $_SESSION['btech_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: btech-projects-guided.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: btech-projects-guided.php');
    exit;
}

$action = $_POST['form_action'] ?? '';

// 2. Add
if ($action === 'add_project') {
    $project_name = clean($_POST['project_name'] ?? '');
    $project_type = clean($_POST['project_type'] ?? '');
    $semester = clean($_POST['semester'] ?? '');
    $year = clean($_POST['year'] ?? $_POST['academic_year'] ?? '');
    $class_section = clean($_POST['class_section'] ?? '');
    $student_name = clean($_POST['student_name'] ?? '');

    if (empty($project_name) || empty($project_type) || empty($semester) || empty($year) || empty($class_section) || empty($student_name)) {
        $_SESSION['btech_error'] = 'All fields are compulsory. Please fill every field completely.';
        $conn->close();
        header('Location: btech-projects-guided.php');
        exit;
    }

    $stmt = $conn->prepare('INSERT INTO btech_projects_guided (uid, project_name, project_type, semester, academic_year, class_section, student_name) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        $_SESSION['btech_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: btech-projects-guided.php');
        exit;
    }

    $stmt->bind_param('sssssss', $uid, $project_name, $project_type, $semester, $year, $class_section, $student_name);
    if ($stmt->execute()) {
        $_SESSION['btech_success'] = 'B.Tech project record added successfully.';
    } else {
        $_SESSION['btech_error'] = 'Failed to save project: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: btech-projects-guided.php');
    exit;
}

// 3. Edit
if ($action === 'edit_project') {
    $id = (int) ($_POST['id'] ?? 0);
    $project_name = clean($_POST['project_name'] ?? '');
    $project_type = clean($_POST['project_type'] ?? '');
    $semester = clean($_POST['semester'] ?? '');
    $year = clean($_POST['year'] ?? $_POST['academic_year'] ?? '');
    $class_section = clean($_POST['class_section'] ?? '');
    $student_name = clean($_POST['student_name'] ?? '');

    if ($id <= 0 || empty($project_name) || empty($project_type) || empty($semester) || empty($year) || empty($class_section) || empty($student_name)) {
        $_SESSION['btech_error'] = 'All fields are compulsory. Please fill every field completely.';
        $conn->close();
        header('Location: btech-projects-guided.php');
        exit;
    }

    $stmt = $conn->prepare('UPDATE btech_projects_guided SET project_name = ?, project_type = ?, semester = ?, academic_year = ?, class_section = ?, student_name = ? WHERE id = ? AND uid = ?');
    if (!$stmt) {
        $_SESSION['btech_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: btech-projects-guided.php');
        exit;
    }

    $stmt->bind_param('ssssssis', $project_name, $project_type, $semester, $year, $class_section, $student_name, $id, $uid);
    if ($stmt->execute()) {
        $_SESSION['btech_success'] = 'B.Tech project record updated successfully.';
    } else {
        $_SESSION['btech_error'] = 'Failed to update project: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: btech-projects-guided.php');
    exit;
}

$conn->close();
header('Location: btech-projects-guided.php');
exit;