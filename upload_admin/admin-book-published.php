<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'created_at' => 'b.created_at',
    'book_title' => 'b.book_title',
    'published_year' => 'b.published_year',
    'book_type' => 'b.book_type',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'b.created_at';

$conn = getDbConnection();

// Summary stats
$totalBooks = $conn->query('SELECT COUNT(*) AS c FROM book_published')->fetch_assoc()['c'];
$totalContributors = $conn->query('SELECT COUNT(DISTINCT uid) AS c FROM book_published')->fetch_assoc()['c'];
$totalTextBooks = $conn->query("SELECT COUNT(*) AS c FROM book_published WHERE book_type = 'Text Book'")->fetch_assoc()['c'];
$totalWithProof = $conn->query("SELECT COUNT(*) AS c FROM book_published WHERE book_file IS NOT NULL AND book_file != ''")->fetch_assoc()['c'];

$baseSql = "SELECT b.*, u.name AS faculty_name
            FROM book_published b
            LEFT JOIN users u ON b.uid = u.uid COLLATE utf8mb4_unicode_ci
            WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $baseSql .= " AND (u.name LIKE CONCAT('%',?,'%') OR b.uid LIKE CONCAT('%',?,'%')
                  OR b.book_title LIKE CONCAT('%',?,'%') OR b.author LIKE CONCAT('%',?,'%')
                  OR b.co_authors LIKE CONCAT('%',?,'%') OR b.isbn LIKE CONCAT('%',?,'%')
                  OR b.publisher LIKE CONCAT('%',?,'%') OR b.book_type LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 8; $i++) {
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
    <title>Admin — Book Published | CSE Faculty Portal</title>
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

        .type-pill {
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #eef1f5;
            color: var(--navy-dark);
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php $currentPage = 'admin-book-published.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Book Published — All Submissions</h1>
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
                        <?= (int) $totalBooks ?>
                    </div>
                    <div class="label">Total Books Recorded</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalContributors ?>
                    </div>
                    <div class="label">Contributing Faculty</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalTextBooks ?>
                    </div>
                    <div class="label">Text Books</div>
                </div>
                <div class="stat-mini">
                    <div class="value">
                        <?= (int) $totalWithProof ?>
                    </div>
                    <div class="label">With Proof Document</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-book-published.php">
                    <input type="text" name="search" placeholder="Search title, author, ISBN, publisher, type..."
                        value="<?= htmlspecialchars($search) ?>">
                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added
                        </option>
                        <option value="book_title" <?= $sortBy === 'book_title' ? 'selected' : '' ?>>Sort: Book Title
                        </option>
                        <option value="published_year" <?= $sortBy === 'published_year' ? 'selected' : '' ?>>Sort:
                            Published Year</option>
                        <option value="book_type" <?= $sortBy === 'book_type' ? 'selected' : '' ?>>Sort: Type</option>
                    </select>
                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>
                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-book-published.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>
                <a href="export-book-published.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"
                    class="btn-export">⬇ Export to Excel (CSV)</a>
            </div>

            <?php if (empty($rows)): ?>
                <div class="table-scroll">
                    <div class="empty-state">
                        <?= $search !== '' ? 'No records match that search.' : 'No book records have been submitted yet.' ?>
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
                                <th>Book Title</th>
                                <th>Type</th>
                                <th>Published Year</th>
                                <th>ISBN</th>
                                <th>Author</th>
                                <th>Co-Author(s)</th>
                                <th>Publisher</th>
                                <th>Language(s)</th>
                                <th>No. of Chapters</th>
                                <th>Document</th>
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
                                    <td>
                                        <?= htmlspecialchars($r['uid']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['book_title']) ?>
                                    </td>
                                    <td><span class="type-pill">
                                            <?= htmlspecialchars($r['book_type']) ?>
                                        </span></td>
                                    <td>
                                        <?= htmlspecialchars($r['published_year']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['isbn'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['author'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['co_authors'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['publisher'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['languages'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['no_of_chapters'] ?: '—') ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['book_file'])): ?>
                                            <a class="pdf-link" href="/uploads/books-published/<?= urlencode($r['book_file']) ?>"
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