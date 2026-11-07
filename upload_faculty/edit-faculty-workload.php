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
    header('Location: faculty-workload.php');
    exit;
}

$conn = getDbConnection();

$stmt = $conn->prepare('SELECT * FROM faculty_workload WHERE id = ? AND uid = ?');
$workload = null;
if ($stmt) {
    $stmt->bind_param('is', $id, $uid);
    $stmt->execute();
    $workload = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
$conn->close();

if (!$workload) {
    $_SESSION['workload_error'] = 'Workload record not found or access denied.';
    header('Location: faculty-workload.php');
    exit;
}

// Strictly 1-year consecutive spans[cite: 29]
$startYear = 2015;
$currentYear = (int) date('Y');
$endYear = max($currentYear + 5, 2035);

$allYears = [];
for ($y = $startYear; $y <= $endYear; $y++) {
    $nextTwoDigits = str_pad((string) (($y + 1) % 100), 2, '0', STR_PAD_LEFT);
    $allYears[] = $y . '-' . $nextTwoDigits;
}

if (!empty($workload['academic_year'])) {
    $recYr = trim($workload['academic_year']);
    if (preg_match('/^(\d{4})-(\d{2})$/', $recYr, $matches)) {
        $startY = (int) $matches[1];
        $endShort = (int) $matches[2];
        if (($startY + 1) % 100 === $endShort && !in_array($recYr, $allYears, true)) {
            $allYears[] = $recYr;
        }
    }
}
rsort($allYears);

// Course 1 fallbacks to legacy fields[cite: 29]
$c1_code = $workload['course1_code'] ?: ($workload['course_code'] ?? '');
$c1_title = $workload['course1_title'] ?: ($workload['course_title'] ?? '');
$c1_hours = $workload['course1_hours'] ?: ($workload['hours_per_week'] ?? '');
$c1_batch = $workload['course1_batch'] ?: ($workload['batch_section'] ?? '');
$c1_result = $workload['course1_result'] ?: ($workload['result'] ?? '');

$hasCourse2 = !empty($workload['course2_code']) || !empty($workload['course2_title']);
$hasCourse3 = !empty($workload['course3_code']) || !empty($workload['course3_title']);
$hasCourse4 = !empty($workload['course4_code']) || !empty($workload['course4_title']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Faculty Workload | CSE Faculty Portal</title>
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
            max-width: 900px;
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
        .edit-form input[type="number"],
        .edit-form select {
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
        .edit-form select:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(19, 42, 76, 0.1);
        }

        .course-card-block {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 16px 20px;
            margin-bottom: 18px;
        }

        .course-card-title {
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
        }

        .course-badge {
            background: #e2e8f0;
            color: #334155;
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 4px;
        }

        .btn-add-course {
            background: #f1f5f9;
            color: #0284c7;
            border: 1.5px dashed #0284c7;
            padding: 8px 16px;
            border-radius: 5px;
            font-size: 0.83rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 20px;
        }

        .btn-add-course:hover {
            background: #e0f2fe;
        }

        .btn-remove-course {
            color: #e11d48;
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .btn-remove-course:hover {
            text-decoration: underline;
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
            <h2>Edit Faculty Workload</h2>
        </div>

        <form class="edit-form" action="process-faculty-workload.php" method="POST">
            <input type="hidden" name="form_action" value="edit_workload">
            <input type="hidden" name="id" value="<?= (int) $workload['id'] ?>">

            <div class="fields-grid">

                <div class="form-group">
                    <label>Semester:&nbsp;<span class="required">*</span></label>
                    <select name="semester" required>
                        <option value="Jan-Jun" <?= ($workload['semester'] === 'Jan-Jun') ? 'selected' : '' ?>>Jan-Jun
                        </option>
                        <option value="Jul-Dec" <?= ($workload['semester'] === 'Jul-Dec') ? 'selected' : '' ?>>Jul-Dec
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Year:&nbsp;<span class="required">*</span></label>
                    <select name="year" required>
                        <?php foreach ($allYears as $yr): ?>
                            <option value="<?= htmlspecialchars($yr) ?>" <?= ($workload['academic_year'] === $yr) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($yr) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <!-- Course 1 (Compulsory)[cite: 29] -->
            <div class="course-card-block">
                <div class="course-card-title">
                    <span>Course 1 (Primary)</span>
                    <span class="course-badge">Mandatory</span>
                </div>
                <div class="fields-grid" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label>Course 1 Code:&nbsp;<span class="required">*</span></label>
                        <input type="text" name="course1_code" value="<?= htmlspecialchars($c1_code) ?>"
                            placeholder="e.g. CS-14501" required>
                    </div>
                    <div class="form-group">
                        <label>Course 1 Title:&nbsp;<span class="required">*</span></label>
                        <input type="text" name="course1_title" value="<?= htmlspecialchars($c1_title) ?>"
                            placeholder="Enter Course 1 Title" required>
                    </div>
                    <div class="form-group">
                        <label>Hours/week:&nbsp;<span class="required">*</span></label>
                        <input type="number" step="0.5" min="0.5" max="60" name="course1_hours"
                            value="<?= htmlspecialchars((string) $c1_hours) ?>" placeholder="e.g. 4.0" required>
                    </div>
                    <div class="form-group">
                        <label>Batch / Section:&nbsp;<span class="required">*</span></label>
                        <input type="text" name="course1_batch" value="<?= htmlspecialchars($c1_batch) ?>"
                            placeholder="e.g. CSE-A" required>
                    </div>
                    <div class="form-group">
                        <label>Result:&nbsp;<span class="required">*</span></label>
                        <input type="text" name="course1_result" value="<?= htmlspecialchars($c1_result) ?>"
                            placeholder="e.g. 96.5% Pass" required>
                    </div>
                </div>
            </div>

            <!-- Course 2 (Optional)[cite: 29] -->
            <div class="course-card-block" id="courseBlock2" style="display: <?= $hasCourse2 ? 'block' : 'none' ?>;">
                <div class="course-card-title">
                    <span>Course 2</span>
                    <button type="button" class="btn-remove-course" onclick="toggleCourseBlock(2, false)">&#10006;
                        Remove Course 2</button>
                </div>
                <div class="fields-grid" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label>Course 2 Code:</label>
                        <input type="text" name="course2_code" id="input_course2_code"
                            value="<?= htmlspecialchars($workload['course2_code'] ?? '') ?>"
                            placeholder="e.g. CS-14502">
                    </div>
                    <div class="form-group">
                        <label>Course 2 Title:</label>
                        <input type="text" name="course2_title" id="input_course2_title"
                            value="<?= htmlspecialchars($workload['course2_title'] ?? '') ?>"
                            placeholder="Enter Course 2 Title">
                    </div>
                    <div class="form-group">
                        <label>Hours/week:</label>
                        <input type="number" step="0.5" min="0.5" max="60" name="course2_hours" id="input_course2_hours"
                            value="<?= htmlspecialchars((string) ($workload['course2_hours'] ?? '')) ?>"
                            placeholder="e.g. 3.0">
                    </div>
                    <div class="form-group">
                        <label>Batch / Section:</label>
                        <input type="text" name="course2_batch" id="input_course2_batch"
                            value="<?= htmlspecialchars($workload['course2_batch'] ?? '') ?>" placeholder="e.g. CSE-B">
                    </div>
                    <div class="form-group">
                        <label>Result:</label>
                        <input type="text" name="course2_result" id="input_course2_result"
                            value="<?= htmlspecialchars($workload['course2_result'] ?? '') ?>"
                            placeholder="e.g. 92.0% Pass">
                    </div>
                </div>
            </div>

            <!-- Course 3 (Optional)[cite: 29] -->
            <div class="course-card-block" id="courseBlock3" style="display: <?= $hasCourse3 ? 'block' : 'none' ?>;">
                <div class="course-card-title">
                    <span>Course 3</span>
                    <button type="button" class="btn-remove-course" onclick="toggleCourseBlock(3, false)">&#10006;
                        Remove Course 3</button>
                </div>
                <div class="fields-grid" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label>Course 3 Code:</label>
                        <input type="text" name="course3_code" id="input_course3_code"
                            value="<?= htmlspecialchars($workload['course3_code'] ?? '') ?>"
                            placeholder="e.g. CS-14503">
                    </div>
                    <div class="form-group">
                        <label>Course 3 Title:</label>
                        <input type="text" name="course3_title" id="input_course3_title"
                            value="<?= htmlspecialchars($workload['course3_title'] ?? '') ?>"
                            placeholder="Enter Course 3 Title">
                    </div>
                    <div class="form-group">
                        <label>Hours/week:</label>
                        <input type="number" step="0.5" min="0.5" max="60" name="course3_hours" id="input_course3_hours"
                            value="<?= htmlspecialchars((string) ($workload['course3_hours'] ?? '')) ?>"
                            placeholder="e.g. 2.0">
                    </div>
                    <div class="form-group">
                        <label>Batch / Section:</label>
                        <input type="text" name="course3_batch" id="input_course3_batch"
                            value="<?= htmlspecialchars($workload['course3_batch'] ?? '') ?>" placeholder="e.g. CSE-C">
                    </div>
                    <div class="form-group">
                        <label>Result:</label>
                        <input type="text" name="course3_result" id="input_course3_result"
                            value="<?= htmlspecialchars($workload['course3_result'] ?? '') ?>"
                            placeholder="e.g. 88.5% Pass">
                    </div>
                </div>
            </div>

            <!-- Course 4 (Optional)[cite: 29] -->
            <div class="course-card-block" id="courseBlock4" style="display: <?= $hasCourse4 ? 'block' : 'none' ?>;">
                <div class="course-card-title">
                    <span>Course 4</span>
                    <button type="button" class="btn-remove-course" onclick="toggleCourseBlock(4, false)">&#10006;
                        Remove Course 4</button>
                </div>
                <div class="fields-grid" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label>Course 4 Code:</label>
                        <input type="text" name="course4_code" id="input_course4_code"
                            value="<?= htmlspecialchars($workload['course4_code'] ?? '') ?>"
                            placeholder="e.g. CS-14504">
                    </div>
                    <div class="form-group">
                        <label>Course 4 Title:</label>
                        <input type="text" name="course4_title" id="input_course4_title"
                            value="<?= htmlspecialchars($workload['course4_title'] ?? '') ?>"
                            placeholder="Enter Course 4 Title">
                    </div>
                    <div class="form-group">
                        <label>Hours/week:</label>
                        <input type="number" step="0.5" min="0.5" max="60" name="course4_hours" id="input_course4_hours"
                            value="<?= htmlspecialchars((string) ($workload['course4_hours'] ?? '')) ?>"
                            placeholder="e.g. 4.0">
                    </div>
                    <div class="form-group">
                        <label>Batch / Section:</label>
                        <input type="text" name="course4_batch" id="input_course4_batch"
                            value="<?= htmlspecialchars($workload['course4_batch'] ?? '') ?>" placeholder="e.g. CSE-D">
                    </div>
                    <div class="form-group">
                        <label>Result:</label>
                        <input type="text" name="course4_result" id="input_course4_result"
                            value="<?= htmlspecialchars($workload['course4_result'] ?? '') ?>"
                            placeholder="e.g. 95.0% Pass">
                    </div>
                </div>
            </div>

            <div>
                <button type="button" class="btn-add-course" id="btnAddMoreCourses" onclick="addNextCourseBlock()"
                    style="display: <?= ($hasCourse2 && $hasCourse3 && $hasCourse4) ? 'none' : 'inline-flex' ?>;">
                    &#10133; Add More Course
                </button>
            </div>

            <div class="actions-bar">
                <button type="submit" class="btn btn-save">&#128190; Update Workload</button>
                <a href="faculty-workload.php" class="btn btn-close">&#10006; Cancel</a>
            </div>
        </form>
    </div>

    <script>
        function addNextCourseBlock() {
            if (document.getElementById('courseBlock2').style.display === 'none') {
                toggleCourseBlock(2, true);
            } else if (document.getElementById('courseBlock3').style.display === 'none') {
                toggleCourseBlock(3, true);
            } else if (document.getElementById('courseBlock4').style.display === 'none') {
                toggleCourseBlock(4, true);
                document.getElementById('btnAddMoreCourses').style.display = 'none';
            }
        }

        function toggleCourseBlock(idx, show) {
            const block = document.getElementById('courseBlock' + idx);
            if (!block) return;
            block.style.display = show ? 'block' : 'none';
            if (!show) {
                ['code', 'title', 'hours', 'batch', 'result'].forEach(field => {
                    const el = document.getElementById('input_course' + idx + '_' + field);
                    if (el) el.value = '';
                });
                document.getElementById('btnAddMoreCourses').style.display = 'inline-flex';
            }
        }
    </script>
</body>

</html>