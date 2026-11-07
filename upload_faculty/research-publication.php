<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$currentPage = 'research-publication.php';

$role = 'faculty';
$conn = getDbConnection();
$stmt = $conn->prepare('SELECT role FROM users WHERE uid = ?');
$stmt->bind_param('s', $user['uid']);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $role = $row['role'];
}
$stmt->close();

// Filter handling (All, Journal, Conference)
$filterType = $_GET['filter_type'] ?? '';

if ($filterType === 'Journal' || $filterType === 'Conference') {
    $pstmt = $conn->prepare('SELECT * FROM research_publications WHERE uid = ? AND pub_type = ? ORDER BY id DESC');
    $pstmt->bind_param('ss', $user['uid'], $filterType);
} else {
    $pstmt = $conn->prepare('SELECT * FROM research_publications WHERE uid = ? ORDER BY id DESC');
    $pstmt->bind_param('s', $user['uid']);
}

$publications = [];
if ($pstmt) {
    $pstmt->execute();
    $publications = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pstmt->close();
} else {
    $_SESSION['pub_error'] = 'Database error or table missing: ' . $conn->error;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research Publication | CSE Faculty Portal</title>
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
            gap: 12px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--navy-dark);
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
            width: 180px;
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
            min-width: 1200px;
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
            grid-template-columns: 190px 1fr;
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

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--navy-dark);
        }

        .checkbox-group input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--navy);
            cursor: pointer;
        }

        .file-hint-text {
            font-size: 0.74rem;
            color: #64748b;
            margin-top: 4px;
            display: block;
        }

        .project-form input[type="text"],
        .project-form input[type="number"],
        .project-form input[type="file"],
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
            min-height: 48px;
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
            <?php if (!empty($_SESSION['pub_success'])): ?>
                <div class="alert alert-success">
                    &#10004;
                    <?= htmlspecialchars($_SESSION['pub_success']) ?>
                </div>
                <?php unset($_SESSION['pub_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['pub_error'])): ?>
                <div class="alert alert-danger">
                    &#9888;
                    <?= htmlspecialchars($_SESSION['pub_error']) ?>
                </div>
                <?php unset($_SESSION['pub_error']); ?>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-card-header">
                    <h2>Research Publication</h2>
                </div>

                <!-- Table View Section -->
                <div class="proj-table-section">
                    <div class="filter-header-bar">
                        <label for="filterTypeSelect">Filter Type by:</label>
                        <select id="filterTypeSelect"
                            onchange="location.href='research-publication.php?filter_type=' + this.value;">
                            <option value="" <?= empty($filterType) ? 'selected' : '' ?>>All</option>
                            <option value="Journal" <?= $filterType === 'Journal' ? 'selected' : '' ?>>Journal</option>
                            <option value="Conference" <?= $filterType === 'Conference' ? 'selected' : '' ?>>Conference
                            </option>
                        </select>
                    </div>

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
                        <table class="proj-table" id="publicationsTable">
                            <thead>
                                <tr>
                                    <th>Title of Paper</th>
                                    <th>Author(s)</th>
                                    <th>Page No.</th>
                                    <th>Publication / Journal Title</th>
                                    <th>Publication Year</th>
                                    <th>Publisher</th>
                                    <th>Volume No.</th>
                                    <th>ISSN / ISBN</th>
                                    <th>Scopus / SCI / Peer Reviewed</th>
                                    <th>DOI</th>
                                    <th>Impact Factor</th>
                                    <th>Upload</th>
                                    <th>Edit</th>
                                    <th>Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($publications)): ?>
                                    <tr class="no-data-row">
                                        <td colspan="14" style="text-align:center; color:var(--muted); padding: 14px;">No
                                            Data to Display.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($publications as $p): ?>
                                        <tr>
                                            <td>
                                                <?= htmlspecialchars($p['paper_title']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['authors'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['page_no'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['journal_title']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['publication_year'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['publisher'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['volume_no'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['issn_isbn'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['scopus_sci'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['doi'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['impact_factor'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($p['document_file'])): ?>
                                                    <a href="uploads/research-publications/<?= urlencode($p['document_file']) ?>"
                                                        target="_blank" class="action-link edit">View</a>
                                                <?php else: ?>
                                                    <span style="color:var(--muted);">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a class="action-link edit"
                                                    href="edit-research-publication.php?id=<?= (int) $p['id'] ?>">Edit</a>
                                            </td>
                                            <td>
                                                <a class="action-link delete"
                                                    href="process-research-publication.php?action=delete&id=<?= (int) $p['id'] ?>"
                                                    onclick="return confirm('Delete this publication record?');">Delete</a>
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
                            <?= empty($publications) ? '0 to 0 of 0' : '1 to ' . count($publications) . ' of ' . count($publications) ?>
                            entries
                        </div>
                        <div class="pagination">
                            <button type="button" disabled>&larr; Previous</button>
                            <button type="button" class="active">1</button>
                            <button type="button" disabled>Next &rarr;</button>
                        </div>
                    </div>
                </div>

                <!-- Form Section -->
                <form class="project-form" id="researchPubForm" action="process-research-publication.php" method="POST"
                    enctype="multipart/form-data">
                    <div class="fields-grid">

                        <!-- Row 1 -->
                        <div class="form-group">
                            <label>Title of Paper:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="paper_title" placeholder="Enter Title of Paper" required>
                        </div>
                        <div class="form-group">
                            <label>Type:&nbsp;<span class="required">*</span></label>
                            <select name="pub_type" required>
                                <option value="Journal" selected>Journal</option>
                                <option value="Conference">Conference</option>
                            </select>
                        </div>

                        <!-- Row 2 -->
                        <div class="form-group">
                            <label>Publication/Journal Title:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="journal_title" placeholder="Enter Publication / Journal Title"
                                required>
                        </div>
                        <div class="form-group">
                            <label>Level / Status:&nbsp;<span class="required">*</span></label>
                            <select name="level_status" required>
                                <option value="State" selected>State</option>
                                <option value="National">National</option>
                                <option value="International">International</option>
                                <option value="University / Institute">University / Institute</option>
                            </select>
                        </div>

                        <!-- Row 3 -->
                        <div class="form-group align-top">
                            <label>Author(s):</label>
                            <textarea name="authors" placeholder="Enter Author(s)"></textarea>
                        </div>
                        <div class="form-group">
                            <label>ISSN / ISBN:</label>
                            <input type="text" name="issn_isbn" placeholder="International Standard Serial Number">
                        </div>

                        <!-- Row 4 -->
                        <div class="form-group">
                            <label>Page No.:</label>
                            <input type="text" name="page_no" placeholder="Enter Page No. Ex: 1-10, 13, 19">
                        </div>
                        <div class="form-group">
                            <label>Published URL:</label>
                            <input type="text" name="published_url" placeholder="Enter Published URL">
                        </div>

                        <!-- Row 5 -->
                        <div class="form-group">
                            <label>h-Index:</label>
                            <input type="text" name="h_index" placeholder="Enter h-Index">
                        </div>
                        <div class="form-group align-top">
                            <label>Index Term(s):</label>
                            <textarea name="index_terms" placeholder="Enter Index Term(s)"></textarea>
                        </div>

                        <!-- Row 6 -->
                        <div class="form-group">
                            <label>i10-Index:</label>
                            <input type="text" name="i10_index" placeholder="Enter i10-Index">
                        </div>
                        <div class="form-group">
                            <label>Volume No.:</label>
                            <input type="text" name="volume_no" placeholder="Enter Volume No.">
                        </div>

                        <!-- Row 7 -->
                        <div class="form-group">
                            <label>Scopus / SCI / Peer Reviewed:</label>
                            <input type="text" name="scopus_sci" placeholder="Enter Scopus / SCI / Peer Reviewed">
                        </div>
                        <div class="form-group">
                            <label>Issue No.:</label>
                            <input type="text" name="issue_no" placeholder="Enter Issue Number">
                        </div>

                        <!-- Row 8 -->
                        <div class="form-group">
                            <label>SNIP:</label>
                            <input type="text" name="snip" placeholder="Enter Source Normalized Impact per Paper">
                        </div>
                        <div class="form-group">
                            <label>Digital Object Identifier (DOI):</label>
                            <input type="text" name="doi" placeholder="Enter Digital Object Identifier">
                        </div>

                        <!-- Row 9 -->
                        <div class="form-group">
                            <label>SJR Index:</label>
                            <input type="text" name="sjr_index" placeholder="Enter Scientific Journal Rankings Index">
                        </div>
                        <div class="form-group">
                            <label>Publication Year:</label>
                            <input type="number" min="1900" max="2099" name="publication_year"
                                placeholder="Select Year">
                        </div>

                        <!-- Row 10 -->
                        <div class="form-group">
                            <label>Status:&nbsp;<span class="required">*</span></label>
                            <select name="status" required>
                                <option value="Communicated" selected>Communicated</option>
                                <option value="Accepted">Accepted</option>
                                <option value="Published">Published</option>
                            </select>
                        </div>
                        <div class="form-group align-top">
                            <label>Impact Factor:</label>
                            <textarea name="impact_factor" placeholder="Enter Impact Factor"></textarea>
                        </div>

                        <!-- Row 11 -->
                        <div class="form-group align-top">
                            <label>Publisher:</label>
                            <textarea name="publisher" placeholder="Enter Publisher"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Name of the Conference:</label>
                            <input type="text" name="conference_name" placeholder="Enter Name of the Conference">
                        </div>

                        <!-- Row 12 -->
                        <div class="checkbox-group">
                            <input type="checkbox" name="awards_won" id="awards_won" value="1">
                            <label for="awards_won">Any awards it has won:</label>
                        </div>
                        <div class="form-group">
                            <label>Name of the Event Organizer:</label>
                            <input type="text" name="event_organizer" placeholder="Enter Name of the Event Organizer">
                        </div>

                        <!-- Row 13 -->
                        <div class="checkbox-group">
                            <input type="checkbox" name="institutional_affiliation" id="institutional_affiliation"
                                value="1">
                            <label for="institutional_affiliation">Institutional affiliation (If yes, check):</label>
                        </div>
                        <div class="form-group">
                            <label>Upload Document:</label>
                            <div>
                                <input type="file" name="document_file" accept="application/pdf">
                                <span class="file-hint-text">Allowed format: PDF (Max size: 10MB)</span>
                            </div>
                        </div>

                    </div>

                    <div class="actions-bar">
                        <button type="submit" class="btn btn-save">&#128190; Save</button>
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
            const rows = document.querySelectorAll('#publicationsTable tbody tr:not(.no-data-row)');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });
    </script>
</body>

</html>