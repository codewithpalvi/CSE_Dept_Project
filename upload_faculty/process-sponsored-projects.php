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
        $fstmt = $conn->prepare('SELECT sanction_letter FROM sponsored_projects WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['sanction_letter'])) {
            $path = __DIR__ . '/uploads/sponsored-projects/' . $fres['sanction_letter'];
            if (file_exists($path)) {
                unlink($path);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM sponsored_projects WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['project_success'] = 'Project record deleted.';
        } else {
            $_SESSION['project_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: sponsored-projects.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sponsored-projects.php');
    exit;
}

// Required fields
$project_title = clean($_POST['project_title'] ?? '');
$year_sanction = !empty($_POST['year_sanction']) ? (int) $_POST['year_sanction'] : 0;
$principal_investigator = clean($_POST['principal_investigator'] ?? '');
$status = clean($_POST['status'] ?? '');
$duration = !empty($_POST['duration']) ? (int) $_POST['duration'] : 0;

if (!$project_title || !$year_sanction || !$principal_investigator || !$status || !$duration) {
    $_SESSION['project_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: sponsored-projects.php');
    exit;
}

// Compulsory document upload validation
if (empty($_FILES['sanction_letter']['name']) || $_FILES['sanction_letter']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['project_error'] = 'Uploading a sanction document (PDF) is mandatory.';
    $conn->close();
    header('Location: sponsored-projects.php');
    exit;
}

$tmpPath = $_FILES['sanction_letter']['tmp_name'];
$fileSize = $_FILES['sanction_letter']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['project_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: sponsored-projects.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['project_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: sponsored-projects.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/sponsored-projects/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$sanctionLetter = $uid . '_sponsored_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $sanctionLetter);

// Optional fields
$co_investigator = clean($_POST['co_investigator'] ?? '');
$amount = !empty($_POST['amount']) ? (float) $_POST['amount'] : 0.00;
$sponsoring_org = clean($_POST['sponsoring_org'] ?? '');
$collaborating_org = clean($_POST['collaborating_org'] ?? '');
$description = clean($_POST['description'] ?? '');

$sql = 'INSERT INTO sponsored_projects
     (uid, project_title, year_sanction, principal_investigator, co_investigator, amount,
      status, duration, sponsoring_org, collaborating_org, description, sanction_letter)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['project_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: sponsored-projects.php');
    exit;
}

$params = [
    $uid,
    $project_title,
    $year_sanction,
    $principal_investigator,
    $co_investigator,
    $amount,
    $status,
    $duration,
    $sponsoring_org,
    $collaborating_org,
    $description,
    $sanctionLetter
];

$types = str_repeat('s', count($params));
$stmt->bind_param($types, ...$params);

if (!$stmt->execute()) {
    $_SESSION['project_error'] = 'Could not save project: ' . $stmt->error;
} else {
    $_SESSION['project_success'] = 'Sponsored project saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: sponsored-projects.php');
exit;