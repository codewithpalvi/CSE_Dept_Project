<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$filterType = trim($_GET['project_type'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterYear = trim($_GET['year'] ?? '');
$filterSupervisor = trim($_GET['supervisor'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'bp.created_at',
    'project_name' => 'bp.project_name',
    'supervisor' => 'supervisor_name',
    'academic_year' => 'bp.academic_year',
    'project_type' => 'bp.project_type',
    'student_name' => 'bp.student_name',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'bp.created_at';

$conn = getDbConnection();

// Summary stats
$totalProjects = 0;
$totalFacultyGuiding = 0;
$totalMajor = 0;
$totalMinor = 0;

$countRes = $conn->query("SELECT COUNT(*) AS total_count, COUNT(DISTINCT uid) AS faculty_count,
                                 SUM(CASE WHEN project_type = 'Major' THEN 1 ELSE 0 END) AS major_count,
                                 SUM(CASE WHEN project_type = 'Minor' THEN 1 ELSE 0 END) AS minor_count
                          FROM btech_projects_guided");
if ($countRes && ($row = $countRes->fetch_assoc())) {
    $totalProjects = (int) $row['total_count'];
    $totalFacultyGuiding = (int) $row['faculty_count'];
    $totalMajor = (int) $row['major_count'];
    $totalMinor = (int) $row['minor_count'];
}

// Fetch list of all supervisors across users/profiles for the filter dropdown
$supervisorsList = [];
$supQuery = $conn->query("SELECT DISTINCT bp.uid, 
                          COALESCE(NULLIF(TRIM(CONCAT_WS(' ', fp.title, fp.first_name, fp.last_name)), ''), u.name, bp.uid) AS full_name
                          FROM btech_projects_guided bp
                          LEFT JOIN users u ON bp.uid = u.uid COLLATE utf8mb4_unicode_ci
                          LEFT JOIN faculty_profiles fp ON bp.uid = fp.uid COLLATE utf8mb4_unicode_ci
                          ORDER BY full_name ASC");
if ($supQuery) {
    while ($sRow = $supQuery->fetch_assoc()) {
        $supervisorsList[] = $sRow;
    }
}

// Fetch distinct recorded years
$dbRecordedYears = [];
$yearQuery = $conn->query("SELECT DISTINCT academic_year FROM btech_projects_guided WHERE academic_year IS NOT NULL AND academic_year != ''");
if ($yearQuery) {
    while ($yRow = $yearQuery->fetch_assoc()) {
        $dbRecordedYears[] = $yRow['academic_year'];
    }
}

// Academic Year Generator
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

// Base SQL querying all faculty submissions
$baseSql = "SELECT bp.*, 
            COALESCE(NULLIF(TRIM(CONCAT_WS(' ', fp.title, fp.first_name, fp.last_name)), ''), u.name, bp.uid) AS supervisor_name,
            u.email AS faculty_email,
            fp.employee_no
            FROM btech_projects_guided bp
            LEFT JOIN users u ON bp.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON bp.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";

$params = [];
$types = '';

if ($filterType === 'Major' || $filterType === 'Minor') {
    $baseSql .= " AND bp.project_type = ?";
    $params[] = $filterType;
    $types .= 's';
}

if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
    $baseSql .= " AND bp.semester = ?";
    $params[] = $filterSemester;
    $types .= 's';
}

if ($filterYear !== '') {
    $baseSql .= " AND bp.academic_year = ?";
    $params[] = $filterYear;
    $types .= 's';
}

if ($filterSupervisor !== '') {
    $baseSql .= " AND bp.uid = ?";
    $params[] = $filterSupervisor;
    $types .= 's';
}

if ($search !== '') {
    $baseSql .= " AND (bp.project_name LIKE CONCAT('%',?,'%')
                  OR bp.student_name LIKE CONCAT('%',?,'%')
                  OR bp.class_section LIKE CONCAT('%',?,'%')
                  OR bp.uid LIKE CONCAT('%',?,'%')
                  OR u.name LIKE CONCAT('%',?,'%')
                  OR u.email LIKE CONCAT('%',?,'%')
                  OR fp.first_name LIKE CONCAT('%',?,'%')
                  OR fp.last_name LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY $sortColumn $sortDir, bp.id DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($baseSql);
    if (!$stmt) {
        die('Query preparation failed: ' . $conn->error);
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $result = $conn->query($baseSql);
    if (!$result) {
        die('Query failed: ' . $conn->error);
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — B.Tech Projects Guided | CSE Faculty Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="/style.css">
    <style>
        .admin-wrap {
            padding: 30px 34px;
        }

        .admin-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .admin-header h1 {
            font-family: 'Poppins', sans-serif;
            color: var(--navy-dark);
            font-size: 1.4rem;
            margin: 0;
        }

        .admin-header p {
            color: var(--muted);
            font-size: 0.85rem;
            margin-top: 4px;
            margin-bottom: 0;
        }

        .stats-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }

        .stat-mini {
            background: var(--white);
            border: 1px solid var(--border);
            border-left: 4px solid var(--navy);
            border-radius: 8px;
            padding: 14px 18px;
        }

        .stat-mini .value {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--navy-dark);
        }

        .stat-mini .label {
            font-size: 0.78rem;
            color: var(--muted);
            margin-top: 2px;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .search-form {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-form input[type="text"] {
            padding: 9px 13px;
            border: 1.5px solid var(--border);
            border-radius: 6px;
            font-size: 0.85rem;
            font-family: inherit;
            width: 220px;
            outline: none;
        }

        .search-form input[type="text"]:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(19, 42, 76, 0.1);
        }

        .search-form select {
            padding: 9px 10px;
            border: 1.5px solid var(--border);
            border-radius: 6px;
            font-size: 0.82rem;
            font-family: inherit;
            outline: none;
            background: #fff;
        }

        .btn-search,
        .btn-clear {
            padding: 9px 18px;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn-search {
            background: var(--navy);
            color: var(--white);
        }

        .btn-search:hover {
            background: var(--navy-dark);
        }

        .btn-clear {
            background: var(--white);
            color: var(--navy-dark);
            border: 1px solid var(--border);
        }

        .btn-clear:hover {
            background: var(--bg);
        }

        .btn-export {
            background: var(--gold);
            color: #1a1a1a;
            padding: 12px 26px;
            border-radius: 999px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            box-shadow: 0 3px 8px rgba(201, 150, 46, 0.35);
            transition: background 0.15s ease, transform 0.1s ease;
        }

        .btn-export:hover {
            background: var(--gold-light);
            transform: translateY(-1px);
        }

        .table-scroll {
            overflow-x: auto;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 4px 14px rgba(19, 42, 76, 0.05);
        }

        table.excel-table {
            border-collapse: collapse;
            width: 100%;
            font-size: 0.8rem;
            white-space: nowrap;
        }

        table.excel-table th {
            background: var(--navy-dark);
            color: var(--white);
            padding: 10px 14px;
            text-align: left;
            position: sticky;
            top: 0;
            font-weight: 600;
        }

        table.excel-table td {
            padding: 9px 14px;
            border-bottom: 1px solid var(--border);
            border-right: 1px solid #eef1f5;
            color: var(--ink);
        }

        table.excel-table tr:nth-child(even) td {
            background: #f8fafc;
        }

        table.excel-table tr:hover td {
            background: #eef3fb;
        }

        .faculty-cell {
            font-weight: 600;
            color: var(--navy-dark);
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

        .empty-state {
            padding: 60px 20px;
            text-align: center;
            color: var(--muted);
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php $currentPage = 'admin-btech-projects.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>B.Tech Projects Guided — All Submissions</h1>
                    <p>
                        <?= count($rows) ?> record
                        <?= count($rows) === 1 ? '' : 's' ?>
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : ' recorded across all faculty' ?>
                    </p>
                </div>
            </div>

            <!-- Mini Summary Cards -->
            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalProjects ?>
                    </div>
                    <div class="label">Total Projects Guided</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalFacultyGuiding ?>
                    </div>
                    <div class="label">Supervisors / Guides</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalMajor ?>
                    </div>
                    <div class="label">Major Projects</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalMinor ?>
                    </div>
                    <div class="label">Minor Projects</div>
                </div>
            </div>

            <!-- Toolbar with Search, Filters, Sorting, and Export -->
            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-btech-projects.php">
                    <input type="text" name="search" placeholder="Search supervisor, project, student..."
                        value="<?= htmlspecialchars($search) ?>">

                    <select name="supervisor">
                        <option value="">All Supervisors</option>
                        <?php foreach ($supervisorsList as $sup): ?>
                            <option value="<?= htmlspecialchars($sup['uid']) ?>" <?= $filterSupervisor === $sup['uid'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sup['full_name']) ?> (
                                <?= htmlspecialchars($sup['uid']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="project_type">
                        <option value="">All Types</option>
                        <option value="Major" <?= $filterType === 'Major' ? 'selected' : '' ?>>Major</option>
                        <option value="Minor" <?= $filterType === 'Minor' ? 'selected' : '' ?>>Minor</option>
                    </select>

                    <select name="semester">
                        <option value="">All Semesters</option>
                        <option value="Jan-Jun" <?= $filterSemester === 'Jan-Jun' ? 'selected' : '' ?>>Jan-Jun</option>
                        <option value="Jul-Dec" <?= $filterSemester === 'Jul-Dec' ? 'selected' : '' ?>>Jul-Dec</option>
                    </select>

                    <select name="year">
                        <option value="">All Years</option>
                        <?php foreach ($singleYears as $yr): ?>
                            <option value="<?= htmlspecialchars($yr) ?>" <?= $filterYear === $yr ? 'selected' : '' ?>>
                                <?= htmlspecialchars($yr) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added
                        </option>
                        <option value="project_name" <?= $sortBy === 'project_name' ? 'selected' : '' ?>>Sort: Project Name
                        </option>
                        <option value="supervisor" <?= $sortBy === 'supervisor' ? 'selected' : '' ?>>Sort: Supervisor
                        </option>
                        <option value="academic_year" <?= $sortBy === 'academic_year' ? 'selected' : '' ?>>Sort: Academic
                            Year</option>
                    </select>

                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>

                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $filterSupervisor !== '' || $filterType !== '' || $filterSemester !== '' || $filterYear !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-btech-projects.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>

                <?php
                $exportQuery = http_build_query([
                    'search' => $search,
                    'supervisor' => $filterSupervisor,
                    'project_type' => $filterType,
                    'semester' => $filterSemester,
                    'year' => $filterYear
                ]);
                ?>
                <a href="export-btech-projects.php<?= $exportQuery ? '?' . $exportQuery : '' ?>" class="btn-export">
                    &#8595; Export to Excel (CSV)
                </a>
            </div>

            <?php if (empty($rows)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' || $filterSupervisor !== '' || $filterType !== '' || $filterSemester !== '' || $filterYear !== '' ? 'No records match that filter.' : 'No B.Tech project records have been submitted yet.' ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="excel-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Supervisor</th>
                                <th>Supervisor UID</th>
                                <th>Project Name</th>
                                <th>Type</th>
                                <th>Semester</th>
                                <th>Academic Year</th>
                                <th>Class / Section</th>
                                <th>Student Name(s) [Roll No.]</th>
                                <th>Submitted On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($r['id']) ?>
                                    </td>
                                    <td class="faculty-cell">
                                        <?= htmlspecialchars($r['supervisor_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['uid']) ?>
                                    </td>
                                    <td><strong>
                                            <?= htmlspecialchars($r['project_name']) ?>
                                        </strong></td>
                                    <td>
                                        <span
                                            class="badge-type <?= $r['project_type'] === 'Major' ? 'badge-major' : 'badge-minor' ?>">
                                            <?= htmlspecialchars($r['project_type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['semester']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['academic_year'] ?? '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['class_section']) ?>
                                    </td>
                                    <td>
                                        <?= nl2br(htmlspecialchars($r['student_name'])) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['created_at']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>

</body>

</html>