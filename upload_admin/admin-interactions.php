<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$user = $_SESSION['user'];
$currentPage = 'admin-interactions.php';

$conn = getDbConnection();

// Handle deletion by Admin
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = (int) $_GET['id'];
    $fstmt = $conn->prepare("SELECT document_file FROM interaction_outside_world WHERE id = ?");
    $fstmt->bind_param("i", $delId);
    $fstmt->execute();
    $fRes = $fstmt->get_result()->fetch_assoc();
    $fstmt->close();

    if ($fRes && !empty($fRes['document_file'])) {
        $filePath = __DIR__ . '/../uploads/interactions/' . $fRes['document_file'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    $dstmt = $conn->prepare("DELETE FROM interaction_outside_world WHERE id = ?");
    $dstmt->bind_param("i", $delId);
    $dstmt->execute();
    $dstmt->close();

    $_SESSION['admin_int_msg'] = "Interaction record deleted successfully.";
    header("Location: admin-interactions.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'iow.created_at',
    'faculty_name' => 'iow.faculty_name',
    'interaction_type' => 'iow.interaction_type',
    'entity_name' => 'iow.entity_name',
    'year' => 'iow.year',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'iow.created_at';

// Mini card statistics
$totalInteractions = (int) $conn->query("SELECT COUNT(*) AS c FROM interaction_outside_world")->fetch_assoc()['c'];
$totalFaculty = (int) $conn->query("SELECT COUNT(DISTINCT uid) AS c FROM interaction_outside_world")->fetch_assoc()['c'];
$totalJournals = (int) $conn->query("SELECT COUNT(*) AS c FROM interaction_outside_world WHERE interaction_type = 'Journal'")->fetch_assoc()['c'];
$totalConfs = (int) $conn->query("SELECT COUNT(*) AS c FROM interaction_outside_world WHERE interaction_type = 'Conference'")->fetch_assoc()['c'];

$sql = "SELECT iow.*, u.email AS faculty_email 
        FROM interaction_outside_world iow 
        LEFT JOIN users u ON iow.uid = u.uid COLLATE utf8mb4_unicode_ci 
        WHERE 1=1";
$params = [];
$types = '';

if ($typeFilter !== '') {
    $sql .= " AND iow.interaction_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (iow.faculty_name LIKE CONCAT('%',?,'%') 
              OR iow.entity_name LIKE CONCAT('%',?,'%') 
              OR u.email LIKE CONCAT('%',?,'%')
              OR iow.year LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 4; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$sql .= " ORDER BY $sortColumn $sortDir";

$records = [];
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $res = $conn->query($sql);
    if ($res) {
        $records = $res->fetch_all(MYSQLI_ASSOC);
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Interaction with Outside World | CSE Faculty Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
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

        .btn-delete {
            color: #dc2626;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-delete:hover {
            text-decoration: underline;
        }

        .empty-state {
            padding: 60px 20px;
            text-align: center;
            color: var(--muted);
        }

        .pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 0.75rem;
            background: #f1f5f9;
            color: var(--navy);
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php include 'admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Interaction with Outside World — All Submissions</h1>
                    <p>
                        <?= count($records) ?>
                        record<?= count($records) === 1 ? '' : 's' ?>
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : ' submitted by faculty' ?>
                    </p>
                </div>
            </div>

            <!-- Top Counter Cards -->
            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value"><?= $totalInteractions ?></div>
                    <div class="label">Total Interactions</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= $totalFaculty ?></div>
                    <div class="label">Contributing Faculty</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= $totalJournals ?></div>
                    <div class="label">Journal Interactions</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= $totalConfs ?></div>
                    <div class="label">Conference Interactions</div>
                </div>
            </div>

            <?php if (!empty($_SESSION['admin_int_msg'])): ?>
                <div
                    style="background:#dcfce7; color:#166534; padding:10px 14px; border-radius:6px; margin-bottom:15px; font-size:0.85rem; border:1px solid #86efac;">
                    <?= htmlspecialchars($_SESSION['admin_int_msg']) ?>
                </div>
                <?php unset($_SESSION['admin_int_msg']); ?>
            <?php endif; ?>

            <!-- Toolbar with Filters, Search, and Gold CSV Button -->
            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-interactions.php">
                    <input type="text" name="search" placeholder="Search name, entity, email, year..."
                        value="<?= htmlspecialchars($search) ?>">

                    <select name="type">
                        <option value="">All Categories</option>
                        <option value="Journal" <?= ($typeFilter === 'Journal') ? 'selected' : '' ?>>Journal</option>
                        <option value="Conference" <?= ($typeFilter === 'Conference') ? 'selected' : '' ?>>Conference
                        </option>
                        <option value="Institute" <?= ($typeFilter === 'Institute') ? 'selected' : '' ?>>Institute</option>
                    </select>

                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added
                        </option>
                        <option value="year" <?= $sortBy === 'year' ? 'selected' : '' ?>>Sort: Year</option>
                        <option value="faculty_name" <?= $sortBy === 'faculty_name' ? 'selected' : '' ?>>Sort: Faculty Name
                        </option>
                        <option value="interaction_type" <?= $sortBy === 'interaction_type' ? 'selected' : '' ?>>Sort:
                            Category</option>
                        <option value="entity_name" <?= $sortBy === 'entity_name' ? 'selected' : '' ?>>Sort: Entity Name
                        </option>
                    </select>

                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>

                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $typeFilter !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-interactions.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>

                <?php
                $exportQuery = [];
                if ($search !== '')
                    $exportQuery['search'] = $search;
                if ($typeFilter !== '')
                    $exportQuery['type'] = $typeFilter;
                $exportUrl = 'export-interactions.php' . (!empty($exportQuery) ? '?' . http_build_query($exportQuery) : '');
                ?>
                <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn-export">&#8595; Export to Excel (CSV)</a>
            </div>

            <?php if (empty($records)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' || $typeFilter !== '' ? 'No records match your filter criteria.' : 'No interaction records found.' ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="excel-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Faculty Name</th>
                                <th>Faculty Email</th>
                                <th>Category</th>
                                <th>Name of Journal / Conf / Inst</th>
                                <th>Year</th>
                                <th>Proof Document</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $idx => $r): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td class="faculty-cell"><?= htmlspecialchars($r['faculty_name']) ?></td>
                                    <td><?= htmlspecialchars($r['faculty_email'] ?: '—') ?></td>
                                    <td><span class="pill"><?= htmlspecialchars($r['interaction_type']) ?></span></td>
                                    <td><?= htmlspecialchars($r['entity_name']) ?></td>
                                    <td><?= htmlspecialchars($r['year']) ?></td>
                                    <td>
                                        <?php if (!empty($r['document_file'])): ?>
                                            <a class="pdf-link" href="../uploads/interactions/<?= urlencode($r['document_file']) ?>"
                                                target="_blank">View PDF</a>
                                        <?php else: ?>
                                            <span style="color:var(--muted); font-style:italic;">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="admin-interactions.php?action=delete&id=<?= (int) $r['id'] ?>"
                                            class="btn-delete"
                                            onclick="return confirm('Are you sure you want to delete this record?');">
                                            Delete
                                        </a>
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