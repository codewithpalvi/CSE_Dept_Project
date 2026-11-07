<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$currentPage = 'faculty-workload.php';

$role = 'faculty';
$conn = getDbConnection();

// Fetch role safely
$stmt = $conn->prepare('SELECT role FROM users WHERE uid = ?');
if ($stmt) {
    $stmt->bind_param('s', $user['uid']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $role = $row['role'];
    }
    $stmt->close();
}

// Filter handling (Semester & Year)
$filterSemester = trim($_GET['filter_semester'] ?? '');
$filterYear = trim($_GET['filter_year'] ?? '');

$sql = 'SELECT * FROM faculty_workload WHERE uid = ?';
$params = [$user['uid']];
$types = 's';

if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
    $sql .= ' AND semester = ?';
    $params[] = $filterSemester;
    $types .= 's';
}

if ($filterYear !== '') {
    $sql .= ' AND academic_year = ?';
    $params[] = $filterYear;
    $types .= 's';
}

$sql .= ' ORDER BY academic_year DESC, semester DESC, id DESC';

$workloads = [];
$pstmt = $conn->prepare($sql);
if ($pstmt) {
    $pstmt->bind_param($types, ...$params);
    $pstmt->execute();
    $workloads = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pstmt->close();
} else {
    $_SESSION['workload_error'] = 'Database error: ' . $conn->error;
}

// Fetch distinct recorded years
$dbRecordedYears = [];
$yearQuery = $conn->prepare('SELECT DISTINCT academic_year FROM faculty_workload WHERE uid = ?');
if ($yearQuery) {
    $yearQuery->bind_param('s', $user['uid']);
    $yearQuery->execute();
    $dbRecordedYears = array_column($yearQuery->get_result()->fetch_all(MYSQLI_ASSOC), 'academic_year');
    $yearQuery->close();
}

$conn->close();

// Strict 1-year generator: 2015-16, 2016-17...
$singleYears = [];
$startYear = 2015;
$currentYear = (int) date('Y');
$endYear = max($currentYear + 5, 2035);

for ($y = $startYear; $y <= $endYear; $y++) {
    $nextShort = str_pad((string) (($y + 1) % 100), 2, '0', STR_PAD_LEFT);
    $singleYears[] = $y . '-' . $nextShort;
}

foreach ($dbRecordedYears as $recYr) {
    if (preg_match('/^(\d{4})-(\d{2})$/', trim($recYr), $matches)) {
        $startY = (int) $matches[1];
        $endShort = (int) $matches[2];
        if (($startY + 1) % 100 === $endShort && !in_array($recYr, $singleYears, true)) {
            $singleYears[] = $recYr;
        }
    }
}

