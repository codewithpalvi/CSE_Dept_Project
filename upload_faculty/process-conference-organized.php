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
        $fstmt = $conn->prepare('SELECT document_file FROM programs_organized WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['document_file'])) {
            $filePath = __DIR__ . '/uploads/programs-organized/' . $fres['document_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM programs_organized WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['prog_success'] = 'Program record deleted successfully.';
        } else {
            $_SESSION['prog_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: conference-organized.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: conference-organized.php');
    exit;
}

// 2. Required fields
$program_title = clean($_POST['program_title'] ?? '');
$program_type = clean($_POST['program_type'] ?? '');
$level = clean($_POST['level'] ?? 'State');
$your_role = clean($_POST['your_role'] ?? '');
$start_date = trim($_POST['start_date'] ?? '');
$sponsored_by = clean($_POST['sponsored_by'] ?? '');

if (!$program_title || !$program_type || !$level || !$your_role || !$start_date || !$sponsored_by) {
    $_SESSION['prog_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: conference-organized.php');
    exit;
}

// 3. Optional fields
$duration_hours = !empty($_POST['duration_hours']) ? (int) $_POST['duration_hours'] : 0;
$duration_minutes = !empty($_POST['duration_minutes']) ? (int) $_POST['duration_minutes'] : 0;
$event_organizer = clean($_POST['event_organizer'] ?? '');
$collaboration = clean($_POST['collaboration'] ?? '');
$no_of_participants = !empty($_POST['no_of_participants']) ? (int) $_POST['no_of_participants'] : null;
$venue = clean($_POST['venue'] ?? '');
$end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;

// 4. Compulsory document upload (PDF only, max 10MB)
if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['prog_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: conference-organized.php');
    exit;
}

$tmpPath = $_FILES['document_file']['tmp_name'];
$fileSize = $_FILES['document_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['prog_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: conference-organized.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['prog_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: conference-organized.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/programs-organized/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$documentFile = $uid . '_prog_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $documentFile);

// 5. Database Insert
$stmt = $conn->prepare(
    'INSERT INTO programs_organized
     (uid, program_title, program_type, event_organizer, no_of_participants, venue, duration_hours, duration_minutes, level, collaboration, your_role, start_date, end_date, sponsored_by, document_file)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['prog_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: conference-organized.php');
    exit;
}

$stmt->bind_param(
    'ssssisiisssssss',
    $uid,
    $program_title,
    $program_type,
    $event_organizer,
    $no_of_participants,
    $venue,
    $duration_hours,
    $duration_minutes,
    $level,
    $collaboration,
    $your_role,
    $start_date,
    $end_date,
    $sponsored_by,
    $documentFile
);

if (!$stmt->execute()) {
    $_SESSION['prog_error'] = 'Could not save program record: ' . $stmt->error;
} else {
    $_SESSION['prog_success'] = 'Program details saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: conference-organized.php');
exit;