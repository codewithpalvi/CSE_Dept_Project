<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$currentPage = 'professional-bodies.php';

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

// Load faculty member's professional bodies safely
$memberships = [];
$pstmt = $conn->prepare('SELECT * FROM professional_bodies WHERE uid = ? ORDER BY id DESC');
if ($pstmt) {
    $pstmt->bind_param('s', $user['uid']);
    $pstmt->execute();
    $memberships = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pstmt->close();
} else {
    $_SESSION['body_error'] = 'Database error or table missing: ' . $conn->error;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Bodies | CSE Faculty Portal</title>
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
            min-width: 800px;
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

        /* 2-Column Form Grid Layout */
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
            grid-template-columns: 180px 1fr;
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

        .custom-date-box {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
        }

        .custom-date-box input {
            width: 100%;
            padding-right: 32px !important;
        }

        .custom-date-box .cal-icon {
            position: absolute;
            right: 8px;
            pointer-events: none;
            font-size: 0.85rem;
            color: #64748b;
        }

        .custom-date-box input[type="date"]::-webkit-calendar-picker-indicator {
            position: absolute;
            right: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .project-form input:focus,
        .project-form select:focus,
        .project-form textarea:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(19, 42, 76, 0.1);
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
            <?php if (!empty($_SESSION['body_success'])): ?>
                <div class="alert alert-success">
                    &#10004;
                    <?= htmlspecialchars($_SESSION['body_success']) ?>
                </div>
                <?php unset($_SESSION['body_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['body_error'])): ?>
                <div class="alert alert-danger">
                    &#9888;
                    <?= htmlspecialchars($_SESSION['body_error']) ?>
                </div>
                <?php unset($_SESSION['body_error']); ?>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-card-header">
                    <h2>Professional Bodies</h2>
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
                        <table class="proj-table" id="bodiesTable">
                            <thead>
                                <tr>
                                    <th>Sl No.</th>
                                    <th>Organization Name</th>
                                    <th>Membership No.</th>
                                    <th>Date</th>
                                    <th>Upload</th>
                                    <th>Edit</th>
                                    <th>Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($memberships)): ?>
                                    <tr class="no-data-row">
                                        <td colspan="7" style="text-align:center; color:var(--muted); padding: 14px;">No
                                            data available in table</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($memberships as $i => $m): ?>
                                        <tr>
                                            <td>
                                                <?= $i + 1 ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($m['org_name']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($m['membership_no']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($m['membership_date']) ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($m['document_file'])): ?>
                                                    <a href="uploads/professional-bodies/<?= urlencode($m['document_file']) ?>"
                                                        target="_blank" class="action-link edit">View</a>
                                                <?php else: ?>
                                                    <span style="color:var(--muted);">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a class="action-link edit"
                                                    href="edit-professional-bodies.php?id=<?= (int) $m['id'] ?>">Edit</a>
                                            </td>
                                            <td>
                                                <a class="action-link delete"
                                                    href="process-professional-bodies.php?action=delete&id=<?= (int) $m['id'] ?>"
                                                    onclick="return confirm('Delete this membership record?');">Delete</a>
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
                            <?= empty($memberships) ? '0 to 0 of 0' : '1 to ' . count($memberships) . ' of ' . count($memberships) ?>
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
                <form class="project-form" id="professionalBodyForm" action="process-professional-bodies.php"
                    method="POST" enctype="multipart/form-data">
                    <div class="fields-grid">

                        <div class="form-group">
                            <label>Organization Name:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="org_name" placeholder="Enter Organization Name" required>
                        </div>
                        <div class="form-group">
                            <label>Upload Document:&nbsp;<span class="required">*</span></label>
                            <div>
                                <input type="file" name="document_file" accept="application/pdf" required>
                                <span class="file-hint-text">Allowed format: PDF (Max size: 10MB) - Mandatory</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Membership Type:&nbsp;<span class="required">*</span></label>
                            <select name="membership_type" required>
                                <option value="Life Time" selected>Life Time</option>
                                <option value="Annual">Annual</option>
                                <option value="Associate">Associate</option>
                                <option value="Fellow">Fellow</option>
                                <option value="Student">Student</option>
                            </select>
                        </div>
                        <div></div>

                        <div class="form-group">
                            <label>Membership No.:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="membership_no" placeholder="Enter Membership No." required>
                        </div>
                        <div></div>

                        <div class="form-group">
                            <label>Date:&nbsp;<span class="required">*</span></label>
                            <div class="custom-date-box">
                                <input type="text" name="membership_date" placeholder="Start Date"
                                    onfocus="this.type='date'" onblur="if(!this.value) this.type='text'" required>
                                <span class="cal-icon">&#128197;</span>
                            </div>
                        </div>
                        <div></div>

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
            const rows = document.querySelectorAll('#bodiesTable tbody tr:not(.no-data-row)');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });
    </script>
</body>

</html>