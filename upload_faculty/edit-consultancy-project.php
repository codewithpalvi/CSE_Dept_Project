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
    header('Location: consultancy-projects.php');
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
    $project_type = clean($_POST['project_type'] ?? 'Consultancy');
    $funding_agency = clean($_POST['funding_agency'] ?? 'Industry');
    $duration = !empty($_POST['duration']) ? (int) $_POST['duration'] : 0;
    $commencement_year = !empty($_POST['commencement_year']) ? (int) $_POST['commencement_year'] : 0;
    $status = clean($_POST['status'] ?? '');
    $amount = isset($_POST['amount']) && $_POST['amount'] !== '' ? (float) $_POST['amount'] : null;
    $your_role = clean($_POST['your_role'] ?? '');

    if (!$project_title || !$project_type || !$funding_agency || $duration <= 0 || !$commencement_year || !$status || $amount === null || !$your_role) {
        $_SESSION['edit_error'] = 'Please fill in all required fields correctly.';
    } else {
        $client = clean($_POST['client'] ?? '');
        $completion_year = !empty($_POST['completion_year']) ? (int) $_POST['completion_year'] : null;
        $co_consultants = clean($_POST['co_consultants'] ?? '');

        // Optional PDF replacement during edit (Max 10MB)
        $newDocFile = null;
        if (!empty($_FILES['sanction_letter']['name']) && $_FILES['sanction_letter']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['sanction_letter']['tmp_name'];
            $fileSize = $_FILES['sanction_letter']['size'];
            $mimeType = mime_content_type($tmpPath);

            if ($fileSize <= 10 * 1024 * 1024 && $mimeType === 'application/pdf') {
                $uploadDir = __DIR__ . '/uploads/consultancy-projects/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newDocFile = $uid . '_consultancy_' . time() . '.pdf';
                move_uploaded_file($tmpPath, $uploadDir . $newDocFile);
            }
        }

        if ($newDocFile) {
            $sql = 'UPDATE consultancy_projects SET 
                    project_title = ?, 
                    project_type = ?, 
                    funding_agency = ?, 
                    duration = ?, 
                    client = ?, 
                    amount = ?, 
                    commencement_year = ?, 
                    completion_year = ?, 
                    status = ?, 
                    your_role = ?, 
                    co_consultants = ?, 
                    sanction_letter = ? 
                    WHERE id = ? AND uid = ?';

            $params = [
                $project_title,
                $project_type,
                $funding_agency,
                $duration,
                $client,
                $amount,
                $commencement_year,
                $completion_year,
                $status,
                $your_role,
                $co_consultants,
                $newDocFile,
                $id,
                $uid
            ];
        } else {
            $sql = 'UPDATE consultancy_projects SET 
                    project_title = ?, 
                    project_type = ?, 
                    funding_agency = ?, 
                    duration = ?, 
                    client = ?, 
                    amount = ?, 
                    commencement_year = ?, 
                    completion_year = ?, 
                    status = ?, 
                    your_role = ?, 
                    co_consultants = ? 
                    WHERE id = ? AND uid = ?';

            $params = [
                $project_title,
                $project_type,
                $funding_agency,
                $duration,
                $client,
                $amount,
                $commencement_year,
                $completion_year,
                $status,
                $your_role,
                $co_consultants,
                $id,
                $uid
            ];
        }

        $ustmt = $conn->prepare($sql);
        if ($ustmt) {
            $types = str_repeat('s', count($params));
            $ustmt->bind_param($types, ...$params);

            if ($ustmt->execute()) {
                $_SESSION['project_success'] = 'Project record updated successfully.';
                $ustmt->close();
                $conn->close();
                header('Location: consultancy-projects.php');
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
$stmt = $conn->prepare('SELECT * FROM consultancy_projects WHERE id = ? AND uid = ?');
if ($stmt) {
    $stmt->bind_param('is', $id, $uid);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} else {
    $_SESSION['project_error'] = 'Database error: ' . $conn->error;
}
$conn->close();

if (empty($project)) {
    header('Location: consultancy-projects.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Consultancy / Testing Project | CSE Faculty Portal</title>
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
            grid-template-columns: 180px 1fr;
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
            <h2>Edit Consultancy / Testing Project</h2>
        </div>

        <?php if (!empty($_SESSION['edit_error'])): ?>
            <div style="padding: 12px 24px; background: #fee2e2; color: #991b1b; font-size: 0.85rem;">
                <?= htmlspecialchars($_SESSION['edit_error']) ?>
            </div>
            <?php unset($_SESSION['edit_error']); ?>
        <?php endif; ?>

        <form class="edit-form" method="POST" enctype="multipart/form-data">
            <div class="fields-grid">

                <div class="form-group align-top">
                    <label>Project Title:&nbsp;<span class="required">*</span></label>
                    <textarea name="project_title"
                        required><?= htmlspecialchars($project['project_title']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Project Type:&nbsp;<span class="required">*</span></label>
                    <select name="project_type" required>
                        <option value="Sponsored" <?= (($project['project_type'] ?? '') === 'Sponsored') ? 'selected' : '' ?>>Sponsored</option>
                        <option value="Consultancy" <?= (($project['project_type'] ?? 'Consultancy') === 'Consultancy') ? 'selected' : '' ?>>Consultancy</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Funding Agency:&nbsp;<span class="required">*</span></label>
                    <select name="funding_agency" required>
                        <option value="School" <?= (($project['funding_agency'] ?? '') === 'School') ? 'selected' : '' ?>
                            >
                            School</option>
                        <option value="Industry" <?= (($project['funding_agency'] ?? 'Industry') === 'Industry') ? 'selected' : '' ?>>Industry</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Duration (in months):&nbsp;<span class="required">*</span></label>
                    <input type="number" name="duration" min="1"
                        value="<?= htmlspecialchars($project['duration'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Commencement Year:&nbsp;<span class="required">*</span></label>
                    <input type="number" name="commencement_year" min="1900" max="2099"
                        value="<?= htmlspecialchars($project['commencement_year']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Completion Year:</label>
                    <input type="number" name="completion_year" min="1900" max="2099"
                        value="<?= htmlspecialchars($project['completion_year'] ?? '') ?>">
                </div>

                <div class="form-group align-top">
                    <label>Client:</label>
                    <textarea name="client"><?= htmlspecialchars($project['client'] ?? '') ?></textarea>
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
                    <label>Amount (in &#8377; ):&nbsp;<span class="required">*</span></label>
                    <input type="number" step="0.01" name="amount"
                        value="<?= htmlspecialchars($project['amount'] ?? '0.00') ?>" required>
                </div>
                <div class="form-group">
                    <label>Your Role:&nbsp;<span class="required">*</span></label>
                    <select name="your_role" required>
                        <option value="Principal Consultant" <?= ($project['your_role'] === 'Principal Consultant') ? 'selected' : '' ?>>Principal Consultant</option>
                        <option value="Co-Consultant" <?= ($project['your_role'] === 'Co-Consultant') ? 'selected' : '' ?>
                            >
                            Co-Consultant</option>
                        <option value="Coordinator" <?= ($project['your_role'] === 'Coordinator') ? 'selected' : '' ?>>
                            Coordinator</option>
                        <option value="Investigator" <?= ($project['your_role'] === 'Investigator') ? 'selected' : '' ?>>
                            Investigator</option>
                    </select>
                </div>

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
                                        href="uploads/consultancy-projects/<?= urlencode($project['sanction_letter']) ?>"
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
                    <label>Co-consultant(s):</label>
                    <textarea name="co_consultants"><?= htmlspecialchars($project['co_consultants'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="actions-bar">
                <button type="submit" class="btn btn-save">&#128190; Update Project</button>
                <a href="consultancy-projects.php" class="btn btn-close">&#10006; Cancel</a>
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