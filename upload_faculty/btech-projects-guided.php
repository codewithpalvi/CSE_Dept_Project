<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$currentPage = 'btech-projects-guided.php';

$role = 'faculty';
$conn = getDbConnection();

// Fetch user role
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

// Filter handling (Type, Semester & Year)
$filterType = trim($_GET['filter_type'] ?? '');
$filterSemester = trim($_GET['filter_semester'] ?? '');
$filterYear = trim($_GET['filter_year'] ?? '');

$sql = 'SELECT * FROM btech_projects_guided WHERE uid = ?';
$params = [$user['uid']];
$types = 's';

if ($filterType === 'Major' || $filterType === 'Minor') {
    $sql .= ' AND project_type = ?';
    $params[] = $filterType;
    $types .= 's';
}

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

$projects = [];
$pstmt = $conn->prepare($sql);
if ($pstmt) {
    $pstmt->bind_param($types, ...$params);
    $pstmt->execute();
    $projects = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pstmt->close();
} else {
    $_SESSION['btech_error'] = 'Database error or table missing: ' . $conn->error;
}

// Fetch distinct recorded years
$dbRecordedYears = [];
$yearQuery = $conn->prepare('SELECT DISTINCT academic_year FROM btech_projects_guided WHERE uid = ?');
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
    <title>B.Tech Projects Guided | CSE Faculty Portal</title>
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
            min-width: 900px;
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
            vertical-align: middle;
            border: 1px solid #d1d5db;
        }

        .badge-type {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.74rem;
        }

        .badge-major {
            background: #e0f2fe;
            color: #0369a1;
        }

        .badge-minor {
            background: #fef3c7;
            color: #92400e;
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
            white-space: nowrap;
        }

        .project-form input[type="text"],
        .project-form select,
        .project-form textarea {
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
        .project-form select:focus,
        .project-form textarea:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(19, 42, 76, 0.1);
        }

        .project-form textarea {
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
            <?php if (!empty($_SESSION['btech_success'])): ?>
                <div class="alert alert-success">
                    &#10004;
                    <?= htmlspecialchars($_SESSION['btech_success']) ?>
                </div>
                <?php unset($_SESSION['btech_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['btech_error'])): ?>
                <div class="alert alert-danger">
                    &#9888;
                    <?= htmlspecialchars($_SESSION['btech_error']) ?>
                </div>
                <?php unset($_SESSION['btech_error']); ?>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-card-header">
                    <h2>B.Tech Projects Guided</h2>
                </div>

                <div class="proj-table-section">
                    <form method="GET" action="btech-projects-guided.php" class="filter-header-bar">
                        <label for="filterTypeSelect">Filter by Type:</label>
                        <select name="filter_type" id="filterTypeSelect" onchange="this.form.submit()">
                            <option value="">All Types</option>
                            <option value="Major" <?= $filterType === 'Major' ? 'selected' : '' ?>>Major</option>
                            <option value="Minor" <?= $filterType === 'Minor' ? 'selected' : '' ?>>Minor</option>
                        </select>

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

                        <?php if ($filterType !== '' || $filterSemester !== '' || $filterYear !== ''): ?>
                            <a href="btech-projects-guided.php" class="action-link delete" style="margin-left: 8px;">Reset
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
                        <table class="proj-table" id="btechTable">
                            <thead>
                                <tr>
                                    <th>S.NO.</th>
                                    <th>Project Name</th>
                                    <th>Major / Minor</th>
                                    <th>Semester</th>
                                    <th>Year</th>
                                    <th>Class / Section</th>
                                    <th>Student Name(s) [Roll No.]</th>
                                    <th>Edit</th>
                                    <th>Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($projects)): ?>
                                    <tr class="no-data-row">
                                        <td colspan="9" style="text-align:center; color:var(--muted); padding: 14px;">No
                                            Data to Display.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($projects as $index => $p): ?>
                                        <tr>
                                            <td>
                                                <?= $index + 1 ?>
                                            </td>
                                            <td><strong>
                                                    <?= htmlspecialchars($p['project_name']) ?>
                                                </strong></td>
                                            <td>
                                                <span
                                                    class="badge-type <?= $p['project_type'] === 'Major' ? 'badge-major' : 'badge-minor' ?>">
                                                    <?= htmlspecialchars($p['project_type']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['semester']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['academic_year'] ?? '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['class_section']) ?>
                                            </td>
                                            <td>
                                                <?= nl2br(htmlspecialchars($p['student_name'])) ?>
                                            </td>
                                            <td>
                                                <a class="action-link edit"
                                                    href="edit-btech-project.php?id=<?= (int) $p['id'] ?>">Edit</a>
                                            </td>
                                            <td>
                                                <a class="action-link delete"
                                                    href="process-btech-projects.php?action=delete&id=<?= (int) $p['id'] ?>"
                                                    onclick="return confirm('Delete this project record?');">Delete</a>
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
                            <?= empty($projects) ? '0 to 0 of 0' : '1 to ' . count($projects) . ' of ' . count($projects) ?>
                            entries
                        </div>
                        <div class="pagination">
                            <button type="button" disabled>&larr; Previous</button>
                            <button type="button" class="active">1</button>
                            <button type="button" disabled>Next &rarr;</button>
                        </div>
                    </div>
                </div>

                <form class="project-form" action="process-btech-projects.php" method="POST">
                    <input type="hidden" name="form_action" value="add_project">

                    <div class="fields-grid">

                        <div class="form-group">
                            <label>Project Name:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="project_name" placeholder="Enter Project Name" required>
                        </div>

                        <div class="form-group">
                            <label>Major / Minor:&nbsp;<span class="required">*</span></label>
                            <select name="project_type" required>
                                <option value="" disabled selected>Select Type</option>
                                <option value="Major">Major</option>
                                <option value="Minor">Minor</option>
                            </select>
                        </div>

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

                        <div class="form-group">
                            <label>Class / Section:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="class_section" placeholder="e.g. CSE-A" required>
                        </div>

                        <div class="form-group align-top">
                            <label>Student Name(s) [Roll No.]:&nbsp;<span class="required">*</span></label>
                            <textarea name="student_name" placeholder="Enter Student Name(s) with Roll No."
                                required></textarea>
                        </div>

                    </div>

                    <div class="actions-bar">
                        <button type="submit" class="btn btn-save">&#128190; Save Project</button>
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
            const rows = document.querySelectorAll('#btechTable tbody tr:not(.no-data-row)');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });
    </script>
</body>

</html>