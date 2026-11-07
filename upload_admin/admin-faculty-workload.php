<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterYear = trim($_GET['year'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'first_name' => 'fp.first_name',
    'employee_no' => 'fp.employee_no',
    'total_workloads' => 'total_workloads',
    'created_at' => 'fp.created_at',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'fp.created_at';

$conn = getDbConnection();

// Summary stats
$totalEntries = 0;
$totalFaculty = 0;

$countRes = $conn->query("SELECT COUNT(*) AS total_count, COUNT(DISTINCT uid) AS faculty_count FROM faculty_workload");
if ($countRes && ($row = $countRes->fetch_assoc())) {
    $totalEntries = (int) $row['total_count'];
    $totalFaculty = (int) $row['faculty_count'];
}

// Fetch distinct recorded years
$dbRecordedYears = [];
$yearQuery = $conn->query("SELECT DISTINCT academic_year FROM faculty_workload WHERE academic_year IS NOT NULL AND academic_year != ''");
if ($yearQuery) {
    while ($yRow = $yearQuery->fetch_assoc()) {
        $dbRecordedYears[] = $yRow['academic_year'];
    }
}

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

$sql = "SELECT fp.*, COUNT(fw.id) AS total_workloads
        FROM faculty_profiles fp
        INNER JOIN faculty_workload fw ON fp.uid = fw.uid
        WHERE 1=1";

$params = [];
$types = '';

if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
    $sql .= " AND fw.semester = ?";
    $params[] = $filterSemester;
    $types .= 's';
}

if ($filterYear !== '') {
    $sql .= " AND fw.academic_year = ?";
    $params[] = $filterYear;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (fp.first_name LIKE CONCAT('%',?,'%') OR fp.last_name LIKE CONCAT('%',?,'%')
              OR fp.employee_no LIKE CONCAT('%',?,'%') OR fp.email LIKE CONCAT('%',?,'%')
              OR fw.course1_code LIKE CONCAT('%',?,'%') OR fw.course1_title LIKE CONCAT('%',?,'%')
              OR fw.course2_code LIKE CONCAT('%',?,'%') OR fw.course2_title LIKE CONCAT('%',?,'%')
              OR fw.batch_section LIKE CONCAT('%',?,'%') OR fw.course1_batch LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 10; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$sql .= " GROUP BY fp.uid ORDER BY $sortColumn $sortDir";

$profiles = [];
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $profiles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
} else {
    $res = $conn->query($sql);
    if ($res) {
        $profiles = $res->fetch_all(MYSQLI_ASSOC);
    }
}

foreach ($profiles as &$p) {
    $pSql = "SELECT * FROM faculty_workload WHERE uid = ?";
    $pParams = [$p['uid']];
    $pTypes = 's';

    if ($filterSemester === 'Jan-Jun' || $filterSemester === 'Jul-Dec') {
        $pSql .= " AND semester = ?";
        $pParams[] = $filterSemester;
        $pTypes .= 's';
    }

    if ($filterYear !== '') {
        $pSql .= " AND academic_year = ?";
        $pParams[] = $filterYear;
        $pTypes .= 's';
    }

    if ($search !== '') {
        $pSql .= " AND (course1_code LIKE CONCAT('%',?,'%') OR course1_title LIKE CONCAT('%',?,'%')
                  OR course2_code LIKE CONCAT('%',?,'%') OR course2_title LIKE CONCAT('%',?,'%')
                  OR batch_section LIKE CONCAT('%',?,'%') OR course1_batch LIKE CONCAT('%',?,'%'))";
        for ($k = 0; $k < 6; $k++) {
            $pParams[] = $search;
            $pTypes .= 's';
        }
    }

    $pSql .= " ORDER BY academic_year DESC, semester DESC, id DESC";

    $pStmt = $conn->prepare($pSql);
    if ($pStmt) {
        $pStmt->bind_param($pTypes, ...$pParams);
        $pStmt->execute();
        $p['workloads'] = $pStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $pStmt->close();
    } else {
        $p['workloads'] = [];
    }
}
unset($p);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Faculty Workload | CSE Faculty Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="/style.css">
    <style>
        .admin-wrap { padding: 30px 34px; }
        .admin-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; flex-wrap: wrap; gap: 12px; }
        .admin-header h1 { font-family: 'Poppins', sans-serif; color: var(--navy-dark); font-size: 1.4rem; }
        .admin-header p { color: var(--muted); font-size: 0.85rem; margin-top: 4px; }
        .stats-strip { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 20px; }
        .stat-mini { background: var(--white); border: 1px solid var(--border); border-left: 4px solid var(--navy); border-radius: 8px; padding: 14px 18px; }
        .stat-mini .value { font-family: 'Poppins', sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--navy-dark); }
        .stat-mini .label { font-size: 0.78rem; color: var(--muted); margin-top: 2px; }
        .toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .search-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .search-form input[type="text"] { padding: 9px 13px; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.85rem; font-family: inherit; width: 250px; outline: none; }
        .search-form select { padding: 9px 10px; border: 1.5px solid var(--border); border-radius: 6px; font-size: 0.82rem; font-family: inherit; outline: none; background: #fff; }
        .btn-search, .btn-clear, .btn-export { padding: 9px 18px; border-radius: 6px; font-family: 'Poppins', sans-serif; font-size: 0.82rem; font-weight: 600; text-decoration: none; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        .btn-search { background: var(--navy); color: var(--white); }
        .btn-clear { background: var(--white); color: var(--navy-dark); border: 1px solid var(--border); }
        .btn-export { background: var(--gold); color: var(--navy-dark); }
        .faculty-card { background: var(--white); border: 1px solid var(--border); border-radius: 10px; margin-bottom: 16px; overflow: hidden; box-shadow: 0 3px 10px rgba(19, 42, 76, 0.04); }
        .faculty-card-header { display: flex; gap: 16px; padding: 16px 20px; background: #f8fafc; border-bottom: 1px solid var(--border); align-items: center; }
        .faculty-photo { width: 56px; height: 56px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border); background: var(--bg); }
        .faculty-photo-placeholder { width: 56px; height: 56px; border-radius: 8px; background: var(--bg); border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; color: var(--muted); font-size: 22px; }
        .faculty-name { font-family: 'Poppins', sans-serif; font-weight: 700; color: var(--navy-dark); font-size: 1rem; }
        .faculty-sub { font-size: 0.8rem; color: var(--muted); margin-top: 2px; }
        .badge-group { margin-left: auto; display: flex; gap: 8px; align-items: center; }
        .faculty-badge { background: var(--navy); color: var(--white); font-size: 0.72rem; font-weight: 600; padding: 4px 10px; border-radius: 12px; }
        .hours-badge { background: #0284c7; color: #ffffff; font-size: 0.72rem; font-weight: 600; padding: 4px 10px; border-radius: 12px; }
        .faculty-body { padding: 16px 20px; }
        .proj-table-container { border: 1px solid #d1d5db; border-radius: 6px; overflow-x: auto; }
        table.inner-table { width: 100%; border-collapse: collapse; font-size: 0.8rem; background: #ffffff; }
        table.inner-table th { background: #f8fafc; color: var(--navy-dark); padding: 9px 12px; text-align: left; font-weight: 600; border: 1px solid #d1d5db; white-space: nowrap; }
        table.inner-table td { padding: 8px 12px; border: 1px solid #d1d5db; color: var(--ink); vertical-align: top; }
        .course-subrow { padding: 4px 0; border-bottom: 1px solid #f1f5f9; }
        .course-subrow:last-child { border-bottom: none; }
        .empty-state { padding: 60px 20px; text-align: center; color: var(--muted); background: var(--white); border: 1px solid var(--border); border-radius: 10px; }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php
        $currentPage = 'admin-faculty-workload.php';
        include __DIR__ . '/admin-sidebar.php';
        ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Faculty Workload</h1>
                    <p>
                        <?= count($profiles) ?> faculty member<?= count($profiles) === 1 ? '' : 's' ?> found
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : '' ?>
                    </p>
                </div>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalFaculty ?></div>
                    <div class="label">Faculty Members with Workload</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalEntries ?></div>
                    <div class="label">Total Workload Records</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-faculty-workload.php">
                    <input type="text" name="search" placeholder="Search faculty, course code, title, batch..."
                        value="<?= htmlspecialchars($search) ?>">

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
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added</option>
                        <option value="first_name" <?= $sortBy === 'first_name' ? 'selected' : '' ?>>Sort: Faculty Name</option>
                        <option value="employee_no" <?= $sortBy === 'employee_no' ? 'selected' : '' ?>>Sort: Employee No.</option>
                        <option value="total_workloads" <?= $sortBy === 'total_workloads' ? 'selected' : '' ?>>Sort: Workload Count</option>
                    </select>

                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>

                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $filterSemester !== '' || $filterYear !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-faculty-workload.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>

                <?php
                $exportQuery = http_build_query([
                    'search' => $search,
                    'semester' => $filterSemester,
                    'year' => $filterYear
                ]);
                ?>
                <a href="export-faculty-workload.php<?= $exportQuery ? '?' . $exportQuery : '' ?>" class="btn-export">
                    ⬇ Export to Excel (CSV)
                </a>
            </div>

            <?php if (empty($profiles)): ?>
                <div class="empty-state">
                    <?= $search !== '' || $filterSemester !== '' || $filterYear !== '' ? 'No faculty workload records match the specified filters.' : 'No faculty workload records have been recorded yet.' ?>
                </div>
            <?php else: ?>
                <?php foreach ($profiles as $p): ?>
                    <div class="faculty-card">
                        <div class="faculty-card-header">
                            <?php if (!empty($p['profile_photo'])): ?>
                                <img class="faculty-photo" src="/uploads/profiles/<?= urlencode($p['profile_photo']) ?>" alt="">
                            <?php else: ?>
                                <div class="faculty-photo-placeholder">&#128100;</div>
                            <?php endif; ?>
                            <div>
                                <div class="faculty-name">
                                    <?= htmlspecialchars(($p['title'] ?? '') . ' ' . $p['first_name'] . ' ' . $p['last_name']) ?>
                                </div>
                                <div class="faculty-sub">
                                    <?= htmlspecialchars($p['email']) ?> · Employee No:
                                    <?= htmlspecialchars($p['employee_no'] ?: '—') ?> · UID: <?= htmlspecialchars($p['uid']) ?>
                                </div>
                            </div>
                            <div class="badge-group">
                                <span class="faculty-badge"><?= htmlspecialchars($p['current_designation'] ?: 'Faculty') ?></span>
                                <span class="hours-badge"><?= (int) $p['total_workloads'] ?> Records</span>
                            </div>
                        </div>

                        <div class="faculty-body">
                            <div class="proj-table-container">
                                <table class="inner-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 4%;">S.NO.</th>
                                            <th style="width: 8%;">Semester</th>
                                            <th style="width: 8%;">Year</th>
                                            <th>Course Code &amp; Title</th>
                                            <th style="width: 10%;">Hours/Wk</th>
                                            <th style="width: 16%;">Batch / Section</th>
                                            <th style="width: 16%;">Result</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($p['workloads'])): ?>
                                            <tr>
                                                <td colspan="7" style="text-align:center; color:var(--muted); padding: 12px;">
                                                    No workload records match the filter criteria for this faculty.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($p['workloads'] as $i => $w): ?>
                                                <tr>
                                                    <td><?= $i + 1 ?></td>
                                                    <td><?= htmlspecialchars($w['semester']) ?></td>
                                                    <td><?= htmlspecialchars($w['academic_year']) ?></td>
                                                    <td>
                                                        <div class="course-subrow">
                                                            <strong><?= htmlspecialchars($w['course1_code'] ?: ($w['course_code'] ?? '—')) ?></strong>:
                                                            <?= htmlspecialchars($w['course1_title'] ?: ($w['course_title'] ?? '—')) ?>
                                                        </div>
                                                        <?php if (!empty($w['course2_code'])): ?>
                                                            <div class="course-subrow" style="color: #475569;">
                                                                <strong><?= htmlspecialchars($w['course2_code']) ?></strong>: <?= htmlspecialchars($w['course2_title']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course3_code'])): ?>
                                                            <div class="course-subrow" style="color: #475569;">
                                                                <strong><?= htmlspecialchars($w['course3_code']) ?></strong>: <?= htmlspecialchars($w['course3_title']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course4_code'])): ?>
                                                            <div class="course-subrow" style="color: #475569;">
                                                                <strong><?= htmlspecialchars($w['course4_code']) ?></strong>: <?= htmlspecialchars($w['course4_title']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="course-subrow"><?= htmlspecialchars((string) ($w['course1_hours'] ?: $w['hours_per_week'])) ?> hrs</div>
                                                        <?php if (!empty($w['course2_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars((string) ($w['course2_hours'] ?? '—')) ?> hrs</div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course3_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars((string) ($w['course3_hours'] ?? '—')) ?> hrs</div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course4_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars((string) ($w['course4_hours'] ?? '—')) ?> hrs</div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="course-subrow"><?= htmlspecialchars($w['course1_batch'] ?: ($w['batch_section'] ?? '—')) ?></div>
                                                        <?php if (!empty($w['course2_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars($w['course2_batch'] ?: '—') ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course3_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars($w['course3_batch'] ?: '—') ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course4_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars($w['course4_batch'] ?: '—') ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="course-subrow"><?= htmlspecialchars($w['course1_result'] ?: ($w['result'] ?? '—')) ?></div>
                                                        <?php if (!empty($w['course2_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars($w['course2_result'] ?: '—') ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course3_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars($w['course3_result'] ?: '—') ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($w['course4_code'])): ?>
                                                            <div class="course-subrow"><?= htmlspecialchars($w['course4_result'] ?: '—') ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>

</body>

</html>