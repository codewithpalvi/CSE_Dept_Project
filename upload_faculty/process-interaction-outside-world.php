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
        $stmt = $conn->prepare('SELECT document_file FROM interaction_outside_world WHERE id = ? AND uid = ?');
        $stmt->bind_param('is', $id, $uid);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($res && !empty($res['document_file'])) {
            $filePath = __DIR__ . '/uploads/interactions/' . $res['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM interaction_outside_world WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['interaction_success'] = 'Record deleted successfully.';
        } else {
            $_SESSION['interaction_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: interaction-outside-world.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: interaction-outside-world.php');
    exit;
}

// Required fields
$faculty_name = clean($_POST['faculty_name'] ?? '');
$interaction_type = clean($_POST['interaction_type'] ?? 'Journal');
$entity_name = clean($_POST['entity_name'] ?? '');
$year = !empty($_POST['year']) ? (int) $_POST['year'] : 0;

if (!$faculty_name || !$interaction_type || !$entity_name || !$year) {
    $_SESSION['interaction_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: interaction-outside-world.php');
    exit;
}

// Compulsory file upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['interaction_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: interaction-outside-world.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['interaction_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: interaction-outside-world.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['interaction_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: interaction-outside-world.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/interactions/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_interaction_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

$stmt = $conn->prepare(
    'INSERT INTO interaction_outside_world
     (uid, faculty_name, interaction_type, entity_name, year, document_file)
     VALUES (?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['interaction_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: interaction-outside-world.php');
    exit;
}

$stmt->bind_param(
    'ssssis',
    $uid,
    $faculty_name,
    $interaction_type,
    $entity_name,
    $year,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['interaction_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['interaction_success'] = 'Record saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: interaction-outside-world.php');
exit;