rsort($singleYears);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Workload | CSE Faculty Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .alert {
            padding: 12px 18px;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-danger {
            background-color: #fee2e2 !important;
            color: #991b1b !important;
            border: 1px solid #f87171 !important;
        }

        .alert-success {
            background-color: #dcfce7 !important;
            color: #166534 !important;
            border: 1px solid #86efac !important;
        }

        .form-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: 0 4px 14px rgba(19, 42, 76, 0.06);
            overflow: hidden;
            margin-bottom: 22px;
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

        .proj-table-section {
            padding: 20px 24px 15px 24px;
        }

        .filter-header-bar {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--navy-dark);
            flex-wrap: wrap;
        }

        .filter-header-bar select {
            padding: 6px 12px;
            font-size: 0.84rem;
            border: 1.5px solid var(--border);
            border-radius: 4px;
            outline: none;
            background: var(--white);
            color: var(--ink);
        }

        .datatable-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            font-size: 0.84rem;
            color: var(--ink);
        }

        .datatable-top select,
        .datatable-top input[type="search"] {
            padding: 5px 8px;
            font-size: 0.82rem;
            border: 1px solid var(--border);
            border-radius: 4px;
            outline: none;
            background: var(--white);
        }

        .datatable-top select {
            margin: 0 4px;
        }

        .datatable-top input[type="search"] {
            margin-left: 6px;
            width: 200px;
        }

        .proj-table-container {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow-x: auto;
        }

        table.proj-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            min-width: 950px;
            background: #ffffff;
        }

        table.proj-table th {
            background: #f8fafc;
            color: var(--navy-dark);
            padding: 8px 10px;
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
            border: 1px solid #d1d5db;
        }

        table.proj-table td {
            padding: 8px 10px;
            vertical-align: top;
            border: 1px solid #d1d5db;
        }

        .course-subrow {
            padding: 4px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .course-subrow:last-child {
            border-bottom: none;
        }

        .action-link {
            font-weight: 600;
            font-size: 0.78rem;
            text-decoration: none;
        }

        .action-link.edit {
            color: var(--navy);
        }

        .action-link.delete {
            color: var(--error);
        }

        .action-link:hover {
            text-decoration: underline;
        }

        .datatable-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            font-size: 0.82rem;
            color: var(--muted);
        }

        .pagination {
            display: flex;
            gap: 2px;
        }

        .pagination button {
            background: var(--white);
            border: 1px solid var(--border);
            padding: 4px 10px;
            font-size: 0.8rem;
            color: var(--ink);
            cursor: pointer;
            border-radius: 3px;
        }

        .pagination button.active {
            background: var(--navy);
            color: var(--white);
            border-color: var(--navy);
        }

        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        form.project-form {
            padding: 24px;
            border-top: 1px solid var(--border);
            margin-top: 10px;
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

        .form-group label {
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--navy-dark);
            line-height: 1.3;
        }

        .required {
            color: var(--error);
            font-weight: 700;
            white-space: nowrap;
        }

        .project-form input[type="text"],
        .project-form input[type="number"],
        .project-form select {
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

        .project-form input:focus,
        .project-form select:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(19, 42, 76, 0.1);
        }

        .course-card-block {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 16px 20px;
            margin-bottom: 18px;
            position: relative;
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
        }

        .btn-save {
            background: #0284c7;
            color: #ffffff;
        }

        .btn-save:hover {
            background: #0369a1;
        }

        .btn-reset {
            background: #0d9488;
            color: #ffffff;
        }

        .btn-reset:hover {
            background: #0f766e;
        }

        .btn-close {
            background: #e11d48;
            color: #ffffff;
            text-decoration: none;
        }

        .btn-close:hover {
            background: #be123c;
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

    <?php include 'topbar.php'; ?>

    <div class="dashboard-layout">
        <?php include 'sidebar.php'; ?>

        <main class="dashboard-main">
            <?php if (!empty($_SESSION['workload_success'])): ?>
                <div class="alert alert-success">
                    &#10004;
                    <?= htmlspecialchars($_SESSION['workload_success']) ?>
                </div>
                <?php unset($_SESSION['workload_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['workload_error'])): ?>
                <div class="alert alert-danger">
                    &#9888;
                    <?= htmlspecialchars($_SESSION['workload_error']) ?>
                </div>
                <?php unset($_SESSION['workload_error']); ?>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-card-header">
                    <h2>Faculty Workload</h2>
                </div>

                <!-- Table View Section -->
                <div class="proj-table-section">
                    <form method="GET" action="faculty-workload.php" class="filter-header-bar">
                        <label for="filterSemesterSelect">Filter by Semester:</label>
                        <select name="filter_semester" id="filterSemesterSelect" onchange="this.form.submit()">
                            <option value="">All Semesters</option>
                            <option value="Jan-Jun" <?= $filterSemester === 'Jan-Jun' ? 'selected' : '' ?>>Jan-Jun</option>
                            <option value="Jul-Dec" <?= $filterSemester === 'Jul-Dec' ? 'selected' : '' ?>>Jul-Dec</option>
                        </select>

                        <label for="filterYearSelect">Filter by Year:</label>
                        <select name="filter_year" id="filterYearSelect" onchange="this.form.submit()">
                            <option value="">All Years</option>
                            <?php foreach ($singleYears as $yr): ?>
                                <option value="<?= htmlspecialchars($yr) ?>" <?= $filterYear === $yr ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($yr) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <?php if ($filterSemester !== '' || $filterYear !== ''): ?>
                            <a href="faculty-workload.php" class="action-link delete" style="margin-left: 8px;">Reset
                                Filter</a>
                        <?php endif; ?>
                    </form>

                    <div class="datatable-top">
                        <div>
                            Show
                            <select id="entriesSelect">
                                <option value="10">10</option>
                                <option value="20" selected>20</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                            entries
                        </div>
                        <div>
                            <label>Search: <input type="search" id="tableSearch"></label>
                        </div>
                    </div>

                    <div class="proj-table-container">
                        <table class="proj-table" id="workloadTable">
                            <thead>
                                <tr>
                                    <th style="width: 4%;">S.NO.</th>
                                    <th style="width: 8%;">Semester</th>
                                    <th style="width: 8%;">Year</th>
                                    <th>Course Code &amp; Title</th>
                                    <th style="width: 8%;">Hours/Wk</th>
                                    <th style="width: 14%;">Batch / Section</th>
                                    <th style="width: 14%;">Result</th>
                                    <th style="width: 5%;">Edit</th>
                                    <th style="width: 5%;">Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($workloads)): ?>
                                    <tr class="no-data-row">
                                        <td colspan="9" style="text-align:center; color:var(--muted); padding: 14px;">No
                                            Data to Display.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($workloads as $index => $w): ?>
                                        <tr>
                                            <td>
                                                <?= $index + 1 ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($w['semester']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($w['academic_year']) ?>
                                            </td>
                                            <td>
                                                <div class="course-subrow">
                                                    <strong>
                                                        <?= htmlspecialchars($w['course1_code'] ?: ($w['course_code'] ?? '—')) ?>
                                                    </strong>:
                                                    <?= htmlspecialchars($w['course1_title'] ?: ($w['course_title'] ?? '—')) ?>
                                                </div>
                                                <?php if (!empty($w['course2_code'])): ?>
                                                    <div class="course-subrow" style="color: #475569;">
                                                        <strong>
                                                            <?= htmlspecialchars($w['course2_code']) ?>
                                                        </strong>:
                                                        <?= htmlspecialchars($w['course2_title']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course3_code'])): ?>
                                                    <div class="course-subrow" style="color: #475569;">
                                                        <strong>
                                                            <?= htmlspecialchars($w['course3_code']) ?>
                                                        </strong>:
                                                        <?= htmlspecialchars($w['course3_title']) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course4_code'])): ?>
                                                    <div class="course-subrow" style="color: #475569;">
                                                        <strong>
                                                            <?= htmlspecialchars($w['course4_code']) ?>
                                                        </strong>:
                                                        <?= htmlspecialchars($w['course4_title']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="course-subrow">
                                                    <?= htmlspecialchars((string) ($w['course1_hours'] ?: $w['hours_per_week'])) ?>
                                                    hrs
                                                </div>
                                                <?php if (!empty($w['course2_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars((string) ($w['course2_hours'] ?? '—')) ?> hrs
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course3_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars((string) ($w['course3_hours'] ?? '—')) ?> hrs
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course4_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars((string) ($w['course4_hours'] ?? '—')) ?> hrs
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="course-subrow">
                                                    <?= htmlspecialchars($w['course1_batch'] ?: ($w['batch_section'] ?? '—')) ?>
                                                </div>
                                                <?php if (!empty($w['course2_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars($w['course2_batch'] ?: '—') ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course3_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars($w['course3_batch'] ?: '—') ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course4_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars($w['course4_batch'] ?: '—') ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="course-subrow">
                                                    <?= htmlspecialchars($w['course1_result'] ?: ($w['result'] ?? '—')) ?>
                                                </div>
                                                <?php if (!empty($w['course2_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars($w['course2_result'] ?: '—') ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course3_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars($w['course3_result'] ?: '—') ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($w['course4_code'])): ?>
                                                    <div class="course-subrow">
                                                        <?= htmlspecialchars($w['course4_result'] ?: '—') ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a class="action-link edit"
                                                    href="edit-faculty-workload.php?id=<?= (int) $w['id'] ?>">Edit</a>
                                            </td>
                                            <td>
                                                <a class="action-link delete"
                                                    href="process-faculty-workload.php?action=delete&id=<?= (int) $w['id'] ?>"
                                                    onclick="return confirm('Delete this workload record?');">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="datatable-bottom">
                        <div id="tableInfo">
                            Showing
                            <?= empty($workloads) ? '0 to 0 of 0' : '1 to ' . count($workloads) . ' of ' . count($workloads) ?>
                            entries
                        </div>
                        <div class="pagination">
                            <button type="button" disabled>&larr; Previous</button>
                            <button type="button" class="active">1</button>
                            <button type="button" disabled>Next &rarr;</button>
                        </div>
                    </div>
                </div>

                <!-- Form Section with Dynamic Per-Course Details -->
                <form class="project-form" id="workloadForm" action="process-faculty-workload.php" method="POST">
                    <input type="hidden" name="form_action" value="add_workload">

                    <div class="fields-grid">
                        <div class="form-group">
                            <label>Semester:&nbsp;<span class="required">*</span></label>
                            <select name="semester" required>
                                <option value="" disabled selected>Select Semester</option>
                                <option value="Jan-Jun">Jan-Jun</option>
                                <option value="Jul-Dec">Jul-Dec</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Year:&nbsp;<span class="required">*</span></label>
                            <select name="year" required>
                                <option value="" disabled selected>Select Year</option>
                                <?php foreach ($singleYears as $yr): ?>
                                    <option value="<?= htmlspecialchars($yr) ?>">
                                        <?= htmlspecialchars($yr) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Course 1 (Compulsory core fields, result is optional) -->
                    <div class="course-card-block">
                        <div class="course-card-title">
                            <span>Course 1 (Primary)</span>
                            <span class="course-badge">Mandatory</span>
                        </div>
                        <div class="fields-grid" style="margin-bottom: 0;">
                            <div class="form-group">
                                <label>Course 1 Code:&nbsp;<span class="required">*</span></label>
                                <input type="text" name="course1_code" placeholder="e.g. CS-14501" required>
                            </div>
                            <div class="form-group">
                                <label>Course 1 Title:&nbsp;<span class="required">*</span></label>
                                <input type="text" name="course1_title" placeholder="Enter Course 1 Title" required>
                            </div>
                            <div class="form-group">
                                <label>Hours/week:&nbsp;<span class="required">*</span></label>
                                <input type="number" step="0.5" min="0.5" max="60" name="course1_hours"
                                    placeholder="e.g. 4.0" required>
                            </div>
                            <div class="form-group">
                                <label>Batch / Section:&nbsp;<span class="required">*</span></label>
                                <input type="text" name="course1_batch" placeholder="e.g. CSE-A" required>
                            </div>
                            <div class="form-group">
                                <label>Result:</label>
                                <input type="text" name="course1_result" placeholder="e.g. 96.5% Pass">
                            </div>
                        </div>
                    </div>

                    <!-- Course 2 (Optional) -->
                    <div class="course-card-block" id="courseBlock2" style="display: none;">
                        <div class="course-card-title">
                            <span>Course 2</span>
                            <button type="button" class="btn-remove-course"
                                onclick="toggleCourseBlock(2, false)">&#10006; Remove Course 2</button>
                        </div>
                        <div class="fields-grid" style="margin-bottom: 0;">
                            <div class="form-group">
                                <label>Course 2 Code:</label>
                                <input type="text" name="course2_code" id="input_course2_code"
                                    placeholder="e.g. CS-14502">
                            </div>
                            <div class="form-group">
                                <label>Course 2 Title:</label>
                                <input type="text" name="course2_title" id="input_course2_title"
                                    placeholder="Enter Course 2 Title">
                            </div>
                            <div class="form-group">
                                <label>Hours/week:</label>
                                <input type="number" step="0.5" min="0.5" max="60" name="course2_hours"
                                    id="input_course2_hours" placeholder="e.g. 3.0">
                            </div>
                            <div class="form-group">
                                <label>Batch / Section:</label>
                                <input type="text" name="course2_batch" id="input_course2_batch"
                                    placeholder="e.g. CSE-B">
                            </div>
                            <div class="form-group">
                                <label>Result:</label>
                                <input type="text" name="course2_result" id="input_course2_result"
                                    placeholder="e.g. 92.0% Pass">
                            </div>
                        </div>
                    </div>

                    <!-- Course 3 (Optional) -->
                    <div class="course-card-block" id="courseBlock3" style="display: none;">
                        <div class="course-card-title">
                            <span>Course 3</span>
                            <button type="button" class="btn-remove-course"
                                onclick="toggleCourseBlock(3, false)">&#10006; Remove Course 3</button>
                        </div>
                        <div class="fields-grid" style="margin-bottom: 0;">
                            <div class="form-group">
                                <label>Course 3 Code:</label>
                                <input type="text" name="course3_code" id="input_course3_code"
                                    placeholder="e.g. CS-14503">
                            </div>
                            <div class="form-group">
                                <label>Course 3 Title:</label>
                                <input type="text" name="course3_title" id="input_course3_title"
                                    placeholder="Enter Course 3 Title">
                            </div>
                            <div class="form-group">
                                <label>Hours/week:</label>
                                <input type="number" step="0.5" min="0.5" max="60" name="course3_hours"
                                    id="input_course3_hours" placeholder="e.g. 2.0">
                            </div>
                            <div class="form-group">
                                <label>Batch / Section:</label>
                                <input type="text" name="course3_batch" id="input_course3_batch"
                                    placeholder="e.g. CSE-C">
                            </div>
                            <div class="form-group">
                                <label>Result:</label>
                                <input type="text" name="course3_result" id="input_course3_result"
                                    placeholder="e.g. 88.5% Pass">
                            </div>
                        </div>
                    </div>

                    <!-- Course 4 (Optional) -->
                    <div class="course-card-block" id="courseBlock4" style="display: none;">
                        <div class="course-card-title">
                            <span>Course 4</span>
                            <button type="button" class="btn-remove-course"
                                onclick="toggleCourseBlock(4, false)">&#10006; Remove Course 4</button>
                        </div>
                        <div class="fields-grid" style="margin-bottom: 0;">
                            <div class="form-group">
                                <label>Course 4 Code:</label>
                                <input type="text" name="course4_code" id="input_course4_code"
                                    placeholder="e.g. CS-14504">
                            </div>
                            <div class="form-group">
                                <label>Course 4 Title:</label>
                                <input type="text" name="course4_title" id="input_course4_title"
                                    placeholder="Enter Course 4 Title">
                            </div>
                            <div class="form-group">
                                <label>Hours/week:</label>
                                <input type="number" step="0.5" min="0.5" max="60" name="course4_hours"
                                    id="input_course4_hours" placeholder="e.g. 4.0">
                            </div>
                            <div class="form-group">
                                <label>Batch / Section:</label>
                                <input type="text" name="course4_batch" id="input_course4_batch"
                                    placeholder="e.g. CSE-D">
                            </div>
                            <div class="form-group">
                                <label>Result:</label>
                                <input type="text" name="course4_result" id="input_course4_result"
                                    placeholder="e.g. 95.0% Pass">
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="button" class="btn-add-course" id="btnAddMoreCourses"
                            onclick="addNextCourseBlock()">
                            &#10133; Add More Course
                        </button>
                    </div>

                    <div class="actions-bar">
                        <button type="submit" class="btn btn-save">&#128190; Save Workload</button>
                        <button type="reset" class="btn btn-reset">&#8635; Reset</button>
                        <a href="dashboard.php" class="btn btn-close">&#10006; Close</a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('tableSearch')?.addEventListener('keyup', function () {
            const val = this.value.toLowerCase();
            const rows = document.querySelectorAll('#workloadTable tbody tr:not(.no-data-row)');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });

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