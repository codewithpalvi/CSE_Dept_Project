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
        $fstmt = $conn->prepare('SELECT document_file FROM fellowship_scholarship WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['document_file'])) {
            $filePath = __DIR__ . '/uploads/fellowship-scholarship/' . $fres['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM fellowship_scholarship WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['fellowship_success'] = 'Record deleted successfully.';
        } else {
            $_SESSION['fellowship_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: fellowship-scholarship.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: fellowship-scholarship.php');
    exit;
}

// Required fields
$fellowship_for = clean($_POST['fellowship_for'] ?? '');
$type = clean($_POST['type'] ?? 'Fellowship');
$start_date = trim($_POST['start_date'] ?? '');

if (!$fellowship_for || !$type || !$start_date) {
    $_SESSION['fellowship_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: fellowship-scholarship.php');
    exit;
}

// Compulsory file upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['fellowship_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: fellowship-scholarship.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['fellowship_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: fellowship-scholarship.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['fellowship_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: fellowship-scholarship.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/fellowship-scholarship/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_fellowship_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

// Optional fields
$awarded_by = clean($_POST['awarded_by'] ?? '');
$end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;
$amount = !empty($_POST['amount']) ? (float) $_POST['amount'] : 0.00;

$stmt = $conn->prepare(
    'INSERT INTO fellowship_scholarship
     (uid, fellowship_for, awarded_by, start_date, end_date, amount, type, document_file)
     VALUES (?,?,?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['fellowship_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: fellowship-scholarship.php');
    exit;
}

$stmt->bind_param(
    'sssssdss',
    $uid,
    $fellowship_for,
    $awarded_by,
    $start_date,
    $end_date,
    $amount,
    $type,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['fellowship_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['fellowship_success'] = 'Fellowship / Scholarship saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: fellowship-scholarship.php');
exit;