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
        $fstmt = $conn->prepare('SELECT document_file FROM patent_innovation WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['document_file'])) {
            $filePath = __DIR__ . '/uploads/patents/' . $fres['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM patent_innovation WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['patent_success'] = 'Patent record deleted successfully.';
        } else {
            $_SESSION['patent_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: patent-innovation.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: patent-innovation.php');
    exit;
}

// Required fields
$title = clean($_POST['title'] ?? '');
$year = !empty($_POST['year']) ? (int) $_POST['year'] : 0;
$status = clean($_POST['status'] ?? 'Submitted');

if (!$title || !$year || !$status) {
    $_SESSION['patent_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: patent-innovation.php');
    exit;
}

// Optional fields
$patent_no = clean($_POST['patent_no'] ?? '');

// Compulsory file upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['patent_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: patent-innovation.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['patent_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: patent-innovation.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['patent_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: patent-innovation.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/patents/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_patent_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

$stmt = $conn->prepare(
    'INSERT INTO patent_innovation
     (uid, title, patent_no, year, status, document_file)
     VALUES (?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['patent_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: patent-innovation.php');
    exit;
}

$stmt->bind_param(
    'ssisss',
    $uid,
    $title,
    $patent_no,
    $year,
    $status,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['patent_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['patent_success'] = 'Patent record saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: patent-innovation.php');
exit;