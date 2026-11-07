<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$uid = $user['uid'];
$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// 1. Handle delete requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $fstmt = $conn->prepare('SELECT project_file FROM research_projects WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['project_file'])) {
            $filePath = __DIR__ . '/uploads/research-projects/' . $fres['project_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM research_projects WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['project_success'] = 'Research project record deleted.';
        } else {
            $_SESSION['project_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: research-projects.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: research-projects.php');
    exit;
}

// 2. Required fields
$project_title = clean($_POST['project_title'] ?? '');
$sanctioned_date = trim($_POST['sanctioned_date'] ?? '');
$role = clean($_POST['role'] ?? 'Principal Investigator');
$status = clean($_POST['status'] ?? 'On Going');

if (!$project_title || !$sanctioned_date || !$role || !$status) {
    $_SESSION['project_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: research-projects.php');
    exit;
}

// 3. Optional fields
$team_members = clean($_POST['team_members'] ?? '');
$amount_sanctioned = !empty($_POST['amount_sanctioned']) ? (float) $_POST['amount_sanctioned'] : 0.00;
$duration = !empty($_POST['duration']) ? (int) $_POST['duration'] : null;
$funding_agency = clean($_POST['funding_agency'] ?? '');
$collaboration = clean($_POST['collaboration'] ?? '');

// 4. Compulsory file upload handling (PDF only, max 10MB)
if (empty($_FILES['project_file']['name']) || $_FILES['project_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['project_error'] = 'Uploading a project document (PDF) is mandatory.';
    $conn->close();
    header('Location: research-projects.php');
    exit;
}

$tmpPath = $_FILES['project_file']['tmp_name'];
$fileSize = $_FILES['project_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['project_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: research-projects.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['project_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: research-projects.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/research-projects/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$projectFile = $uid . '_research_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $projectFile);

// 5. Database Insert
$stmt = $conn->prepare(
    'INSERT INTO research_projects
     (uid, project_title, role, team_members, status, collaboration, sanctioned_date, amount_sanctioned, duration, funding_agency, project_file)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['project_error'] = 'Database table missing or error: ' . $conn->error;
    $conn->close();
    header('Location: research-projects.php');
    exit;
}

$stmt->bind_param(
    'sssssssdsis',
    $uid,
    $project_title,
    $role,
    $team_members,
    $status,
    $collaboration,
    $sanctioned_date,
    $amount_sanctioned,
    $duration,
    $funding_agency,
    $projectFile
);

if (!$stmt->execute()) {
    $_SESSION['project_error'] = 'Could not save research project: ' . $stmt->error;
} else {
    $_SESSION['project_success'] = 'Research project details saved successfully.';
}

$stmt->close();
$conn->close();
header('Location: research-projects.php');
exit;