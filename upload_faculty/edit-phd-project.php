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
    header('Location: phd-projects-guided.php');
    exit;
}

$conn = getDbConnection();
$stmt = $conn->prepare('SELECT * FROM phd_projects_guided WHERE id = ? AND uid = ?');
$project = null;
if ($stmt) {
    $stmt->bind_param('is', $id, $uid);
    $stmt->execute();
    $project = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
$conn->close();

if (!$project) {
    $_SESSION['phd_error'] = 'Project record not found or access denied.';
    header('Location: phd-projects-guided.php');
    exit;
}

// Strict 1-year consecutive span generator: 2015-16, 2016-17...
$startYear = 2015;
$currentYear = (int) date('Y');
$endYear = max($currentYear + 5, 2035);

$allYears = [];
for ($y = $startYear; $y <= $endYear; $y++) {
    $nextTwoDigits = str_pad((string) (($y + 1) % 100), 2, '0', STR_PAD_LEFT);
    $allYears[] = $y . '-' . $nextTwoDigits;
}

if (!empty($project['academic_year'])) {
    $recYr = trim($project['academic_year']);
    if (preg_match('/^(\d{4})-(\d{2})$/', $recYr, $matches)) {
        $startY = (int) $matches[1];
        $endShort = (int) $matches[2];
        if (($startY + 1) % 100 === $endShort && !in_array($recYr, $allYears, true)) {
            $allYears[] = $recYr;
        }
    }
}
rsort($allYears);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Ph.D Project | CSE Faculty Portal</title>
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
            max-width: 850px;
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
            grid-template-columns: 200px 1fr;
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

        .edit-form input[type="text"],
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
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .edit-form input:focus,
        .edit-form select:focus,
        .edit-form textarea:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(19, 42, 76, 0.1);
        }

        .edit-form textarea {
            resize: vertical;
            min-height: 56px;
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

        .btn-save:hover {
            background: #0369a1;
        }

        .btn-close {
            background: #64748b;
            color: #ffffff;
        }

        .btn-close:hover {
            background: #475569;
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
            <h2>Edit Ph.D Project Guided</h2>
        </div>

        <form class="edit-form" action="process-phd-projects.php" method="POST">
            <input type="hidden" name="form_action" value="edit_project">
            <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">

            <div class="fields-grid">

                <div class="form-group">
                    <label>Project Name:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="project_name" value="<?= htmlspecialchars($project['project_name']) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Research Title:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="research_title"
                        value="<?= htmlspecialchars($project['research_title'] ?? $project['project_type'] ?? '') ?>"
                        placeholder="Enter Research Title" required>
                </div>

                <div class="form-group">
                    <label>Semester:&nbsp;<span class="required">*</span></label>
                    <select name="semester" required>
                        <option value="Jan-Jun" <?= ($project['semester'] === 'Jan-Jun') ? 'selected' : '' ?>>Jan-Jun
                        </option>
                        <option value="Jul-Dec" <?= ($project['semester'] === 'Jul-Dec') ? 'selected' : '' ?>>Jul-Dec
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Year:&nbsp;<span class="required">*</span></label>
                    <select name="year" required>
                        <?php foreach ($allYears as $yr): ?>
                            <option value="<?= htmlspecialchars($yr) ?>" <?= (($project['academic_year'] ?? '') === $yr) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($yr) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>University:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="university" value="<?= htmlspecialchars($project['university'] ?? '') ?>"
                        placeholder="Enter University Name" required>
                </div>

                <div class="form-group">
                    <label>Class / Section:&nbsp;<span class="required">*</span></label>
                    <input type="text" name="class_section" value="<?= htmlspecialchars($project['class_section']) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Co-supervisor:</label>
                    <input type="text" name="co_supervisor"
                        value="<?= htmlspecialchars($project['co_supervisor'] ?? '') ?>"
                        placeholder="Enter Co-supervisor (Optional)">
                </div>

                <div class="form-group align-top">
                    <label>Scholar Name(s) [Roll No.]:&nbsp;<span class="required">*</span></label>
                    <textarea name="student_name" placeholder="Enter Scholar Name(s) with Roll No."
                        required><?= htmlspecialchars($project['student_name']) ?></textarea>
                </div>

            </div>

            <div class="actions-bar">
                <button type="submit" class="btn btn-save">&#128190; Update Project</button>
                <a href="phd-projects-guided.php" class="btn btn-close">&#10006; Cancel</a>
            </div>
        </form>
    </div>
</body>

</html>