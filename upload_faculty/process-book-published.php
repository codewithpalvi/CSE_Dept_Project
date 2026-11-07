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
        $fstmt = $conn->prepare('SELECT book_file FROM book_published WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['book_file'])) {
            $path = __DIR__ . '/uploads/books-published/' . $fres['book_file'];
            if (file_exists($path)) {
                unlink($path);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM book_published WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['book_success'] = 'Book record deleted successfully.';
        } else {
            $_SESSION['book_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: book-published.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: book-published.php');
    exit;
}

// Required fields
$book_title = clean($_POST['book_title'] ?? '');
$published_year = !empty($_POST['published_year']) ? (int) $_POST['published_year'] : 0;
$book_type = clean($_POST['book_type'] ?? 'Text Book');

if (!$book_title || !$published_year || !$book_type) {
    $_SESSION['book_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: book-published.php');
    exit;
}

// Compulsory file upload (PDF only, max 10MB)
if (empty($_FILES['book_file']['name']) || $_FILES['book_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['book_error'] = 'Uploading a supporting document (PDF) is mandatory.';
    $conn->close();
    header('Location: book-published.php');
    exit;
}

$tmpPath = $_FILES['book_file']['tmp_name'];
$fileSize = $_FILES['book_file']['size'];
$mimeType = mime_content_type($tmpPath);

if ($fileSize > 10 * 1024 * 1024) {
    $_SESSION['book_error'] = 'Document size exceeds maximum limit of 10MB.';
    $conn->close();
    header('Location: book-published.php');
    exit;
}

if ($mimeType !== 'application/pdf') {
    $_SESSION['book_error'] = 'Invalid document format. Only PDF files are allowed.';
    $conn->close();
    header('Location: book-published.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/books-published/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
$bookFile = $uid . '_book_' . time() . '.pdf';
move_uploaded_file($tmpPath, $uploadDir . $bookFile);

// Optional fields
$book_no = clean($_POST['book_no'] ?? '');
$copyright_year = !empty($_POST['copyright_year']) ? (int) $_POST['copyright_year'] : null;
$no_of_chapters = !empty($_POST['no_of_chapters']) ? (int) $_POST['no_of_chapters'] : null;
$author = clean($_POST['author'] ?? '');
$co_authors = clean($_POST['co_authors'] ?? '');
$isbn = clean($_POST['isbn'] ?? '');
$languages = clean($_POST['languages'] ?? '');
$published_in = clean($_POST['published_in'] ?? '');
$publisher = clean($_POST['publisher'] ?? '');

$sql = 'INSERT INTO book_published
     (uid, book_title, published_year, book_no, copyright_year, no_of_chapters, author, co_authors, book_type, isbn, languages, published_in, publisher, book_file)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)';

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['book_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: book-published.php');
    exit;
}

$params = [
    $uid,
    $book_title,
    $published_year,
    $book_no,
    $copyright_year,
    $no_of_chapters,
    $author,
    $co_authors,
    $book_type,
    $isbn,
    $languages,
    $published_in,
    $publisher,
    $bookFile
];

$types = str_repeat('s', count($params));
$stmt->bind_param($types, ...$params);

if (!$stmt->execute()) {
    $_SESSION['book_error'] = 'Could not save book record: ' . $stmt->error;
} else {
    $_SESSION['book_success'] = 'Book record saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: book-published.php');
exit;