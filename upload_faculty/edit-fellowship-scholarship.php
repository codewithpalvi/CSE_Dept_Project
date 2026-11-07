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
    header('Location: fellowship-scholarship.php');
    exit;
}

$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// Handle Form Submission (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fellowship_for = clean($_POST['fellowship_for'] ?? '');
    $type = clean($_POST['type'] ?? 'Fellowship');
    $start_date = trim($_POST['start_date'] ?? '');

    if (!$fellowship_for || !$type || !$start_date) {
        $_SESSION['edit_error'] = 'Please fill in all required fields.';
    } else {
        $awarded_by = clean($_POST['awarded_by'] ?? '');
        $end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;
        $amount = !empty($_POST['amount']) ? (float) $_POST['amount'] : 0.00;

        // Optional PDF replacement on edit (Max 10MB)
        $docFile = null;
        if (!empty($_FILES['document_file']['name']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['document_file']['tmp_name'];
            $fileSize = $_FILES['document_file']['size'];
            $mimeType = mime_content_type($tmpPath);

            if ($fileSize <= 10 * 1024 * 1024 && $mimeType === 'application/pdf') {
                $uploadDir = __DIR__ . '/uploads/fellowship-scholarship/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $docFile = $uid . '_fellowship_' . time() . '.pdf';
                move_uploaded_file($tmpPath, $uploadDir . $docFile);
            }
        }

        if ($docFile !== null) {
            $sql = 'UPDATE fellowship_scholarship SET 
                    fellowship_for = ?, awarded_by = ?, start_date = ?, end_date = ?, 
                    amount = ?, type = ?, document_file = ? 
                    WHERE id = ? AND uid = ?';
            $ustmt = $conn->prepare($sql);
            if ($ustmt) {
                $ustmt->bind_param('ssssdssis', $fellowship_for, $awarded_by, $start_date, $end_date, $amount, $type, $docFile, $id, $uid);
            }
        } else {
            $sql = 'UPDATE fellowship_scholarship SET 
                    fellowship_for = ?, awarded_by = ?, start_date = ?, end_date = ?, 
                    amount = ?, type = ? 
                    WHERE id = ? AND uid = ?';
            $ustmt = $conn->prepare($sql);
            if ($ustmt) {
                $ustmt->bind_param('ssssdsis', $fellowship_for, $awarded_by, $start_date, $end_date, $amount, $type, $id, $uid);
            }
        }

        if (isset($ustmt) && $ustmt) {
            if ($ustmt->execute()) {
                $_SESSION['fellowship_success'] = 'Record updated successfully.';
                $ustmt->close();
                $conn->close();
                header('Location: fellowship-scholarship.php');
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
$stmt = $conn->prepare('SELECT * FROM fellowship_scholarship WHERE id = ? AND uid = ?');
$stmt->bind_param('is', $id, $uid);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$record) {
    header('Location: fellowship-scholarship.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Fellowship / Scholarship | CSE Faculty Portal</title>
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

        .file-hint-text {
            font-size: 0.74rem;
            color: #64748b;
            margin-top: 4px;
            display: block;
        }

        .edit-form input[type="text"],
        .edit-form input[type="number"],
        .edit-form input[type="date"],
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

        .date-picker-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .custom-date-box {
            position: relative;
            flex: 1;
            display: flex;
            align-items: center;
        }

        .custom-date-box input {
            width: 100%;
            padding-right: 32px !important;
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
            <h2>Edit Fellowship / Scholarship</h2>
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
                    <label>Fellowship / Scholarship for:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="fellowship_for" value="<?= htmlspecialchars($record['fellowship_for']) ?>"
                        required>
                </div>
                <div class="form-group">
                    <label>Type:&nbsp;<span class="required">*</span></label>
                    <select name="type" required>
                        <option value="Fellowship" <?= ($record['type'] === 'Fellowship') ? 'selected' : '' ?>>Fellowship
                        </option>
                        <option value="Scholarship" <?= ($record['type'] === 'Scholarship') ? 'selected' : '' ?>
                            >Scholarship</option>
                    </select>
                </div>

                <div class="form-group align-top">
                    <label>Awarded by:</label>
                    <textarea name="awarded_by"><?= htmlspecialchars($record['awarded_by'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Amount (in &#8377; ):</label>
                    <input type="number" step="0.01" name="amount"
                        value="<?= htmlspecialchars($record['amount'] ?? '0.00') ?>">
                </div>

                <div class="form-group">
                    <label>Date:&nbsp;<span class="required">*</span></label>
                    <div class="date-picker-wrapper">
                        <div class="custom-date-box">
                            <input type="date" name="start_date" value="<?= htmlspecialchars($record['start_date']) ?>"
                                required>
                        </div>
                        <div class="custom-date-box">
                            <input type="date" name="end_date"
                                value="<?= htmlspecialchars($record['end_date'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- Mandatory Upload Field with Live Notice -->
                <div class="form-group">
                    <label>Upload Document:&nbsp;<span class="required">*</span></label>
                    <div>
                        <input type="file" name="document_file" id="fellowshipFileInput" accept="application/pdf"
                            <?= empty($record['document_file']) ? 'required' : '' ?>>
                        <span class="file-hint-text">Allowed format: PDF (Max size: 10MB)</span>

                        <div id="existingDocContainer">
                            <?php if (!empty($record['document_file'])): ?>
                                <small style="color: #64748b; margin-top: 4px; display: block;">
                                    Current: <a
                                        href="uploads/fellowship-scholarship/<?= urlencode($record['document_file']) ?>"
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

            </div>

            <div class="actions-bar">
                <button type="submit" class="btn btn-save">&#128190; Update Record</button>
                <a href="fellowship-scholarship.php" class="btn btn-close">&#10006; Cancel</a>
            </div>
        </form>
    </div>

    <!-- Live Document Change Handler -->
    <script>
        const fileInput = document.getElementById('fellowshipFileInput');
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