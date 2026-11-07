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
        $stmt = $conn->prepare('DELETE FROM phd_projects_guided WHERE id = ? AND uid = ?');
        if ($stmt) {
            $stmt->bind_param('is', $id, $uid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['phd_success'] = 'Project record deleted successfully.';
        } else {
            $_SESSION['phd_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: phd-projects-guided.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: phd-projects-guided.php');
    exit;
}

$action = $_POST['form_action'] ?? '';

// 2. Add
if ($action === 'add_project') {
    $project_name = clean($_POST['project_name'] ?? '');
    $research_title = clean($_POST['research_title'] ?? '');
    $semester = clean($_POST['semester'] ?? '');
    $year = clean($_POST['year'] ?? $_POST['academic_year'] ?? '');
    $university = clean($_POST['university'] ?? '');
    $class_section = clean($_POST['class_section'] ?? '');
    $student_name = clean($_POST['student_name'] ?? '');
    $co_supervisor = clean($_POST['co_supervisor'] ?? '');

    if (empty($project_name) || empty($research_title) || empty($semester) || empty($year) || empty($university) || empty($class_section) || empty($student_name)) {
        $_SESSION['phd_error'] = 'All compulsory fields must be filled.';
        $conn->close();
        header('Location: phd-projects-guided.php');
        exit;
    }

    $stmt = $conn->prepare('INSERT INTO phd_projects_guided (uid, project_name, research_title, semester, academic_year, university, class_section, student_name, co_supervisor) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        $_SESSION['phd_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: phd-projects-guided.php');
        exit;
    }

    $stmt->bind_param('sssssssss', $uid, $project_name, $research_title, $semester, $year, $university, $class_section, $student_name, $co_supervisor);
    if ($stmt->execute()) {
        $_SESSION['phd_success'] = 'Ph.D project record added successfully.';
    } else {
        $_SESSION['phd_error'] = 'Failed to save project: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: phd-projects-guided.php');
    exit;
}

// 3. Edit
if ($action === 'edit_project') {
    $id = (int) ($_POST['id'] ?? 0);
    $project_name = clean($_POST['project_name'] ?? '');
    $research_title = clean($_POST['research_title'] ?? '');
    $semester = clean($_POST['semester'] ?? '');
    $year = clean($_POST['year'] ?? $_POST['academic_year'] ?? '');
    $university = clean($_POST['university'] ?? '');
    $class_section = clean($_POST['class_section'] ?? '');
    $student_name = clean($_POST['student_name'] ?? '');
    $co_supervisor = clean($_POST['co_supervisor'] ?? '');

    if ($id <= 0 || empty($project_name) || empty($research_title) || empty($semester) || empty($year) || empty($university) || empty($class_section) || empty($student_name)) {
        $_SESSION['phd_error'] = 'All compulsory fields must be filled.';
        $conn->close();
        header('Location: phd-projects-guided.php');
        exit;
    }

    $stmt = $conn->prepare('UPDATE phd_projects_guided SET project_name = ?, research_title = ?, semester = ?, academic_year = ?, university = ?, class_section = ?, student_name = ?, co_supervisor = ? WHERE id = ? AND uid = ?');
    if (!$stmt) {
        $_SESSION['phd_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: phd-projects-guided.php');
        exit;
    }

    $stmt->bind_param('ssssssssis', $project_name, $research_title, $semester, $year, $university, $class_section, $student_name, $co_supervisor, $id, $uid);
    if ($stmt->execute()) {
        $_SESSION['phd_success'] = 'Ph.D project record updated successfully.';
    } else {
        $_SESSION['phd_error'] = 'Failed to update project: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();
    header('Location: phd-projects-guided.php');
    exit;
}

$conn->close();
header('Location: phd-projects-guided.php');
exit;