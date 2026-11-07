<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'a.created_at',
    'award_name' => 'a.award_name',
    'award_level' => 'a.award_level',
    'award_date' => 'a.award_date',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'a.created_at';

$conn = getDbConnection();

// Summary stats
$totalAwards = $conn->query('SELECT COUNT(*) AS c FROM awards_honors')->fetch_assoc()['c'];
$totalContributors = $conn->query('SELECT COUNT(DISTINCT uid) AS c FROM awards_honors')->fetch_assoc()['c'];
$totalInternational = $conn->query("SELECT COUNT(*) AS c FROM awards_honors WHERE award_level = 'International'")->fetch_assoc()['c'];
$totalWithProof = $conn->query("SELECT COUNT(*) AS c FROM awards_honors WHERE document_file IS NOT NULL AND document_file != ''")->fetch_assoc()['c'];

$baseSql = "SELECT a.*, u.name AS faculty_name
            FROM awards_honors a
            LEFT JOIN users u ON a.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') OR a.uid LIKE CONCAT('%',?,'%')
                  OR a.award_name LIKE CONCAT('%',?,'%') OR a.awarding_agency LIKE CONCAT('%',?,'%')
                  OR a.award_level LIKE CONCAT('%',?,'%') OR a.description LIKE CONCAT('%',?,'%'))";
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
    <title>Admin — Awards &amp; Honors | CSE Faculty Portal</title>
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

        .no-pdf {
            color: var(--muted);
            font-style: italic;
        }

        .empty-state {
            padding: 60px 20px;
            text-align: center;
            color: var(--muted);
        }

        .level-pill {
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .level-international {
            background: #e6f6ea;
            color: #1e7e45;
        }

        .level-national {
            background: #fff4d6;
            color: #8a6d00;
        }

        .level-other {
            background: #eef1f5;
            color: var(--muted);
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php $currentPage = 'admin-awards.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Awards &amp; Honors — All Submissions</h1>
                    <p>
                        <?= count($rows) ?> record
                        <?= count($rows) === 1 ? '' : 's' ?>
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : ' submitted by faculty' ?>
                    </p>
                </div>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalAwards ?>
                    </div>
                    <div class="label">Total Awards Recorded</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalContributors ?>
                    </div>
                    <div class="label">Contributing Faculty</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalInternational ?>
                    </div>
                    <div class="label">International Level</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalWithProof ?>
                    </div>
                    <div class="label">With Proof Document</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-awards.php">
                    <input type="text" name="search" placeholder="Search award name, agency, level, faculty name..."
                        value="<?= htmlspecialchars($search) ?>">
                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added
                        </option>
                        <option value="award_name" <?= $sortBy === 'award_name' ? 'selected' : '' ?>>Sort: Award Name
                        </option>
                        <option value="award_level" <?= $sortBy === 'award_level' ? 'selected' : '' ?>>Sort: Level</option>
                        <option value="award_date" <?= $sortBy === 'award_date' ? 'selected' : '' ?>>Sort: Award Date
                        </option>
                    </select>
                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>
                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-awards.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>
                <a href="export-awards-honors.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"
                    class="btn-export">⬇ Export to Excel (CSV)</a>
            </div>

            <?php if (empty($rows)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' ? 'No records match that search.' : 'No award records have been submitted yet.' ?>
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
                                <th>Award / Honor Name</th>
                                <th>Level</th>
                                <th>Awarding Agency</th>
                                <th>Award Date</th>
                                <th>Description</th>
                                <th>Proof</th>
                                <th>Submitted On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $levelClass = 'level-other';
                                if ($r['award_level'] === 'International')
                                    $levelClass = 'level-international';
                                if ($r['award_level'] === 'National')
                                    $levelClass = 'level-national';
                                ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($r['id']) ?>
                                    </td>
                                    <td class="faculty-cell">
                                        <?= htmlspecialchars($r['faculty_name'] ?? $r['uid']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['uid']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['award_name']) ?>
                                    </td>
                                    <td><span class="level-pill <?= $levelClass ?>">
                                            <?= htmlspecialchars($r['award_level']) ?>
                                        </span></td>
                                    <td>
                                        <?= htmlspecialchars($r['awarding_agency']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['award_date']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['description'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['document_file'])): ?>
                                            <a class="pdf-link" href="/uploads/awards/<?= urlencode($r['document_file']) ?>"
                                                target="_blank">View PDF</a>
                                        <?php else: ?>
                                            <span class="no-pdf">None</span>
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