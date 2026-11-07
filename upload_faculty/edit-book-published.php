<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$uid = (string) $user['uid'];
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: book-published.php');
    exit;
}

$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// Fetch faculty users for Author dropdown
$facultyUsers = [];
$ustmt = $conn->prepare('SELECT uid, name FROM users ORDER BY name ASC');
if ($ustmt) {
    $ustmt->execute();
    $facultyUsers = $ustmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $ustmt->close();
}

// Handle Form Submission (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_title = clean($_POST['book_title'] ?? '');
    $published_year = !empty($_POST['published_year']) ? (int) $_POST['published_year'] : 0;
    $book_type = clean($_POST['book_type'] ?? 'Text Book');

    if (!$book_title || !$published_year || !$book_type) {
        $_SESSION['edit_error'] = 'Please fill in all required fields.';
    } else {
        $book_no = clean($_POST['book_no'] ?? '');
        $copyright_year = !empty($_POST['copyright_year']) ? (int) $_POST['copyright_year'] : null;
        $no_of_chapters = !empty($_POST['no_of_chapters']) ? (int) $_POST['no_of_chapters'] : null;
        $author = clean($_POST['author'] ?? '');
        $co_authors = clean($_POST['co_authors'] ?? '');
        $isbn = clean($_POST['isbn'] ?? '');
        $languages = clean($_POST['languages'] ?? '');
        $published_in = clean($_POST['published_in'] ?? '');
        $publisher = clean($_POST['publisher'] ?? '');

        // Optional PDF replacement on edit (Max 10MB)
        $docFile = null;
        if (!empty($_FILES['book_file']['name']) && $_FILES['book_file']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['book_file']['tmp_name'];
            $fileSize = $_FILES['book_file']['size'];
            $mimeType = mime_content_type($tmpPath);

            if ($fileSize <= 10 * 1024 * 1024 && $mimeType === 'application/pdf') {
                $uploadDir = __DIR__ . '/uploads/books-published/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $docFile = $uid . '_book_' . time() . '.pdf';
                move_uploaded_file($tmpPath, $uploadDir . $docFile);
            }
        }

        if ($docFile !== null) {
            $sql = 'UPDATE book_published SET 
                    book_title = ?, published_year = ?, book_no = ?, copyright_year = ?, 
                    no_of_chapters = ?, author = ?, co_authors = ?, book_type = ?, 
                    isbn = ?, languages = ?, published_in = ?, publisher = ?, 
                    book_file = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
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
                $docFile,
                $id,
                $uid
            ];
        } else {
            $sql = 'UPDATE book_published SET 
                    book_title = ?, published_year = ?, book_no = ?, copyright_year = ?, 
                    no_of_chapters = ?, author = ?, co_authors = ?, book_type = ?, 
                    isbn = ?, languages = ?, published_in = ?, publisher = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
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
                $id,
                $uid
            ];
        }

        $ustmt = $conn->prepare($sql);
        if ($ustmt) {
            $types = str_repeat('s', count($params));
            $ustmt->bind_param($types, ...$params);
            if ($ustmt->execute()) {
                $_SESSION['book_success'] = 'Book record updated successfully.';
                $ustmt->close();
                $conn->close();
                header('Location: book-published.php');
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
$stmt = $conn->prepare('SELECT * FROM book_published WHERE id = ? AND uid = ?');
$stmt->bind_param('is', $id, $uid);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$book) {
    header('Location: book-published.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book Published | CSE Faculty Portal</title>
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
            max-width: 950px;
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
            grid-template-columns: 170px 1fr;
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

        .doc-change-notice {
            display: none;
            font-size: 0.76rem;
            color: #166534;
            background: #dcfce7;
            border: 1px solid #86efac;
            padding: 4px 8px;
            border-radius: 4px;
            margin-top: 5px;
            font-weight: 500;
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
            <h2>Edit Book Published</h2>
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
                    <label>Book Title:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="book_title" value="<?= htmlspecialchars($book['book_title']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Type:&nbsp;<span class="required">*</span></label>
                    <select name="book_type" required>
                        <option value="Text Book" <?= ($book['book_type'] === 'Text Book') ? 'selected' : '' ?>>Text Book
                        </option>
                        <option value="Reference Book" <?= ($book['book_type'] === 'Reference Book') ? 'selected' : '' ?>
                            >Reference Book</option>
                        <option value="Monograph" <?= ($book['book_type'] === 'Monograph') ? 'selected' : '' ?>>Monograph
                        </option>
                        <option value="Edited Book" <?= ($book['book_type'] === 'Edited Book') ? 'selected' : '' ?>>Edited
                            Book</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Published Year:&nbsp;<span class="required">*</span></label>
                    <input type="number" name="published_year" min="1900" max="2099"
                        value="<?= htmlspecialchars($book['published_year']) ?>" required>
                </div>
                <div class="form-group">
                    <label>ISBN:</label>
                    <input type="text" name="isbn" value="<?= htmlspecialchars($book['isbn'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Book No.:</label>
                    <input type="text" name="book_no" value="<?= htmlspecialchars($book['book_no'] ?? '') ?>">
                </div>
                <div class="form-group align-top">
                    <label>Language(s):</label>
                    <textarea name="languages"><?= htmlspecialchars($book['languages'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Copyright Year:</label>
                    <input type="number" name="copyright_year" min="1900" max="2099"
                        value="<?= htmlspecialchars($book['copyright_year'] ?? '') ?>">
                </div>
                <div class="form-group align-top">
                    <label>Published in:</label>
                    <textarea name="published_in"><?= htmlspecialchars($book['published_in'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>No. of Chapters:</label>
                    <input type="number" min="1" name="no_of_chapters"
                        value="<?= htmlspecialchars($book['no_of_chapters'] ?? '') ?>">
                </div>
                <div class="form-group align-top">
                    <label>Publisher:</label>
                    <textarea name="publisher"><?= htmlspecialchars($book['publisher'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Author:</label>
                    <select name="author">
                        <option value="">Select User</option>
                        <?php foreach ($facultyUsers as $u): ?>
                            <option value="<?= htmlspecialchars($u['name']) ?>" <?= ($book['author'] === $u['name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Upload Document:&nbsp;<span class="required">*</span></label>
                    <div>
                        <input type="file" name="book_file" id="bookFileInput" accept="application/pdf"
                            <?= empty($book['book_file']) ? 'required' : '' ?>>
                        <span class="file-hint-text">Allowed format: PDF (Max size: 10MB)</span>

                        <div id="existingDocContainer">
                            <?php if (!empty($book['book_file'])): ?>
                                <small style="color: #64748b; margin-top: 4px; display: block;">
                                    Current: <a href="uploads/books-published/<?= urlencode($book['book_file']) ?>"
                                        target="_blank" style="color: #0284c7; font-weight: 600;">View PDF</a>
                                </small>
                            <?php else: ?>
                                <small style="color: #dc2626; margin-top: 4px; display: block; font-weight: 600;">
                                    &#9888; No document on file. PDF upload is required.
                                </small>
                            <?php endif; ?>
                        </div>

                        <div id="newDocNotice" class="doc-change-notice"></div>
                    </div>
                </div>

                <div class="form-group align-top">
                    <label>Co-author(s):</label>
                    <textarea name="co_authors"><?= htmlspecialchars($book['co_authors'] ?? '') ?></textarea>
                </div>
                <div></div>

            </div>

            <div class="actions-bar">
                <button type="submit" class="btn btn-save">&#128190; Update Book</button>
                <a href="book-published.php" class="btn btn-close">&#10006; Cancel</a>
            </div>
        </form>
    </div>

    <script>
        const fileInput = document.getElementById('bookFileInput');
        const changeNotice = document.getElementById('newDocNotice');
        const existingContainer = document.getElementById('existingDocContainer');

        fileInput.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                const newFileName = this.files[0].name;
                changeNotice.innerHTML = `&#10004; <strong>Selected for replacement:</strong> ${newFileName} <span style="cursor:pointer; color:#b91c1c; margin-left:8px; text-decoration:underline;" onclick="cancelFileChange()">Undo</span>`;
                changeNotice.style.display = 'block';
                if (existingContainer) {
                    existingContainer.style.opacity = '0.5';
                }
            } else {
                changeNotice.style.display = 'none';
                if (existingContainer) {
                    existingContainer.style.opacity = '1';
                }
            }
        });

        function cancelFileChange() {
            fileInput.value = '';
            changeNotice.style.display = 'none';
            if (existingContainer) {
                existingContainer.style.opacity = '1';
            }
        }
    </script>
</body>

</html>