<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$currentPage = 'sponsored-projects.php';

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

// Load this faculty member's sponsored projects
$projects = [];
$pstmt = $conn->prepare('SELECT * FROM sponsored_projects WHERE uid = ? ORDER BY id DESC');
if ($pstmt) {
    $pstmt->bind_param('s', $user['uid']);
    $pstmt->execute();
    $projects = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pstmt->close();
} else {
    $_SESSION['project_error'] = 'Database error: ' . $conn->error;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sponsored Projects | CSE Faculty Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Alert Notification Styles */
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

        .alert-success {
            background-color: #dcfce7 !important;
            color: #166534 !important;
            border: 1px solid #86efac !important;
        }

        .alert-danger {
            background-color: #fee2e2 !important;
            color: #991b1b !important;
            border: 1px solid #f87171 !important;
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

        /* Table & Controls Section */
        .proj-table-section {
            padding: 20px 24px 15px 24px;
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
            font-size: 0.8rem;
            min-width: 900px;
            background: #ffffff;
        }

        table.proj-table th {
            background: #f8fafc;
            color: var(--navy-dark);
            padding: 9px 12px;
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
            border: 1px solid #d1d5db;
        }

        table.proj-table td {
            padding: 9px 12px;
            vertical-align: middle;
            border: 1px solid #d1d5db;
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

        /* Form Grid */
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
            min-height: 52px;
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
            <?php if (!empty($_SESSION['project_success'])): ?>
                <div class="alert alert-success">
                    &#10004;
                    <?= htmlspecialchars($_SESSION['project_success']) ?>
                </div>
                <?php unset($_SESSION['project_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['project_error'])): ?>
                <div class="alert alert-danger">
                    &#9888;
                    <?= htmlspecialchars($_SESSION['project_error']) ?>
                </div>
                <?php unset($_SESSION['project_error']); ?>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-card-header">
                    <h2>Sponsored Projects</h2>
                </div>

                <!-- Table View Section -->
                <div class="proj-table-section">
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
                        <table class="proj-table" id="projectsTable">
                            <thead>
                                <tr>
                                    <th>Sl No.</th>
                                    <th>Project Title</th>
                                    <th>Principal Investigator</th>
                                    <th>Co-Investigator(s)</th>
                                    <th>Sponsoring Organization</th>
                                    <th>Collaborating Organization</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                    <th>Upload</th>
                                    <th>Edit</th>
                                    <th>Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($projects)): ?>
                                    <tr class="no-data-row">
                                        <td colspan="11" style="text-align:center; color:var(--muted); padding: 14px;">No
                                            Data to Display.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($projects as $i => $p): ?>
                                        <?php
                                        $statusClass = 'status-submitted';
                                        if ($p['status'] === 'On Going')
                                            $statusClass = 'status-ongoing';
                                        if ($p['status'] === 'Completed')
                                            $statusClass = 'status-completed';
                                        ?>
                                        <tr>
                                            <td>
                                                <?= $i + 1 ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['project_title']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['principal_investigator']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['co_investigator'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['sponsoring_org'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['collaborating_org'] ?: '—') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($p['duration']) ?> mo
                                            </td>
                                            <td><span class="status-pill <?= $statusClass ?>">
                                                    <?= htmlspecialchars($p['status']) ?>
                                                </span></td>
                                            <td>
                                                <?php if (!empty($p['sanction_letter'])): ?>
                                                    <a href="uploads/sponsored-projects/<?= urlencode($p['sanction_letter']) ?>"
                                                        target="_blank" class="action-link edit">View</a>
                                                <?php else: ?>
                                                    <span style="color:var(--muted);">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a class="action-link edit"
                                                    href="edit-sponsored-project.php?id=<?= (int) $p['id'] ?>">Edit</a>
                                            </td>
                                            <td>
                                                <a class="action-link delete"
                                                    href="process-sponsored-projects.php?action=delete&id=<?= (int) $p['id'] ?>"
                                                    onclick="return confirm('Delete this project record?');">Delete</a>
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
                            <?= empty($projects) ? '0 to 0 of 0' : '1 to ' . count($projects) . ' of ' . count($projects) ?>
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
                <form class="project-form" id="sponsoredProjectForm" action="process-sponsored-projects.php"
                    method="POST" enctype="multipart/form-data">
                    <div class="fields-grid">

                        <div class="form-group">
                            <label>Project Title:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="project_title" placeholder="Enter Project Title" required>
                        </div>
                        <div class="form-group">
                            <label>Status:&nbsp;<span class="required">*</span></label>
                            <select name="status" required>
                                <option value="On Going" selected>On Going</option>
                                <option value="Completed">Completed</option>
                                <option value="Submitted">Submitted</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Year of sanction:&nbsp;<span class="required">*</span></label>
                            <input type="number" name="year_sanction" min="1900" max="2099" placeholder="Select year"
                                required>
                        </div>
                        <div class="form-group">
                            <label>Duration (in months):&nbsp;<span class="required">*</span></label>
                            <input type="number" name="duration" min="1" placeholder="Enter duration in month(s)"
                                required>
                        </div>

                        <div class="form-group">
                            <label>Principal Investigator:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="principal_investigator" placeholder="Enter Principal Investigator"
                                required>
                        </div>
                        <div class="form-group align-top">
                            <label>Sponsoring Organization:</label>
                            <textarea name="sponsoring_org" placeholder="Enter Sponsoring Organization"></textarea>
                        </div>

                        <div class="form-group align-top">
                            <label>Co-Investigator:</label>
                            <textarea name="co_investigator"
                                placeholder="Enter Co-Principal Investigator(s)"></textarea>
                        </div>
                        <div class="form-group align-top">
                            <label>Collaborating Organization:</label>
                            <textarea name="collaborating_org"
                                placeholder="Enter Collaborating Organization"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Amount (in &#8377; ):</label>
                            <input type="number" step="0.01" name="amount" placeholder="Enter Amount">
                        </div>
                        <div class="form-group">
                            <label>Upload Document:&nbsp;<span class="required">*</span></label>
                            <div>
                                <input type="file" name="sanction_letter" accept="application/pdf" required>
                                <span class="file-hint-text">Allowed format: PDF (Max size: 10MB) - Mandatory</span>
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
            const rows = document.querySelectorAll('#projectsTable tbody tr:not(.no-data-row)');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });
    </script>
</body>

</html>