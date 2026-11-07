<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'fs.created_at',
    'fellowship_for' => 'fs.fellowship_for',
    'amount' => 'fs.amount',
    'start_date' => 'fs.start_date',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'fs.created_at';

$conn = getDbConnection();

// Summary metrics
$totalRecords = $conn->query('SELECT COUNT(*) AS c FROM fellowship_scholarship')->fetch_assoc()['c'];
$totalFaculty = $conn->query('SELECT COUNT(DISTINCT uid) AS c FROM fellowship_scholarship')->fetch_assoc()['c'];
$totalFellowships = $conn->query("SELECT COUNT(*) AS c FROM fellowship_scholarship WHERE type = 'Fellowship'")->fetch_assoc()['c'];
$totalWithProof = $conn->query("SELECT COUNT(*) AS c FROM fellowship_scholarship WHERE document_file IS NOT NULL AND document_file != ''")->fetch_assoc()['c'];

// Base query joining users and faculty profiles for qualifications
$baseSql = "SELECT fs.*, u.name AS faculty_name, u.email AS faculty_email,
                   fp.highest_qualification, fp.current_designation
            FROM fellowship_scholarship fs
            LEFT JOIN users u ON fs.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON fs.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') 
                  OR fs.uid LIKE CONCAT('%',?,'%')
                  OR fs.fellowship_for LIKE CONCAT('%',?,'%') 
                  OR fs.awarded_by LIKE CONCAT('%',?,'%')
                  OR fs.type LIKE CONCAT('%',?,'%')
                  OR fp.highest_qualification LIKE CONCAT('%',?,'%')
                  OR fp.current_designation LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 7; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($typeFilter !== '') {
    $baseSql .= " AND fs.type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (fs.document_file IS NOT NULL AND fs.document_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (fs.document_file IS NULL OR fs.document_file = '')";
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
    <title>Admin — Fellowship &amp; Scholarship | CSE Faculty Portal</title>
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
            width: 270px;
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

        .tag-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 0.72rem;
            font-weight: 600;
            background: #f1f5f9;
            color: var(--navy-dark);
        }

        .tag-fellowship {
            background: #eaf1fb;
            color: #1c4e80;
        }

        .tag-scholarship {
            background: #eafaf1;
            color: #1e7e45;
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
        <?php $currentPage = 'admin-fellowship-scholarship.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Fellowship &amp; Scholarship — Submissions</h1>
                    <p>
                        <?= count($rows) ?>
                        record
                        <?= count($rows) === 1 ? '' : 's' ?>
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : ' recorded department-wide' ?>
                    </p>
                </div>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalRecords ?>
                    </div>
                    <div class="label">Total Records</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalFaculty ?>
                    </div>
                    <div class="label">Faculty Awardees</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalFellowships ?>
                    </div>
                    <div class="label">Fellowships</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalWithProof ?>
                    </div>
                    <div class="label">With Proof Document</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-fellowship-scholarship.php">
                    <input type="text" name="search" placeholder="Search faculty, title, agency, PhD..."
                        value="<?= htmlspecialchars($search) ?>">

                    <select name="type">
                        <option value="">All Types</option>
                        <option value="Fellowship" <?= $typeFilter === 'Fellowship' ? 'selected' : '' ?>>Fellowship
                        </option>
                        <option value="Scholarship" <?= $typeFilter === 'Scholarship' ? 'selected' : '' ?>>Scholarship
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
                        <option value="fellowship_for" <?= $sortBy === 'fellowship_for' ? 'selected' : '' ?>>Sort:
                            Fellowship Name</option>
                        <option value="amount" <?= $sortBy === 'amount' ? 'selected' : '' ?>>Sort: Amount</option>
                        <option value="start_date" <?= $sortBy === 'start_date' ? 'selected' : '' ?>>Sort: Date</option>
                    </select>

                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>

                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $typeFilter !== '' || $proofFilter !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-fellowship-scholarship.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>

                <?php
                $exportQuery = http_build_query([
                    'search' => $search,
                    'type' => $typeFilter,
                    'proof' => $proofFilter
                ]);
                ?>
                <a href="export-fellowship-scholarship.php<?= $exportQuery ? '?' . $exportQuery : '' ?>"
                    class="btn-export">⬇ Export to Excel (CSV)</a>
            </div>

            <?php if (empty($rows)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' || $typeFilter !== '' || $proofFilter !== '' ? 'No records match your filters.' : 'No fellowship or scholarship records recorded yet.' ?>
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
                                <th>Fellowship / Scholarship For</th>
                                <th>Type</th>
                                <th>Awarded By</th>
                                <th>Amount (&#8377;)</th>
                                <th>Duration / Dates</th>
                                <th>Proof Document</th>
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
                                        <?= htmlspecialchars($r['faculty_name'] ?? $r['uid']) ?>
                                    </td>
                                    <td><code><?= htmlspecialchars($r['uid']) ?></code></td>
                                    <td><span class="tag-pill">
                                            <?= htmlspecialchars($r['highest_qualification'] ?: '—') ?>
                                        </span></td>
                                    <td><strong>
                                            <?= htmlspecialchars($r['fellowship_for']) ?>
                                        </strong></td>
                                    <td>
                                        <span
                                            class="tag-pill <?= $r['type'] === 'Fellowship' ? 'tag-fellowship' : 'tag-scholarship' ?>">
                                            <?= htmlspecialchars($r['type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['awarded_by'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= !empty($r['amount']) && $r['amount'] > 0 ? number_format((float) $r['amount'], 2) : '—' ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['start_date']) ?>
                                        <?= !empty($r['end_date']) ? ' to ' . htmlspecialchars($r['end_date']) : '' ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['document_file'])): ?>
                                            <a class="pdf-link"
                                                href="/uploads/fellowship-scholarship/<?= urlencode($r['document_file']) ?>"
                                                target="_blank">&#128196; View PDF</a>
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