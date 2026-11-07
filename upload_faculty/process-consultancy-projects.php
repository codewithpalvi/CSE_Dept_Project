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

// Handle delete requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $fstmt = $conn->prepare('SELECT sanction_letter FROM consultancy_projects WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['sanction_letter'])) {
            $path = __DIR__ . '/uploads/consultancy-projects/' . $fres['sanction_letter'];
            if (file_exists($path)) {
                unlink($path);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM consultancy_projects WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['project_success'] = 'Consultancy project record deleted.';
        } else {
            $_SESSION['project_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: consultancy-projects.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: consultancy-projects.php');
    exit;
}

// Required fields
$project_title = clean($_POST['project_title'] ?? '');
$project_type = clean($_POST['project_type'] ?? 'Consultancy');
$funding_agency = clean($_POST['funding_agency'] ?? 'Industry');
$duration = !empty($_POST['duration']) ? (int) $_POST['duration'] : 0;
$commencement_year = !empty($_POST['commencement_year']) ? (int) $_POST['commencement_year'] : 0;
$status = clean($_POST['status'] ?? '');
$amount = isset($_POST['amount']) && $_POST['amount'] !== '' ? (float) $_POST['amount'] : null;
$your_role = clean($_POST['your_role'] ?? '');

if (!$project_title || !$project_type || !$funding_agency || $duration <= 0 || !$commencement_year || !$status || $amount === null || !$your_role) {
    $_SESSION['project_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: consultancy-projects.php');
    exit;
}

// Optional fields
$client = clean($_POST['client'] ?? '');
$completion_year = !empty($_POST['completion_year']) ? (int) $_POST['completion_year'] : null;
$co_consultants = clean($_POST['co_consultants'] ?? '');

// Compulsory document upload (PDF only, max 10MB)
if (empty($_FILES['sanction_letter']['name']) || $_FILES['sanction_letter']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['project_error'] = 'Uploading a sanction document (PDF) is mandatory.';
    $conn->close();
    header('Location: consultancy-projects.php');
    exit;
}

$tmpPath = $_FILES['sanction_letter']['tmp_name'];
$fileSize = $_FILES['sanction_letter']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['project_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: consultancy-projects.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['project_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: consultancy-projects.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/consultancy-projects/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$sanctionLetter = $uid . '_consultancy_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $sanctionLetter);

$sql = 'INSERT INTO consultancy_projects
     (uid, project_title, project_type, funding_agency, duration, client, amount, commencement_year, completion_year, status, your_role, co_consultants, sanction_letter)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)';

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['project_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: consultancy-projects.php');
    exit;
}

$stmt->bind_param(
    'ssssisdiissss',
    $uid,
    $project_title,
    $project_type,
    $funding_agency,
    $duration,
    $client,
    $amount,
    $commencement_year,
    $completion_year,
    $status,
    $your_role,
    $co_consultants,
    $sanctionLetter
);

if (!$stmt->execute()) {
    $_SESSION['project_error'] = 'Could not save project: ' . $stmt->error;
} else {
    $_SESSION['project_success'] = 'Consultancy / Testing project saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: consultancy-projects.php');
exit;