<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$uid = $user['uid'];
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: research-publication.php');
    exit;
}

$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// Handle Form Submission (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paper_title = clean($_POST['paper_title'] ?? '');
    $pub_type = clean($_POST['pub_type'] ?? 'Journal');
    $journal_title = clean($_POST['journal_title'] ?? '');
    $level_status = clean($_POST['level_status'] ?? 'State');
    $status = clean($_POST['status'] ?? 'Communicated');

    if (!$paper_title || !$pub_type || !$journal_title || !$level_status || !$status) {
        $_SESSION['edit_error'] = 'Please fill in all required fields.';
    } else {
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

        // Optional PDF upload (Max 10MB)
        $docFile = null;
        if (!empty($_FILES['document_file']['name']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['document_file']['tmp_name'];
            $fileSize = $_FILES['document_file']['size'];
            $mimeType = mime_content_type($tmpPath);

            if ($fileSize <= 10 * 1024 * 1024 && $mimeType === 'application/pdf') {
                $uploadDir = __DIR__ . '/uploads/research-publications/';
                if (!is_dir($uploadDir))
                    mkdir($uploadDir, 0755, true);
                $docFile = $uid . '_pub_' . time() . '.pdf';
                move_uploaded_file($tmpPath, $uploadDir . $docFile);
            }
        }

        if ($docFile) {
            $sql = 'UPDATE research_publications SET 
                    paper_title = ?, pub_type = ?, journal_title = ?, level_status = ?, authors = ?, 
                    issn_isbn = ?, page_no = ?, published_url = ?, h_index = ?, index_terms = ?, 
                    i10_index = ?, volume_no = ?, scopus_sci = ?, issue_no = ?, snip = ?, 
                    doi = ?, sjr_index = ?, publication_year = ?, status = ?, impact_factor = ?, 
                    publisher = ?, conference_name = ?, awards_won = ?, event_organizer = ?, 
                    institutional_affiliation = ?, document_file = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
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
                $docFile,
                $id,
                $uid
            ];
        } else {
            $sql = 'UPDATE research_publications SET 
                    paper_title = ?, pub_type = ?, journal_title = ?, level_status = ?, authors = ?, 
                    issn_isbn = ?, page_no = ?, published_url = ?, h_index = ?, index_terms = ?, 
                    i10_index = ?, volume_no = ?, scopus_sci = ?, issue_no = ?, snip = ?, 
                    doi = ?, sjr_index = ?, publication_year = ?, status = ?, impact_factor = ?, 
                    publisher = ?, conference_name = ?, awards_won = ?, event_organizer = ?, 
                    institutional_affiliation = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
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
                $id,
                $uid
            ];
        }

        $ustmt = $conn->prepare($sql);
        if ($ustmt) {
            $types = str_repeat('s', count($params));
            $ustmt->bind_param($types, ...$params);
            if ($ustmt->execute()) {
                $_SESSION['pub_success'] = 'Publication record updated successfully.';
                $ustmt->close();
                $conn->close();
                header('Location: research-publication.php');
                exit;
            } else {
                $_SESSION['edit_error'] = 'Update failed: ' . $ustmt->error;
            }
            $ustmt->close();
        } else {
            $_SESSION['edit_error'] = 'Database error: ' . $conn->error;
        }
    }
}

