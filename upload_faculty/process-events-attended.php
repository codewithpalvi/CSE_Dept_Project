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
        $fstmt = $conn->prepare('SELECT document_file FROM programs_attended WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['document_file'])) {
            $filePath = __DIR__ . '/uploads/programs-attended/' . $fres['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM programs_attended WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['attended_success'] = 'Record deleted successfully.';
        } else {
            $_SESSION['attended_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: events-attended.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: events-attended.php');
    exit;
}

// 2. Required fields
$program_title = clean($_POST['program_title'] ?? '');
$level = clean($_POST['level'] ?? 'State');
$program_type = clean($_POST['program_type'] ?? '');
$your_role = clean($_POST['your_role'] ?? '');
$invited_deputed = clean($_POST['invited_deputed'] ?? 'Invited');
$start_date = trim($_POST['start_date'] ?? '');

if (!$program_title || !$level || !$program_type || !$your_role || !$invited_deputed || !$start_date) {
    $_SESSION['attended_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: events-attended.php');
    exit;
}

// 3. Optional fields
$event_organizer = clean($_POST['event_organizer'] ?? '');
$venue = clean($_POST['venue'] ?? '');
$end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;

// 4. Compulsory document upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['attended_error'] = 'Uploading a supporting certificate/document (PDF) is mandatory.';
    $conn->close();
    header('Location: events-attended.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['attended_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: events-attended.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['attended_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: events-attended.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/programs-attended/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_attended_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

// 5. Database Insert
$stmt = $conn->prepare(
    'INSERT INTO programs_attended
     (uid, program_title, program_type, event_organizer, venue, level, your_role, invited_deputed, start_date, end_date, document_file)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['attended_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: events-attended.php');
    exit;
}

$stmt->bind_param(
    'sssssssssss',
    $uid,
    $program_title,
    $program_type,
    $event_organizer,
    $venue,
    $level,
    $your_role,
    $invited_deputed,
    $start_date,
    $end_date,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['attended_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['attended_success'] = 'Program details saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: events-attended.php');
exit;