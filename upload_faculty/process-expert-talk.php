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
        $stmt = $conn->prepare('SELECT document_file FROM expert_talks WHERE id = ? AND uid = ?');
        $stmt->bind_param('is', $id, $uid);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($res && !empty($res['document_file'])) {
            $filePath = __DIR__ . '/uploads/expert-talks/' . $res['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM expert_talks WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['talk_success'] = 'Expert talk record deleted successfully.';
        } else {
            $_SESSION['talk_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: expert-talk.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: expert-talk.php');
    exit;
}

// Required fields
$faculty_name = clean($_POST['faculty_name'] ?? '');
$event_name = clean($_POST['event_name'] ?? '');
$topic = clean($_POST['topic'] ?? '');
$start_date = trim($_POST['start_date'] ?? '');
$end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;
$organization = clean($_POST['organization'] ?? '');

// If start and end are identical, store end_date as NULL for clean single-date storage
if ($end_date !== null && $start_date === $end_date) {
    $end_date = null;
}

if (!$faculty_name || !$event_name || !$topic || !$start_date || !$organization) {
    $_SESSION['talk_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: expert-talk.php');
    exit;
}

// Compulsory document upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['talk_error'] = 'Uploading a proof document (PDF) is mandatory.';
    $conn->close();
    header('Location: expert-talk.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['talk_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: expert-talk.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['talk_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: expert-talk.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/expert-talks/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_talk_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

$stmt = $conn->prepare(
    'INSERT INTO expert_talks
     (uid, faculty_name, event_name, topic, start_date, end_date, talk_date, organization, document_file)
     VALUES (?,?,?,?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['talk_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: expert-talk.php');
    exit;
}

// talk_date retains the start_date for backwards compatibility
$stmt->bind_param(
    'sssssssss',
    $uid,
    $faculty_name,
    $event_name,
    $topic,
    $start_date,
    $end_date,
    $start_date,
    $organization,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['talk_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['talk_success'] = 'Expert talk record saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: expert-talk.php');
exit;