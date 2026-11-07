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
        $fstmt = $conn->prepare('SELECT document_file FROM awards_honors WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['document_file'])) {
            $filePath = __DIR__ . '/uploads/awards/' . $fres['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM awards_honors WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['award_success'] = 'Award / Honor record deleted.';
        } else {
            $_SESSION['award_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: awards-honors.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: awards-honors.php');
    exit;
}

// Required fields
$award_name = clean($_POST['award_name'] ?? '');
$award_level = clean($_POST['award_level'] ?? 'National');
$awarding_agency = clean($_POST['awarding_agency'] ?? '');
$award_date = trim($_POST['award_date'] ?? '');

if (!$award_name || !$award_level || !$awarding_agency || !$award_date) {
    $_SESSION['award_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: awards-honors.php');
    exit;
}

// Optional fields
$description = clean($_POST['description'] ?? '');

// Compulsory file upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['award_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: awards-honors.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['award_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: awards-honors.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['award_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: awards-honors.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/awards/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_award_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

$sql = 'INSERT INTO awards_honors
     (uid, award_name, award_level, awarding_agency, award_date, description, document_file)
     VALUES (?,?,?,?,?,?,?)';

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['award_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: awards-honors.php');
    exit;
}

$stmt->bind_param(
    'sssssss',
    $uid,
    $award_name,
    $award_level,
    $awarding_agency,
    $award_date,
    $description,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['award_error'] = 'Could not save award details: ' . $stmt->error;
} else {
    $_SESSION['award_success'] = 'Award &amp; Honor details saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: awards-honors.php');
exit;