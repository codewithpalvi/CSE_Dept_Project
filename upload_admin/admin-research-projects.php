<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'rp.id',
    'project_title' => 'rp.project_title',
    'sanctioned_date' => 'rp.sanctioned_date',
    'amount_sanctioned' => 'rp.amount_sanctioned',
    'duration' => 'rp.duration',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'rp.id';

$conn = getDbConnection();

// Summary metrics
$totalProjects = $conn->query('SELECT COUNT(*) AS c FROM research_projects')->fetch_assoc()['c'] ?? 0;
$totalFaculty = $conn->query('SELECT COUNT(DISTINCT uid) AS c FROM research_projects')->fetch_assoc()['c'] ?? 0;
$totalOngoing = $conn->query("SELECT COUNT(*) AS c FROM research_projects WHERE status = 'On Going'")->fetch_assoc()['c'] ?? 0;
$totalFunding = $conn->query('SELECT SUM(amount_sanctioned) AS s FROM research_projects')->fetch_assoc()['s'] ?? 0;
$totalWithProof = $conn->query("SELECT COUNT(*) AS c FROM research_projects WHERE project_file IS NOT NULL AND project_file != ''")->fetch_assoc()['c'] ?? 0;

// Base query joining users and faculty profiles
$baseSql = "SELECT rp.*, u.name AS faculty_name, u.email AS faculty_email,
                   fp.highest_qualification, fp.current_designation
            FROM research_projects rp
            LEFT JOIN users u ON rp.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON rp.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') 
                  OR rp.uid LIKE CONCAT('%',?,'%')
                  OR rp.project_title LIKE CONCAT('%',?,'%') 
                  OR rp.role LIKE CONCAT('%',?,'%')
                  OR rp.funding_agency LIKE CONCAT('%',?,'%')
                  OR rp.collaboration LIKE CONCAT('%',?,'%')
                  OR rp.team_members LIKE CONCAT('%',?,'%')
                  OR fp.highest_qualification LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($statusFilter !== '') {
    $baseSql .= " AND rp.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if ($roleFilter !== '') {
    $baseSql .= " AND rp.role = ?";
    $params[] = $roleFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (rp.project_file IS NOT NULL AND rp.project_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (rp.project_file IS NULL OR rp.project_file = '')";
}

$baseSql .= " ORDER BY $sortColumn $sortDir";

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
    <title>Admin — Research Projects | CSE Faculty Portal</title>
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
        }

        .admin-header p {
            color: var(--muted);
            font-size: 0.85rem;
            margin-top: 4px;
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
            width: 250px;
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

        .pdf-link {
            color: var(--navy);
            font-weight: 600;
            text-decoration: none;
            background: rgba(19, 42, 76, 0.06);
            padding: 4px 10px;
            border-radius: 5px;
        }

        .pdf-link:hover {
            text-decoration: underline;
        }

        .no-pdf {
            color: var(--muted);
            font-style: italic;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
        }

        .status-ongoing {
            background: #fff4e0;
            color: #9a6400;
        }

        .status-completed {
            background: #eafaf1;
            color: #1e7e45;
        }

        .status-submitted {
            background: #eaf1fb;
            color: #1c4e80;
        }

        .tag-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 0.72rem;
            font-weight: 600;
            background: #f1f5f9;
            color: var(--navy-dark);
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
        <?php $currentPage = 'admin-research-projects.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Research Projects — Department Overview</h1>
                    <p>
                        <?= count($rows) ?> record
                        <?= count($rows) === 1 ? '' : 's' ?>
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : ' recorded across department' ?>
                    </p>
                </div>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalProjects ?>
                    </div>
                    <div class="label">Total Research Projects</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalFaculty ?>
                    </div>
                    <div class="label">Contributing Faculty</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalOngoing ?>
                    </div>
                    <div class="label">Ongoing Projects</div>
                </div>
                <div class="stat-mini">
                    <div class="value">&#8377;
                        <?= number_format((float) $totalFunding, 2) ?>
                    </div>
                    <div class="label">Total Amount Sanctioned</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalWithProof ?>
                    </div>
                    <div class="label">With Proof Documents</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-research-projects.php">
                    <input type="text" name="search" placeholder="Search title, agency, PI, role, PhD..."
                        value="<?= htmlspecialchars($search) ?>">

                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="On Going" <?= $statusFilter === 'On Going' ? 'selected' : '' ?>>On Going</option>
                        <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="Submitted" <?= $statusFilter === 'Submitted' ? 'selected' : '' ?>>Submitted</option>
                    </select>

                    <select name="role">
                        <option value="">All Roles</option>
                        <option value="Principal Investigator" <?= $roleFilter === 'Principal Investigator' ? 'selected' : '' ?>>Principal Investigator</option>
                        <option value="Co-Investigator" <?= $roleFilter === 'Co-Investigator' ? 'selected' : '' ?>>
                            Co-Investigator</option>
                        <option value="Coordinator" <?= $roleFilter === 'Coordinator' ? 'selected' : '' ?>>Coordinator
                        </option>
                        <option value="Consultant" <?= $roleFilter === 'Consultant' ? 'selected' : '' ?>>Consultant
                        </option>
                    </select>

                    <select name="proof">
                        <option value="">Proof: All</option>
                        <option value="yes" <?= $proofFilter === 'yes' ? 'selected' : '' ?>>With PDF Document</option>
                        <option value="no" <?= $proofFilter === 'no' ? 'selected' : '' ?>>Without PDF</option>
                    </select>

                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added
                        </option>
                        <option value="project_title" <?= $sortBy === 'project_title' ? 'selected' : '' ?>>Sort: Project
                            Title</option>
                        <option value="sanctioned_date" <?= $sortBy === 'sanctioned_date' ? 'selected' : '' ?>>Sort:
                            Sanction Date</option>
                        <option value="amount_sanctioned" <?= $sortBy === 'amount_sanctioned' ? 'selected' : '' ?>>Sort:
                            Amount</option>
                        <option value="duration" <?= $sortBy === 'duration' ? 'selected' : '' ?>>Sort: Duration</option>
                    </select>

                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>

                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $statusFilter !== '' || $roleFilter !== '' || $proofFilter !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-research-projects.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>

                <?php
                $exportQuery = http_build_query([
                    'search' => $search,
                    'status' => $statusFilter,
                    'role' => $roleFilter,
                    'proof' => $proofFilter
                ]);
                ?>
                <a href="export-research-projects.php<?= $exportQuery ? '?' . $exportQuery : '' ?>" class="btn-export">⬇
                    Export to Excel (CSV)</a>
            </div>

            <?php if (empty($rows)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' || $statusFilter !== '' || $roleFilter !== '' || $proofFilter !== '' ? 'No research projects match your filters.' : 'No research projects recorded yet.' ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="excel-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Faculty Name</th>
                                <th>Faculty UID</th>
                                <th>Qualification</th>
                                <th>Project Title</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Amount Sanctioned (&#8377;)</th>
                                <th>Sanctioned Date</th>
                                <th>Duration</th>
                                <th>Funding Agency</th>
                                <th>Team Member(s)</th>
                                <th>Collaboration</th>
                                <th>Proof Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $statusClass = 'status-submitted';
                                if ($r['status'] === 'On Going')
                                    $statusClass = 'status-ongoing';
                                if ($r['status'] === 'Completed')
                                    $statusClass = 'status-completed';
                                ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($r['id']) ?>
                                    </td>
                                    <td class="faculty-cell">
                                        <?= htmlspecialchars($r['faculty_name'] ?? $r['uid']) ?>
                                    </td>
                                    <td><code><?= htmlspecialchars($r['uid']) ?></code></td>
                                    <td><span class="tag-pill">
                                            <?= htmlspecialchars($r['highest_qualification'] ?: '—') ?>
                                        </span></td>
                                    <td><strong>
                                            <?= htmlspecialchars($r['project_title']) ?>
                                        </strong></td>
                                    <td>
                                        <?= htmlspecialchars($r['role']) ?>
                                    </td>
                                    <td><span class="status-pill <?= $statusClass ?>">
                                            <?= htmlspecialchars($r['status']) ?>
                                        </span></td>
                                    <td>
                                        <?= !empty($r['amount_sanctioned']) && $r['amount_sanctioned'] > 0 ? number_format((float) $r['amount_sanctioned'], 2) : '—' ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['sanctioned_date']) ?>
                                    </td>
                                    <td>
                                        <?= !empty($r['duration']) ? htmlspecialchars($r['duration']) . ' mo' : '—' ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['funding_agency'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['team_members'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['collaboration'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['project_file'])): ?>
                                            <a class="pdf-link"
                                                href="/uploads/research-projects/<?= urlencode($r['project_file']) ?>"
                                                target="_blank">&#128196; View PDF</a>
                                        <?php else: ?>
                                            <span class="no-pdf">None</span>
                                        <?php endif; ?>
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