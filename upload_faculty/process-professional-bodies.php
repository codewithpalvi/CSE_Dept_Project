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
        $fstmt = $conn->prepare('SELECT document_file FROM professional_bodies WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['document_file'])) {
            $filePath = __DIR__ . '/uploads/professional-bodies/' . $fres['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM professional_bodies WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['body_success'] = 'Professional body record deleted.';
        } else {
            $_SESSION['body_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: professional-bodies.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: professional-bodies.php');
    exit;
}

// Required fields
$org_name = clean($_POST['org_name'] ?? '');
$membership_type = clean($_POST['membership_type'] ?? 'Life Time');
$membership_no = clean($_POST['membership_no'] ?? '');
$membership_date = trim($_POST['membership_date'] ?? '');

if (!$org_name || !$membership_type || !$membership_no || !$membership_date) {
    $_SESSION['body_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: professional-bodies.php');
    exit;
}

// Compulsory file upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['body_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: professional-bodies.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['body_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: professional-bodies.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['body_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: professional-bodies.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/professional-bodies/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_profbody_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

$stmt = $conn->prepare(
    'INSERT INTO professional_bodies
     (uid, org_name, membership_type, membership_no, membership_date, document_file)
     VALUES (?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['body_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: professional-bodies.php');
    exit;
}

$stmt->bind_param(
    'ssssss',
    $uid,
    $org_name,
    $membership_type,
    $membership_no,
    $membership_date,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['body_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['body_success'] = 'Professional body details saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: professional-bodies.php');
exit;