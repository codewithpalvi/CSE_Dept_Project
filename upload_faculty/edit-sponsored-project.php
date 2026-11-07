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
    header('Location: sponsored-projects.php');
    exit;
}

$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// Handle Form Submission (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_title = clean($_POST['project_title'] ?? '');
    $year_sanction = !empty($_POST['year_sanction']) ? (int) $_POST['year_sanction'] : 0;
    $principal_investigator = clean($_POST['principal_investigator'] ?? '');
    $status = clean($_POST['status'] ?? '');
    $duration = !empty($_POST['duration']) ? (int) $_POST['duration'] : 0;

    if (!$project_title || !$year_sanction || !$principal_investigator || !$status || !$duration) {
        $_SESSION['edit_error'] = 'Please fill in all required fields.';
    } else {
        $co_investigator = clean($_POST['co_investigator'] ?? '');
        $amount = !empty($_POST['amount']) ? (float) $_POST['amount'] : 0.00;
        $sponsoring_org = clean($_POST['sponsoring_org'] ?? '');
        $collaborating_org = clean($_POST['collaborating_org'] ?? '');
        $description = clean($_POST['description'] ?? '');

        // Optional PDF replacement during edit
        $sanctionLetter = null;
        if (!empty($_FILES['sanction_letter']['name']) && $_FILES['sanction_letter']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['sanction_letter']['tmp_name'];
            $fileSize = $_FILES['sanction_letter']['size'];
            $mimeType = mime_content_type($tmpPath);

            if ($fileSize <= 10 * 1024 * 1024 && $mimeType === 'application/pdf') {
                $uploadDir = __DIR__ . '/uploads/sponsored-projects/';
                if (!is_dir($uploadDir))
                    mkdir($uploadDir, 0755, true);
                $sanctionLetter = $uid . '_sponsored_' . time() . '.pdf';
                move_uploaded_file($tmpPath, $uploadDir . $sanctionLetter);
            }
        }

        if ($sanctionLetter !== null) {
            $sql = 'UPDATE sponsored_projects SET 
                    project_title = ?, year_sanction = ?, principal_investigator = ?, 
                    co_investigator = ?, amount = ?, status = ?, duration = ?, 
                    sponsoring_org = ?, collaborating_org = ?, description = ?, 
                    sanction_letter = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
                $project_title,
                $year_sanction,
                $principal_investigator,
                $co_investigator,
                $amount,
                $status,
                $duration,
                $sponsoring_org,
                $collaborating_org,
                $description,
                $sanctionLetter,
                $id,
                $uid
            ];
        } else {
            $sql = 'UPDATE sponsored_projects SET 
                    project_title = ?, year_sanction = ?, principal_investigator = ?, 
                    co_investigator = ?, amount = ?, status = ?, duration = ?, 
                    sponsoring_org = ?, collaborating_org = ?, description = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
                $project_title,
                $year_sanction,
                $principal_investigator,
                $co_investigator,
                $amount,
                $status,
                $duration,
                $sponsoring_org,
                $collaborating_org,
                $description,
                $id,
                $uid
            ];
        }

        $ustmt = $conn->prepare($sql);
        if ($ustmt) {
            $types = str_repeat('s', count($params));
            $ustmt->bind_param($types, ...$params);
            if ($ustmt->execute()) {
                $_SESSION['project_success'] = 'Sponsored project updated successfully.';
                $ustmt->close();
                $conn->close();
                header('Location: sponsored-projects.php');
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
$stmt = $conn->prepare('SELECT * FROM sponsored_projects WHERE id = ? AND uid = ?');
$stmt->bind_param('is', $id, $uid);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$project) {
    header('Location: sponsored-projects.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sponsored Project | CSE Faculty Portal</title>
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
            min-height: 52px;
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
            <h2>Edit Sponsored Project</h2>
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
                    <label>Project Title:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="project_title" value="<?= htmlspecialchars($project['project_title']) ?>"
                        required>
                </div>
                <div class="form-group">
                    <label>Status:&nbsp;<span class="required">*</span></label>
                    <select name="status" required>
                        <option value="On Going" <?= ($project['status'] === 'On Going') ? 'selected' : '' ?>>On Going
                        </option>
                        <option value="Completed" <?= ($project['status'] === 'Completed') ? 'selected' : '' ?>>Completed
                        </option>
                        <option value="Submitted" <?= ($project['status'] === 'Submitted') ? 'selected' : '' ?>>Submitted
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Year of sanction:&nbsp;<span class="required">*</span></label>
                    <input type="number" name="year_sanction" min="1900" max="2099"
                        value="<?= htmlspecialchars($project['year_sanction']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Duration (in months):&nbsp;<span class="required">*</span></label>
                    <input type="number" name="duration" min="1" value="<?= htmlspecialchars($project['duration']) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Principal Investigator:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="principal_investigator"
                        value="<?= htmlspecialchars($project['principal_investigator']) ?>" required>
                </div>
                <div class="form-group align-top">
                    <label>Sponsoring Organization:</label>
                    <textarea name="sponsoring_org"><?= htmlspecialchars($project['sponsoring_org'] ?? '') ?></textarea>
                </div>

                <div class="form-group align-top">
                    <label>Co-Investigator:</label>
                    <textarea
                        name="co_investigator"><?= htmlspecialchars($project['co_investigator'] ?? '') ?></textarea>
                </div>
                <div class="form-group align-top">
                    <label>Collaborating Organization:</label>
                    <textarea
                        name="collaborating_org"><?= htmlspecialchars($project['collaborating_org'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Amount (in &#8377; ):</label>
                    <input type="number" step="0.01" name="amount"
                        value="<?= htmlspecialchars($project['amount'] ?? '0.00') ?>">
                </div>

                <!-- Mandatory Upload Field with Live Notice -->
                <div class="form-group">
                    <label>Upload Document:&nbsp;<span class="required">*</span></label>
                    <div>
                        <input type="file" name="sanction_letter" id="sanctionLetterInput" accept="application/pdf"
                            <?= empty($project['sanction_letter']) ? 'required' : '' ?>>
                        <span class="file-hint-text">Allowed format: PDF (Max size: 10MB)</span>

                        <div id="existingDocContainer">
                            <?php if (!empty($project['sanction_letter'])): ?>
                                <small style="color: #64748b; margin-top: 4px; display: block;">
                                    Current: <a
                                        href="uploads/sponsored-projects/<?= urlencode($project['sanction_letter']) ?>"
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
                <button type="submit" class="btn btn-save">&#128190; Update Project</button>
                <a href="sponsored-projects.php" class="btn btn-close">&#10006; Cancel</a>
            </div>
        </form>
    </div>

    <script>
        const fileInput = document.getElementById('sanctionLetterInput');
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