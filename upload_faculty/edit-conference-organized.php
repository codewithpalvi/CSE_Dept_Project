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
    header('Location: conference-organized.php');
    exit;
}

$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// Handle Form Submission (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $program_title = clean($_POST['program_title'] ?? '');
    $program_type = clean($_POST['program_type'] ?? '');
    $level = clean($_POST['level'] ?? 'State');
    $your_role = clean($_POST['your_role'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $sponsored_by = clean($_POST['sponsored_by'] ?? '');

    if (!$program_title || !$program_type || !$level || !$your_role || !$start_date || !$sponsored_by) {
        $_SESSION['edit_error'] = 'Please fill in all required fields.';
    } else {
        $duration_hours = !empty($_POST['duration_hours']) ? (int) $_POST['duration_hours'] : 0;
        $duration_minutes = !empty($_POST['duration_minutes']) ? (int) $_POST['duration_minutes'] : 0;
        $event_organizer = clean($_POST['event_organizer'] ?? '');
        $collaboration = clean($_POST['collaboration'] ?? '');
        $no_of_participants = !empty($_POST['no_of_participants']) ? (int) $_POST['no_of_participants'] : null;
        $venue = clean($_POST['venue'] ?? '');
        $end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;

        // Replacement PDF upload handling (Max 10MB)
        $docFile = null;
        if (!empty($_FILES['document_file']['name']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['document_file']['tmp_name'];
            $fileSize = $_FILES['document_file']['size'];
            $mimeType = mime_content_type($tmpPath);

            if ($fileSize <= 10 * 1024 * 1024 && $mimeType === 'application/pdf') {
                $uploadDir = __DIR__ . '/uploads/programs-organized/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $docFile = $uid . '_prog_' . time() . '.pdf';
                move_uploaded_file($tmpPath, $uploadDir . $docFile);
            }
        }

        if ($docFile !== null) {
            $sql = 'UPDATE programs_organized SET 
                    program_title = ?, program_type = ?, event_organizer = ?, no_of_participants = ?, 
                    venue = ?, duration_hours = ?, duration_minutes = ?, level = ?, collaboration = ?, 
                    your_role = ?, start_date = ?, end_date = ?, sponsored_by = ?, document_file = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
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
                $docFile,
                $id,
                $uid
            ];
        } else {
            $sql = 'UPDATE programs_organized SET 
                    program_title = ?, program_type = ?, event_organizer = ?, no_of_participants = ?, 
                    venue = ?, duration_hours = ?, duration_minutes = ?, level = ?, collaboration = ?, 
                    your_role = ?, start_date = ?, end_date = ?, sponsored_by = ? 
                    WHERE id = ? AND uid = ?';
            $params = [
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
                $id,
                $uid
            ];
        }

        $ustmt = $conn->prepare($sql);
        if ($ustmt) {
            $types = str_repeat('s', count($params));
            $ustmt->bind_param($types, ...$params);
            if ($ustmt->execute()) {
                $_SESSION['prog_success'] = 'Program details updated successfully.';
                $ustmt->close();
                $conn->close();
                header('Location: conference-organized.php');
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
$stmt = $conn->prepare('SELECT * FROM programs_organized WHERE id = ? AND uid = ?');
$stmt->bind_param('is', $id, $uid);
$stmt->execute();
$program = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$program) {
    header('Location: conference-organized.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Organized Program | CSE Faculty Portal</title>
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

        .inline-inputs {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .inline-inputs input {
            flex: 1;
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
            <h2>Edit Organized Program</h2>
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
                    <label>Program Title:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="program_title" value="<?= htmlspecialchars($program['program_title']) ?>"
                        required>
                </div>
                <div class="form-group">
                    <label>Duration (H:M):</label>
                    <div class="inline-inputs">
                        <input type="number" name="duration_hours" min="0"
                            value="<?= htmlspecialchars($program['duration_hours'] ?? 0) ?>">
                        <input type="number" name="duration_minutes" min="0" max="59"
                            value="<?= htmlspecialchars($program['duration_minutes'] ?? 0) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Type:&nbsp;<span class="required">*</span></label>
                    <select name="program_type" required>
                        <option value="Conference" <?= ($program['program_type'] === 'Conference') ? 'selected' : '' ?>>
                            Conference</option>
                        <option value="Seminar" <?= ($program['program_type'] === 'Seminar') ? 'selected' : '' ?>>Seminar
                        </option>
                        <option value="Training" <?= ($program['program_type'] === 'Training') ? 'selected' : '' ?>>
                            Training</option>
                        <option value="Faculty Development Program" <?= ($program['program_type'] === 'Faculty Development Program') ? 'selected' : '' ?>>Faculty Development Program</option>
                        <option value="Workshop" <?= ($program['program_type'] === 'Workshop') ? 'selected' : '' ?>>
                            Workshop</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Select Level:&nbsp;<span class="required">*</span></label>
                    <select name="level" required>
                        <option value="State" <?= ($program['level'] === 'State') ? 'selected' : '' ?>>State</option>
                        <option value="National" <?= ($program['level'] === 'National') ? 'selected' : '' ?>>National
                        </option>
                        <option value="International" <?= ($program['level'] === 'International') ? 'selected' : '' ?>>
                            International</option>
                        <option value="University / Institute" <?= ($program['level'] === 'University / Institute') ? 'selected' : '' ?>>University / Institute</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Event Organizer:</label>
                    <input type="text" name="event_organizer"
                        value="<?= htmlspecialchars($program['event_organizer'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Collaboration:</label>
                    <input type="text" name="collaboration"
                        value="<?= htmlspecialchars($program['collaboration'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>No. of Participants:</label>
                    <input type="number" min="1" name="no_of_participants"
                        value="<?= htmlspecialchars($program['no_of_participants'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Your Role:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="your_role" value="<?= htmlspecialchars($program['your_role']) ?>" required>
                </div>

                <div class="form-group align-top">
                    <label>Venue:</label>
                    <textarea name="venue"><?= htmlspecialchars($program['venue'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Date:&nbsp;<span class="required">*</span></label>
                    <div class="date-picker-wrapper">
                        <div class="custom-date-box">
                            <input type="date" name="start_date" value="<?= htmlspecialchars($program['start_date']) ?>"
                                required>
                        </div>
                        <div class="custom-date-box">
                            <input type="date" name="end_date"
                                value="<?= htmlspecialchars($program['end_date'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- Upload Document with Red Asterisk and Instant Change Detection -->
                <div class="form-group">
                    <label>Upload Document:&nbsp;<span class="required">*</span></label>
                    <div>
                        <input type="file" name="document_file" id="documentFileInput" accept="application/pdf"
                            <?= empty($program['document_file']) ? 'required' : '' ?>>
                        <span class="file-hint-text">Allowed format: PDF (Max size: 10MB)</span>

                        <div id="existingDocContainer">
                            <?php if (!empty($program['document_file'])): ?>
                                <small style="color: #64748b; margin-top: 4px; display: block;">
                                    Current: <a
                                        href="uploads/programs-organized/<?= urlencode($program['document_file']) ?>"
                                        target="_blank" style="color: #0284c7; font-weight: 600;">View PDF</a>
                                </small>
                            <?php else: ?>
                                <small style="color: #dc2626; margin-top: 4px; display: block; font-weight: 600;">
                                    &#9888; No document on file. PDF upload is required.
                                </small>
                            <?php endif; ?>
                        </div>

                        <!-- Shows immediately upon selecting a replacement file -->
                        <div id="newDocNotice" class="doc-change-notice"></div>
                    </div>
                </div>
                <div class="form-group align-top">
                    <label>Sponsored by:&nbsp;<span class="required">*</span></label>
                    <textarea name="sponsored_by" required><?= htmlspecialchars($program['sponsored_by']) ?></textarea>
                </div>

            </div>

            <div class="actions-bar">
                <button type="submit" class="btn btn-save">&#128190; Update Program</button>
                <a href="conference-organized.php" class="btn btn-close">&#10006; Cancel</a>
            </div>
        </form>
    </div>

    <!-- Live Document Change Handler -->
    <script>
        const fileInput = document.getElementById('documentFileInput');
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