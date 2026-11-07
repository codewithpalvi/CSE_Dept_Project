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
        $fstmt = $conn->prepare('SELECT chapter_file FROM book_chapters WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['chapter_file'])) {
            $filePath = __DIR__ . '/uploads/book-chapters/' . $fres['chapter_file'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM book_chapters WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['chapter_success'] = 'Book chapter record deleted successfully.';
        } else {
            $_SESSION['chapter_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: book-chapter.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: book-chapter.php');
    exit;
}

// Required fields
$book_title = clean($_POST['book_title'] ?? '');
$chapter_title = clean($_POST['chapter_title'] ?? '');

if (!$book_title || !$chapter_title) {
    $_SESSION['chapter_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: book-chapter.php');
    exit;
}

// Compulsory file upload (PDF only, max 10MB)
if (empty($_FILES['chapter_file']['name']) || $_FILES['chapter_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['chapter_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: book-chapter.php');
    exit;
}

$tmpPath = $_FILES['chapter_file']['tmp_name'];
$fileSize = $_FILES['chapter_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['chapter_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: book-chapter.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['chapter_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: book-chapter.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/book-chapters/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$chapterFile = $uid . '_chapter_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $chapterFile);

// Optional fields
$authors = clean($_POST['authors'] ?? '');
$editor = clean($_POST['editor'] ?? '');
$isbn = clean($_POST['isbn'] ?? '');

$stmt = $conn->prepare(
    'INSERT INTO book_chapters
     (uid, book_title, chapter_title, authors, editor, isbn, chapter_file)
     VALUES (?,?,?,?,?,?,?)'
);

if (!$stmt) {
    $_SESSION['chapter_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: book-chapter.php');
    exit;
}

$stmt->bind_param(
    'sssssss',
    $uid,
    $book_title,
    $chapter_title,
    $authors,
    $editor,
    $isbn,
    $chapterFile
);

if (!$stmt->execute()) {
    $_SESSION['chapter_error'] = 'Could not save chapter record: ' . $stmt->error;
} else {
    $_SESSION['chapter_success'] = 'Book chapter saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: book-chapter.php');
exit;