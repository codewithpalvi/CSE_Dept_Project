<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'gf.created_at',
    'faculty_name' => 'gf.faculty_name',
    'event_name' => 'gf.event_name',
    'level' => 'gf.level',
    'duration' => 'gf.duration',
    'funding_agency' => 'gf.funding_agency',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'gf.created_at';

$conn = getDbConnection();

// Summary statistics for cards
$totalGrants = $conn->query('SELECT COUNT(*) AS c FROM grants_fetched')->fetch_assoc()['c'];
$totalContributors = $conn->query('SELECT COUNT(DISTINCT uid) AS c FROM grants_fetched')->fetch_assoc()['c'];
$totalNational = $conn->query("SELECT COUNT(*) AS c FROM grants_fetched WHERE level = 'National' OR level = 'International'")->fetch_assoc()['c'];

$baseSql = "SELECT gf.*, u.name AS fallback_name, u.email AS faculty_email
            FROM grants_fetched gf
            LEFT JOIN users u ON gf.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (gf.faculty_name LIKE CONCAT('%',?,'%') 
                  OR gf.uid LIKE CONCAT('%',?,'%')
                  OR gf.event_name LIKE CONCAT('%',?,'%') 
                  OR gf.level LIKE CONCAT('%',?,'%')
                  OR gf.funding_agency LIKE CONCAT('%',?,'%') 
                  OR u.email LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 6; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$baseSql .= " ORDER BY $sortColumn $sortDir";

if ($search !== '') {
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
    <title>Admin — Grants Fetched | CSE Faculty Portal</title>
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            width: 280px;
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

        .btn-export:active {
            transform: translateY(0);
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

        .empty-state {
            padding: 60px 20px;
            text-align: center;
            color: var(--muted);
        }

        .status-pill {
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #eef1f5;
            color: var(--navy-dark);
        }

        .status-national {
            background: #e6f6ea;
            color: #1e7e45;
        }

        .status-international {
            background: #fff4d6;
            color: #8a6d00;
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php $currentPage = 'admin-grants-fetched.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Grants Fetched — All Submissions</h1>
                    <p>
                        <?= count($rows) ?>
                        record
                        <?= count($rows) === 1 ? '' : 's' ?>
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : ' submitted by faculty' ?>
                    </p>
                </div>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalGrants ?>
                    </div>
                    <div class="label">Total Grant Records</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalContributors ?>
                    </div>
                    <div class="label">Contributing Faculty</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalNational ?>
                    </div>
                    <div class="label">National / Int. Level</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-grants-fetched.php">
                    <input type="text" name="search" placeholder="Search title, event, agency, faculty..."
                        value="<?= htmlspecialchars($search) ?>">
                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added
                        </option>
                        <option value="faculty_name" <?= $sortBy === 'faculty_name' ? 'selected' : '' ?>>Sort: Faculty Name
                        </option>
                        <option value="event_name" <?= $sortBy === 'event_name' ? 'selected' : '' ?>>Sort: Event Name
                        </option>
                        <option value="level" <?= $sortBy === 'level' ? 'selected' : '' ?>>Sort: Level</option>
                        <option value="duration" <?= $sortBy === 'duration' ? 'selected' : '' ?>>Sort: Duration</option>
                        <option value="funding_agency" <?= $sortBy === 'funding_agency' ? 'selected' : '' ?>>Sort: Funding
                            Agency</option>
                    </select>
                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>
                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-grants-fetched.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>
                <a href="export-grants-fetched.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"
                    class="btn-export">&#8595; Export to Excel (CSV)</a>
            </div>

            <?php if (empty($rows)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' ? 'No records match that search.' : 'No grant records have been submitted yet.' ?>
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
                                <th>Level</th>
                                <th>Event Name</th>
                                <th>Duration</th>
                                <th>Funding Agency</th>
                                <th>Proof</th>
                                <th>Submitted On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $statusClass = 'status-pill';
                                if (strtolower($r['level']) === 'national')
                                    $statusClass .= ' status-national';
                                if (strtolower($r['level']) === 'international')
                                    $statusClass .= ' status-international';
                                ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($r['id']) ?>
                                    </td>
                                    <td class="faculty-cell">
                                        <?= htmlspecialchars($r['faculty_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['uid']) ?>
                                    </td>
                                    <td><span class="<?= $statusClass ?>">
                                            <?= htmlspecialchars($r['level']) ?>
                                        </span></td>
                                    <td>
                                        <?= htmlspecialchars($r['event_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['duration']) ?> days
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['funding_agency']) ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['document_file'])): ?>
                                            <a class="pdf-link" href="/uploads/grants-fetched/<?= urlencode($r['document_file']) ?>"
                                                target="_blank">View PDF</a>
                                        <?php else: ?>
                                            <span style="color:var(--muted); font-style:italic;">None</span>
                                        <?php endif; ?>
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