// Fetch record
$stmt = $conn->prepare('SELECT * FROM research_publications WHERE id = ? AND uid = ?');
$stmt->bind_param('is', $id, $uid);
$stmt->execute();
$pub = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$pub) {
    header('Location: research-publication.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Research Publication | CSE Faculty Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .form-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: 0 4px 14px rgba(19, 42, 76, 0.06);
            overflow: hidden;
            max-width: 1000px;
            margin: 25px auto;
        }

        .form-card-header {
            background: var(--navy-dark);
            color: var(--white);
            padding: 16px 24px;
            border-bottom: 3px solid var(--gold);
        }

        .form-card-header h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.05rem;
            font-weight: 600;
        }

        form.edit-form {
            padding: 24px;
        }

        .fields-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 40px;
            margin-bottom: 20px;
        }

        .form-group {
            display: grid;
            grid-template-columns: 190px 1fr;
            align-items: center;
            gap: 12px;
        }

        .form-group.align-top {
            align-items: start;
        }

        .form-group label {
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--navy-dark);
            line-height: 1.3;
        }

        .required {
            color: var(--error);
            font-weight: 700;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--navy-dark);
        }

        .checkbox-group input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--navy);
            cursor: pointer;
        }

        .file-hint-text {
            font-size: 0.74rem;
            color: #64748b;
            margin-top: 4px;
            display: block;
        }

        .edit-form input[type="text"],
        .edit-form input[type="number"],
        .edit-form input[type="file"],
        .edit-form select,
        .edit-form textarea {
            width: 100%;
            padding: 8px 11px;
            font-size: 0.84rem;
            font-family: inherit;
            color: var(--ink);
            background: var(--white);
            border: 1.5px solid var(--border);
            border-radius: 6px;
            outline: none;
            box-sizing: border-box;
        }

        .edit-form textarea {
            resize: vertical;
            min-height: 48px;
        }

        .actions-bar {
            margin-top: 10px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn {
            padding: 8px 20px;
            font-size: 0.85rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            border-radius: 5px;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .btn-save {
            background: #0284c7;
            color: #ffffff;
        }

        .btn-close {
            background: #64748b;
            color: #ffffff;
        }

        @media (max-width: 900px) {
            .fields-grid {
                grid-template-columns: 1fr;
            }

            .form-group {
                grid-template-columns: 1fr;
                gap: 4px;
            }
        }
    </style>
</head>

<body>
    <div class="form-card">
        <div class="form-card-header">
            <h2>Edit Research Publication</h2>
        </div>

        <?php if (!empty($_SESSION['edit_error'])): ?>
            <div style="padding: 12px 24px; background: #fee2e2; color: #991b1b; font-size: 0.85rem;">
                <?= htmlspecialchars($_SESSION['edit_error']) ?>
            </div>
            <?php unset($_SESSION['edit_error']); ?>
        <?php endif; ?>

        <form class="edit-form" method="POST" enctype="multipart/form-data">
            <div class="fields-grid">

                <div class="form-group">
                    <label>Title of Paper:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="paper_title" value="<?= htmlspecialchars($pub['paper_title']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Type:&nbsp;<span class="required">*</span></label>
                    <select name="pub_type" required>
                        <option value="Journal" <?= ($pub['pub_type'] === 'Journal') ? 'selected' : '' ?>>Journal</option>
                        <option value="Conference" <?= ($pub['pub_type'] === 'Conference') ? 'selected' : '' ?>>Conference
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Publication/Journal Title:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="journal_title" value="<?= htmlspecialchars($pub['journal_title']) ?>"
                        required>
                </div>
                <div class="form-group">
                    <label>Level / Status:&nbsp;<span class="required">*</span></label>
                    <select name="level_status" required>
                        <option value="State" <?= ($pub['level_status'] === 'State') ? 'selected' : '' ?>>State</option>
                        <option value="National" <?= ($pub['level_status'] === 'National') ? 'selected' : '' ?>>National
                        </option>
                        <option value="International" <?= ($pub['level_status'] === 'International') ? 'selected' : '' ?>
                            >International</option>
                        <option value="University / Institute" <?= ($pub['level_status'] === 'University / Institute') ? 'selected' : '' ?>>University / Institute</option>
                    </select>
                </div>

                <div class="form-group align-top">
                    <label>Author(s):</label>
                    <textarea name="authors"><?= htmlspecialchars($pub['authors'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>ISSN / ISBN:</label>
                    <input type="text" name="issn_isbn" value="<?= htmlspecialchars($pub['issn_isbn'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Page No.:</label>
                    <input type="text" name="page_no" value="<?= htmlspecialchars($pub['page_no'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Published URL:</label>
                    <input type="text" name="published_url"
                        value="<?= htmlspecialchars($pub['published_url'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>h-Index:</label>
                    <input type="text" name="h_index" value="<?= htmlspecialchars($pub['h_index'] ?? '') ?>">
                </div>
                <div class="form-group align-top">
                    <label>Index Term(s):</label>
                    <textarea name="index_terms"><?= htmlspecialchars($pub['index_terms'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>i10-Index:</label>
                    <input type="text" name="i10_index" value="<?= htmlspecialchars($pub['i10_index'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Volume No.:</label>
                    <input type="text" name="volume_no" value="<?= htmlspecialchars($pub['volume_no'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Scopus / SCI / Peer Reviewed:</label>
                    <input type="text" name="scopus_sci" value="<?= htmlspecialchars($pub['scopus_sci'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Issue No.:</label>
                    <input type="text" name="issue_no" value="<?= htmlspecialchars($pub['issue_no'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>SNIP:</label>
                    <input type="text" name="snip" value="<?= htmlspecialchars($pub['snip'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Digital Object Identifier (DOI):</label>
                    <input type="text" name="doi" value="<?= htmlspecialchars($pub['doi'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>SJR Index:</label>
                    <input type="text" name="sjr_index" value="<?= htmlspecialchars($pub['sjr_index'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Publication Year:</label>
                    <input type="number" min="1900" max="2099" name="publication_year"
                        value="<?= htmlspecialchars($pub['publication_year'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Status:&nbsp;<span class="required">*</span></label>
                    <select name="status" required>
                        <option value="Communicated" <?= ($pub['status'] === 'Communicated') ? 'selected' : '' ?>
                            >Communicated</option>
                        <option value="Accepted" <?= ($pub['status'] === 'Accepted') ? 'selected' : '' ?>>Accepted
                        </option>
                        <option value="Published" <?= ($pub['status'] === 'Published') ? 'selected' : '' ?>>Published
                        </option>
                    </select>
                </div>
                <div class="form-group align-top">
                    <label>Impact Factor:</label>
                    <textarea name="impact_factor"><?= htmlspecialchars($pub['impact_factor'] ?? '') ?></textarea>
                </div>

                <div class="form-group align-top">
                    <label>Publisher:</label>
                    <textarea name="publisher"><?= htmlspecialchars($pub['publisher'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Name of the Conference:</label>
                    <input type="text" name="conference_name"
                        value="<?= htmlspecialchars($pub['conference_name'] ?? '') ?>">
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="awards_won" id="awards_won" value="1" <?= !empty($pub['awards_won']) ? 'checked' : '' ?>>
                    <label for="awards_won">Any awards it has won:</label>
                </div>
                <div class="form-group">
                    <label>Name of the Event Organizer:</label>
                    <input type="text" name="event_organizer"
                        value="<?= htmlspecialchars($pub['event_organizer'] ?? '') ?>">
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="institutional_affiliation" id="institutional_affiliation" value="1"
                        <?= !empty($pub['institutional_affiliation']) ? 'checked' : '' ?>>
                    <label for="institutional_affiliation">Institutional affiliation (If yes, check):</label>
                </div>
                <div class="form-group">
                    <label>Upload Document:</label>
                    <div>
                        <input type="file" name="document_file" accept="application/pdf">
                        <span class="file-hint-text">Allowed format: PDF (Max size: 10MB)</span>
                        <?php if (!empty($pub['document_file'])): ?>
                            <small style="color: #64748b; margin-top: 4px; display: block;">
                                Current: <a href="uploads/research-publications/<?= urlencode($pub['document_file']) ?>"
                                    target="_blank" style="color: #0284c7;">View PDF</a>
                            </small>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <div class="actions-bar">
                <button type="submit" class="btn btn-save">&#128190; Update Publication</button>
                <a href="research-publication.php" class="btn btn-close">&#10006; Cancel</a>
            </div>
        </form>
    </div>
</body>

</html>