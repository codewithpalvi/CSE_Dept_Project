<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$levelFilter = trim($_GET['level'] ?? '');
$invFilter = trim($_GET['invited_deputed'] ?? '');
$proofFilter = trim($_GET['proof'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'pa.created_at',
    'program_title' => 'pa.program_title',
    'start_date' => 'pa.start_date',
    'your_role' => 'pa.your_role',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'pa.created_at';

$conn = getDbConnection();

// Summary metrics
$totalAttended = $conn->query('SELECT COUNT(*) AS c FROM programs_attended')->fetch_assoc()['c'];
$totalFaculty = $conn->query('SELECT COUNT(DISTINCT uid) AS c FROM programs_attended')->fetch_assoc()['c'];
$totalConferences = $conn->query("SELECT COUNT(*) AS c FROM programs_attended WHERE program_type = 'Conference'")->fetch_assoc()['c'];
$totalWithProof = $conn->query("SELECT COUNT(*) AS c FROM programs_attended WHERE document_file IS NOT NULL AND document_file != ''")->fetch_assoc()['c'];

// Base query joining users and faculty profiles
$baseSql = "SELECT pa.*, u.name AS faculty_name, u.email AS faculty_email,
                   fp.highest_qualification, fp.current_designation
            FROM programs_attended pa
            LEFT JOIN users u ON pa.uid = u.uid COLLATE utf8mb4_unicode_ci
            LEFT JOIN faculty_profiles fp ON pa.uid = fp.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') 
                  OR pa.uid LIKE CONCAT('%',?,'%')
                  OR pa.program_title LIKE CONCAT('%',?,'%') 
                  OR pa.event_organizer LIKE CONCAT('%',?,'%')
                  OR pa.venue LIKE CONCAT('%',?,'%')
                  OR pa.your_role LIKE CONCAT('%',?,'%')
                  OR pa.invited_deputed LIKE CONCAT('%',?,'%')
                  OR fp.highest_qualification LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

if ($typeFilter !== '') {
    $baseSql .= " AND pa.program_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($levelFilter !== '') {
    $baseSql .= " AND pa.level = ?";
    $params[] = $levelFilter;
    $types .= 's';
}

if ($invFilter !== '') {
    $baseSql .= " AND pa.invited_deputed = ?";
    $params[] = $invFilter;
    $types .= 's';
}

if ($proofFilter === 'yes') {
    $baseSql .= " AND (pa.document_file IS NOT NULL AND pa.document_file != '')";
} elseif ($proofFilter === 'no') {
    $baseSql .= " AND (pa.document_file IS NULL OR pa.document_file = '')";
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
    <title>Admin — Events Attended | CSE Faculty Portal</title>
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
            width: 240px;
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
        <?php $currentPage = 'admin-events-attended.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Events &amp; Programs Attended — Department Overview</h1>
                    <p><?= count($rows) ?>
                        record<?= count($rows) === 1 ? '' : 's' ?><?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : ' recorded department-wide' ?>
                    </p>
                </div>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalAttended ?></div>
                    <div class="label">Total Programs Attended</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalFaculty ?></div>
                    <div class="label">Participating Faculty</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalConferences ?></div>
                    <div class="label">Conferences Attended</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalWithProof ?></div>
                    <div class="label">With Proof Documents</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-events-attended.php">
                    <input type="text" name="search" placeholder="Search faculty, title, role, venue, PhD..."
                        value="<?= htmlspecialchars($search) ?>">

                    <select name="type">
                        <option value="">All Types</option>
                        <option value="Conference" <?= $typeFilter === 'Conference' ? 'selected' : '' ?>>Conference
                        </option>
                        <option value="Seminar" <?= $typeFilter === 'Seminar' ? 'selected' : '' ?>>Seminar</option>
                        <option value="Training" <?= $typeFilter === 'Training' ? 'selected' : '' ?>>Training</option>
                        <option value="Faculty Development Program" <?= $typeFilter === 'Faculty Development Program' ? 'selected' : '' ?>>Faculty Development Program</option>
                        <option value="Workshop" <?= $typeFilter === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                        <option value="Short Term Course" <?= $typeFilter === 'Short Term Course' ? 'selected' : '' ?>>
                            Short Term Course</option>
                    </select>

                    <select name="level">
                        <option value="">All Levels</option>
                        <option value="State" <?= $levelFilter === 'State' ? 'selected' : '' ?>>State</option>
                        <option value="National" <?= $levelFilter === 'National' ? 'selected' : '' ?>>National</option>
                        <option value="International" <?= $levelFilter === 'International' ? 'selected' : '' ?>>
                            International</option>
                        <option value="University / Institute" <?= $levelFilter === 'University / Institute' ? 'selected' : '' ?>>University / Institute</option>
                    </select>

                    <select name="invited_deputed">
                        <option value="">Invited / Deputed</option>
                        <option value="Invited" <?= $invFilter === 'Invited' ? 'selected' : '' ?>>Invited</option>
                        <option value="Deputed" <?= $invFilter === 'Deputed' ? 'selected' : '' ?>>Deputed</option>
                    </select>

                    <select name="proof">
                        <option value="">Proof: All</option>
                        <option value="yes" <?= $proofFilter === 'yes' ? 'selected' : '' ?>>With PDF Document</option>
                        <option value="no" <?= $proofFilter === 'no' ? 'selected' : '' ?>>Without PDF</option>
                    </select>

                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added
                        </option>
                        <option value="program_title" <?= $sortBy === 'program_title' ? 'selected' : '' ?>>Sort: Title
                        </option>
                        <option value="start_date" <?= $sortBy === 'start_date' ? 'selected' : '' ?>>Sort: Date</option>
                        <option value="your_role" <?= $sortBy === 'your_role' ? 'selected' : '' ?>>Sort: Role</option>
                    </select>

                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>

                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $typeFilter !== '' || $levelFilter !== '' || $invFilter !== '' || $proofFilter !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-events-attended.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>

                <?php
                $exportQuery = http_build_query([
                    'search' => $search,
                    'type' => $typeFilter,
                    'level' => $levelFilter,
                    'invited_deputed' => $invFilter,
                    'proof' => $proofFilter
                ]);
                ?>
                <a href="export-events-attended.php<?= $exportQuery ? '?' . $exportQuery : '' ?>" class="btn-export">⬇
                    Export to Excel (CSV)</a>
            </div>

            <?php if (empty($rows)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' || $typeFilter !== '' || $levelFilter !== '' || $invFilter !== '' || $proofFilter !== '' ? 'No records match your filters.' : 'No attended program records submitted yet.' ?>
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
                                <th>Program Title</th>
                                <th>Type</th>
                                <th>Level</th>
                                <th>Role</th>
                                <th>Invited/Deputed</th>
                                <th>Event Organizer</th>
                                <th>Date</th>
                                <th>Venue</th>
                                <th>Proof Document</th>
                                <th>Submitted On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['id']) ?></td>
                                    <td class="faculty-cell"><?= htmlspecialchars($r['faculty_name'] ?? $r['uid']) ?></td>
                                    <td><code><?= htmlspecialchars($r['uid']) ?></code></td>
                                    <td><span
                                            class="tag-pill"><?= htmlspecialchars($r['highest_qualification'] ?: '—') ?></span>
                                    </td>
                                    <td><strong><?= htmlspecialchars($r['program_title']) ?></strong></td>
                                    <td><span class="tag-pill"><?= htmlspecialchars($r['program_type']) ?></span></td>
                                    <td><?= htmlspecialchars($r['level']) ?></td>
                                    <td><?= htmlspecialchars($r['your_role']) ?></td>
                                    <td><?= htmlspecialchars($r['invited_deputed']) ?></td>
                                    <td><?= htmlspecialchars($r['event_organizer'] ?: '—') ?></td>
                                    <td>
                                        <?= htmlspecialchars($r['start_date']) ?>
                                        <?= !empty($r['end_date']) ? ' to ' . htmlspecialchars($r['end_date']) : '' ?>
                                    </td>
                                    <td><?= htmlspecialchars($r['venue'] ?: '—') ?></td>
                                    <td>
                                        <?php if (!empty($r['document_file'])): ?>
                                            <a class="pdf-link"
                                                href="/uploads/programs-attended/<?= urlencode($r['document_file']) ?>"
                                                target="_blank">&#128196; View PDF</a>
                                        <?php else: ?>
                                            <span class="no-pdf">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($r['created_at']) ?></td>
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