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

// Handle delete requests (GET ?action=delete&id=123)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare('SELECT document_file FROM grants_fetched WHERE id = ? AND uid = ?');
        $stmt->bind_param('is', $id, $uid);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($res && !empty($res['document_file'])) {
            $filePath = __DIR__ . '/uploads/grants-fetched/' . $res['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM grants_fetched WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['grant_success'] = 'Grant record deleted successfully.';
        } else {
            $_SESSION['grant_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: grants-fetched.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: grants-fetched.php');
    exit;
}

// Required fields
$level = clean($_POST['level'] ?? '');
$faculty_name = clean($_POST['faculty_name'] ?? '');
$event_name = clean($_POST['event_name'] ?? '');
$duration = !empty($_POST['duration']) ? (int) $_POST['duration'] : 0;
$funding_agency = clean($_POST['funding_agency'] ?? '');

if (!$level || !$faculty_name || !$event_name || $duration <= 0 || !$funding_agency) {
    $_SESSION['grant_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: grants-fetched.php');
    exit;
}

// Compulsory document upload validation (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['grant_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: grants-fetched.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['grant_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: grants-fetched.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['grant_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: grants-fetched.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/grants-fetched/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_grant_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

$stmt = $conn->prepare(
    'INSERT INTO grants_fetched
     (uid, level, faculty_name, event_name, duration, funding_agency, document_file)
     VALUES (?,?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['grant_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: grants-fetched.php');
    exit;
}

$stmt->bind_param(
    'ssssiss',
    $uid,
    $level,
    $faculty_name,
    $event_name,
    $duration,
    $funding_agency,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['grant_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['grant_success'] = 'Grant record saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: grants-fetched.php');
exit;