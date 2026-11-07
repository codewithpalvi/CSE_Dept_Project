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
        $dstmt = $conn->prepare('DELETE FROM research_publications WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['pub_success'] = 'Publication record deleted.';
        } else {
            $_SESSION['pub_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: research-publication.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: research-publication.php');
    exit;
}

// Required fields
$paper_title = clean($_POST['paper_title'] ?? '');
$pub_type = clean($_POST['pub_type'] ?? 'Journal');
$journal_title = clean($_POST['journal_title'] ?? '');
$level_status = clean($_POST['level_status'] ?? 'State');
$status = clean($_POST['status'] ?? 'Communicated');

if (!$paper_title || !$pub_type || !$journal_title || !$level_status || !$status) {
    $_SESSION['pub_error'] = 'Please fill in all required fields correctly.';
    $conn->close();
    header('Location: research-publication.php');
    exit;
}

// Optional fields
$authors = clean($_POST['authors'] ?? '');
$issn_isbn = clean($_POST['issn_isbn'] ?? '');
$page_no = clean($_POST['page_no'] ?? '');
$published_url = clean($_POST['published_url'] ?? '');
$h_index = clean($_POST['h_index'] ?? '');
$index_terms = clean($_POST['index_terms'] ?? '');
$i10_index = clean($_POST['i10_index'] ?? '');
$volume_no = clean($_POST['volume_no'] ?? '');
$scopus_sci = clean($_POST['scopus_sci'] ?? '');
$issue_no = clean($_POST['issue_no'] ?? '');
$snip = clean($_POST['snip'] ?? '');
$doi = clean($_POST['doi'] ?? '');
$sjr_index = clean($_POST['sjr_index'] ?? '');
$publication_year = !empty($_POST['publication_year']) ? (int) $_POST['publication_year'] : null;
$impact_factor = clean($_POST['impact_factor'] ?? '');
$publisher = clean($_POST['publisher'] ?? '');
$conference_name = clean($_POST['conference_name'] ?? '');
$awards_won = isset($_POST['awards_won']) ? 1 : 0;
$event_organizer = clean($_POST['event_organizer'] ?? '');
$institutional_affiliation = isset($_POST['institutional_affiliation']) ? 1 : 0;

// Optional file upload (PDF only, max 10MB)
$documentFile = null;
if (!empty($_FILES['document_file']['name']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
    $tmpPath = $_FILES['document_file']['tmp_name'];
    $fileSize = $_FILES['document_file']['size'];
    $mimeType = mime_content_type($tmpPath);

    if ($fileSize > 10 * 1024 * 1024) {
        $_SESSION['pub_error'] = 'Document size exceeds maximum limit of 10MB.';
        $conn->close();
        header('Location: research-publication.php');
        exit;
    }

    if ($mimeType !== 'application/pdf') {
        $_SESSION['pub_error'] = 'Invalid document format. Only PDF files are allowed.';
        $conn->close();
        header('Location: research-publication.php');
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/research-publications/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $documentFile = $uid . '_pub_' . time() . '.pdf';
    move_uploaded_file($tmpPath, $uploadDir . $documentFile);
}

$sql = 'INSERT INTO research_publications
     (uid, paper_title, pub_type, journal_title, level_status, authors, issn_isbn, page_no, published_url, h_index, index_terms, i10_index, volume_no, scopus_sci, issue_no, snip, doi, sjr_index, publication_year, status, impact_factor, publisher, conference_name, awards_won, event_organizer, institutional_affiliation, document_file)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['pub_error'] = 'Database error: ' . $conn->error;
    $conn->close();
    header('Location: research-publication.php');
    exit;
}

$params = [
    $uid,
    $paper_title,
    $pub_type,
    $journal_title,
    $level_status,
    $authors,
    $issn_isbn,
    $page_no,
    $published_url,
    $h_index,
    $index_terms,
    $i10_index,
    $volume_no,
    $scopus_sci,
    $issue_no,
    $snip,
    $doi,
    $sjr_index,
    $publication_year,
    $status,
    $impact_factor,
    $publisher,
    $conference_name,
    $awards_won,
    $event_organizer,
    $institutional_affiliation,
    $documentFile
];

$types = str_repeat('s', count($params));
$stmt->bind_param($types, ...$params);

if (!$stmt->execute()) {
    $_SESSION['pub_error'] = 'Could not save record: ' . $stmt->error;
} else {
    $_SESSION['pub_success'] = 'Research publication saved successfully.';
}

$stmt->close();
$conn->close();

header('Location: research-publication.php');
exit;