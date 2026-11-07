<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$search = trim($_GET['search'] ?? '');
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$allowedSorts = [
    'first_name' => 'fp.first_name',
    'employee_no' => 'fp.employee_no',
    'current_designation' => 'fp.current_designation',
    'teaching_exp' => 'fp.teaching_exp',
    'highest_qualification' => 'fp.highest_qualification',
    'created_at' => 'fp.created_at',
];
$sortColumn = $allowedSorts[$sortBy] ?? 'fp.created_at';

$conn = getDbConnection();

// Total counts for the summary strip
$totalFaculty = $conn->query('SELECT COUNT(*) AS c FROM faculty_profiles')->fetch_assoc()['c'];
$totalQualifications = $conn->query('SELECT COUNT(*) AS c FROM faculty_qualifications')->fetch_assoc()['c'];
$totalPhds = $conn->query("SELECT COUNT(*) AS c FROM faculty_profiles WHERE TRIM(highest_qualification) = 'Ph.D' OR TRIM(phd_status) = 'Completed'")->fetch_assoc()['c'];

$sql = "SELECT fp.* FROM faculty_profiles fp WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " AND (fp.first_name LIKE CONCAT('%',?,'%') OR fp.last_name LIKE CONCAT('%',?,'%')
              OR fp.father_name LIKE CONCAT('%',?,'%') OR fp.mother_name LIKE CONCAT('%',?,'%')
              OR fp.employee_no LIKE CONCAT('%',?,'%') OR fp.email LIKE CONCAT('%',?,'%')
              OR fp.current_designation LIKE CONCAT('%',?,'%') OR fp.highest_qualification LIKE CONCAT('%',?,'%')
              OR fp.uid LIKE CONCAT('%',?,'%') OR fp.pan_number LIKE CONCAT('%',?,'%')
              OR fp.vidwan_id LIKE CONCAT('%',?,'%') OR fp.orcid LIKE CONCAT('%',?,'%')
              OR fp.scopus_id LIKE CONCAT('%',?,'%') OR fp.researcher_id LIKE CONCAT('%',?,'%')
              OR fp.specialization LIKE CONCAT('%',?,'%'))";
    for ($i = 0; $i < 15; $i++) {
        $params[] = $search;
        $types .= 's';
    }
}

$sql .= " ORDER BY $sortColumn $sortDir";

if ($search !== '') {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $profiles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $profiles = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

// Attach each faculty's qualifications
foreach ($profiles as &$p) {
    $qstmt = $conn->prepare('SELECT * FROM faculty_qualifications WHERE uid = ? ORDER BY graduation_year DESC');
    $qstmt->bind_param('s', $p['uid']);
    $qstmt->execute();
    $p['qualifications'] = $qstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $qstmt->close();
}
unset($p);

$conn->close();

function qs($overrides = [])
{
    $base = $_GET;
    foreach ($overrides as $k => $v) {
        $base[$k] = $v;
    }
    return htmlspecialchars('?' . http_build_query($base));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Faculty Profiles | CSE Faculty Portal</title>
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
            background: #fff;
        }

        .btn-search,
        .btn-clear,
        .btn-export {
            padding: 9px 18px;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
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
            color: var(--navy-dark);
        }

        .btn-export:hover {
            background: var(--gold-light);
        }

        .faculty-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(19, 42, 76, 0.04);
        }

        .faculty-card-header {
            display: flex;
            gap: 16px;
            padding: 16px 20px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            align-items: center;
        }

        .faculty-photo {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border);
            background: var(--bg);
        }

        .faculty-photo-placeholder {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            background: var(--bg);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--muted);
            font-size: 24px;
        }

        .faculty-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: var(--navy-dark);
            font-size: 1.05rem;
        }

        .faculty-sub {
            font-size: 0.8rem;
            color: var(--muted);
            margin-top: 2px;
        }

        .faculty-badge {
            margin-left: auto;
            background: var(--navy);
            color: var(--white);
            font-size: 0.72rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 12px;
        }

        .faculty-body {
            padding: 20px;
        }

        .section-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--navy);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 16px 0 10px 0;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }

        .section-label:first-child {
            margin-top: 0;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 10px 24px;
            font-size: 0.82rem;
            margin-bottom: 14px;
        }

        .detail-grid .k {
            color: var(--muted);
            font-weight: 500;
        }

        .detail-grid .v {
            color: var(--ink);
            font-weight: 600;
        }

        .qual-table-container {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            overflow-x: auto;
            margin-top: 8px;
        }

        table.qual-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            background: #ffffff;
            white-space: nowrap;
        }

        table.qual-table th {
            background: #f8fafc;
            color: var(--navy-dark);
            padding: 9px 12px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #d1d5db;
        }

        table.qual-table td {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            color: var(--ink);
            vertical-align: middle;
        }

        .score-pill {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 4px;
        }

        .doc-link {
            color: #0284c7;
            font-weight: 600;
            text-decoration: none;
        }

        .doc-link:hover {
            text-decoration: underline;
        }

        .no-doc {
            color: var(--muted);
            font-style: italic;
        }

        .empty-state {
            padding: 60px 20px;
            text-align: center;
            color: var(--muted);
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 10px;
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php $currentPage = 'admin-faculty-profiles.php';
        include __DIR__ . '/admin-sidebar.php'; ?>

        <main class="admin-wrap" style="flex:1;">
            <div class="admin-header">
                <div>
                    <h1>Faculty Profiles</h1>
                    <p>
                        <?= count($profiles) ?> result<?= count($profiles) === 1 ? '' : 's' ?>
                        <?= $search !== '' ? ' matching "' . htmlspecialchars($search) . '"' : '' ?>
                    </p>
                </div>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalFaculty ?></div>
                    <div class="label">Total Faculty Profiles</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalQualifications ?></div>
                    <div class="label">Total Qualifications Recorded</div>
                </div>
                <div class="stat-mini">
                    <div class="value"><?= (int) $totalPhds ?></div>
                    <div class="label">Ph.D Holders</div>
                </div>
            </div>

            <div class="toolbar">
                <form class="search-form" method="GET" action="admin-faculty-profiles.php">
                    <input type="text" name="search" placeholder="Search name, IDs, specialization, address..."
                        value="<?= htmlspecialchars($search) ?>">
                    <select name="sort">
                        <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Sort: Recently Added</option>
                        <option value="first_name" <?= $sortBy === 'first_name' ? 'selected' : '' ?>>Sort: Name</option>
                        <option value="employee_no" <?= $sortBy === 'employee_no' ? 'selected' : '' ?>>Sort: Employee No.</option>
                        <option value="current_designation" <?= $sortBy === 'current_designation' ? 'selected' : '' ?>>Sort: Designation</option>
                        <option value="teaching_exp" <?= $sortBy === 'teaching_exp' ? 'selected' : '' ?>>Sort: Teaching Experience</option>
                        <option value="highest_qualification" <?= $sortBy === 'highest_qualification' ? 'selected' : '' ?>>Sort: Highest Qualification</option>
                    </select>
                    <select name="dir">
                        <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                        <option value="asc" <?= $sortDir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    </select>
                    <button type="submit" class="btn-search">Apply</button>
                    <?php if ($search !== '' || $sortBy !== 'created_at' || $sortDir !== 'DESC'): ?>
                        <a href="admin-faculty-profiles.php" class="btn-clear">Clear</a>
                    <?php endif; ?>
                </form>
                <a href="export-faculty-profiles.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"
                    class="btn-export">⬇ Export to Excel (CSV)</a>
            </div>

            <?php if (empty($profiles)): ?>
                <div class="empty-state">
                    <?= $search !== '' ? 'No faculty profiles match that search.' : 'No faculty profiles have been submitted yet.' ?>
                </div>
            <?php else: ?>
                <?php foreach ($profiles as $p): ?>
                    <div class="faculty-card">
                        <div class="faculty-card-header">
                            <?php if (!empty($p['profile_photo'])): ?>
                                <img class="faculty-photo" src="/uploads/profiles/<?= urlencode($p['profile_photo']) ?>" alt="">
                            <?php else: ?>
                                <div class="faculty-photo-placeholder">&#128100;</div>
                            <?php endif; ?>
                            <div>
                                <div class="faculty-name">
                                    <?= htmlspecialchars(($p['title'] ?? '') . ' ' . $p['first_name'] . ' ' . $p['last_name']) ?>
                                </div>
                                <div class="faculty-sub">
                                    <?= htmlspecialchars($p['email']) ?> · Employee No:
                                    <?= htmlspecialchars($p['employee_no'] ?: '—') ?> · UID:
                                    <?= htmlspecialchars($p['uid']) ?>
                                </div>
                            </div>
                            <span class="faculty-badge">
                                <?= htmlspecialchars($p['current_designation'] ?: 'N/A') ?>
                            </span>
                        </div>

                        <div class="faculty-body">
                            <!-- Personal Details Section -->
                            <div class="section-label">Personal Details</div>
                            <div class="detail-grid">
                                <div><span class="k">Father's Name:</span> <span class="v"><?= htmlspecialchars($p['father_name'] ?: '—') ?></span></div>
                                <div><span class="k">Mother's Name:</span> <span class="v"><?= htmlspecialchars($p['mother_name'] ?: '—') ?></span></div>
                                <div><span class="k">Gender:</span> <span class="v"><?= htmlspecialchars($p['gender'] ?: '—') ?></span></div>
                                <div><span class="k">Marital Status:</span> <span class="v"><?= htmlspecialchars($p['marital_status'] ?: '—') ?></span></div>
                                <div><span class="k">Date of Birth:</span> <span class="v"><?= htmlspecialchars($p['dob'] ?: '—') ?></span></div>
                                <div><span class="k">Blood Group:</span> <span class="v"><?= htmlspecialchars($p['blood_group'] ?: '—') ?></span></div>
                                <div><span class="k">Nationality:</span> <span class="v"><?= htmlspecialchars($p['nationality'] ?: 'Indian') ?></span></div>
                                <div><span class="k">Category:</span> <span class="v"><?= htmlspecialchars($p['category'] ?: '—') ?></span></div>
                                <div><span class="k">Contact Number:</span> <span class="v"><?= htmlspecialchars($p['contact_number'] ?: '—') ?></span></div>
                                <div><span class="k">Aadhaar Number:</span> <span class="v"><?= htmlspecialchars($p['aadhar_number'] ?: '—') ?></span></div>
                                <div><span class="k">PAN Number:</span> <span class="v"><?= htmlspecialchars($p['pan_number'] ?: '—') ?></span></div>
                                <div><span class="k">Passport Number:</span> <span class="v"><?= htmlspecialchars($p['passport_number'] ?: '—') ?></span></div>
                                <div><span class="k">Voter Card No:</span> <span class="v"><?= htmlspecialchars($p['voter_card_no'] ?: '—') ?></span></div>
                                <div><span class="k">Punjabi upto Matric:</span> <span class="v"><?= htmlspecialchars($p['punjabi_matric'] ?: 'No') ?></span></div>
                                <div><span class="k">Correspondence Address:</span> <span class="v"><?= htmlspecialchars($p['correspondence_address'] ?: '—') ?></span></div>
                                <div><span class="k">Permanent Address:</span> <span class="v"><?= htmlspecialchars($p['permanent_address'] ?: '—') ?></span></div>
                            </div>

                            <!-- Professional Details Section -->
                            <div class="section-label">Professional Details</div>
                            <div class="detail-grid">
                                <div><span class="k">Faculty Type:</span> <span class="v"><?= htmlspecialchars($p['faculty_type'] ?: 'Teaching') ?></span></div>
                                <div><span class="k">Serving Status:</span> <span class="v"><?= htmlspecialchars($p['faculty_serving'] ?: 'Serving') ?></span></div>
                                <div><span class="k">Date of Joining:</span> <span class="v"><?= htmlspecialchars($p['doj'] ?: '—') ?></span></div>
                                <div><span class="k">Relieving Date:</span> <span class="v"><?= htmlspecialchars($p['relieving_date'] ?: '—') ?></span></div>
                                <div><span class="k">Retirement Date:</span> <span class="v"><?= htmlspecialchars($p['retirement_date'] ?: '—') ?></span></div>
                                <div><span class="k">Teaching Experience:</span> <span class="v"><?= htmlspecialchars((string)($p['teaching_exp'] ?? '0')) ?> yrs</span></div>
                                <div><span class="k">Industrial Experience:</span> <span class="v"><?= htmlspecialchars((string)($p['industrial_exp'] ?? '0')) ?> yrs</span></div>
                                <div><span class="k">Highest Qualification:</span> <span class="v"><?= htmlspecialchars($p['highest_qualification'] ?: '—') ?></span></div>
                                <div><span class="k">Last Promotion Year:</span> <span class="v"><?= htmlspecialchars((string)($p['last_promotion'] ?? '—')) ?></span></div>
                                <div><span class="k">Salary Pay:</span> <span class="v">&#8377; <?= number_format((float)($p['salary_pay'] ?? 0), 2) ?></span></div>
                                <div><span class="k">Specialization:</span> <span class="v"><?= htmlspecialchars($p['specialization'] ?: '—') ?></span></div>
                                <div><span class="k">Research Interest:</span> <span class="v"><?= htmlspecialchars($p['research_interest'] ?: '—') ?></span></div>
                                <div><span class="k">Skills:</span> <span class="v"><?= htmlspecialchars($p['skills'] ?: '—') ?></span></div>
                                <div><span class="k">Responsibilities:</span> <span class="v"><?= htmlspecialchars($p['responsibilities'] ?: '—') ?></span></div>
                                <div><span class="k">Remarks:</span> <span class="v"><?= htmlspecialchars($p['remarks'] ?: '—') ?></span></div>
                                <div><span class="k">Website:</span> <span class="v"><?= htmlspecialchars($p['website'] ?: '—') ?></span></div>
                            </div>

                            <!-- Research Profiles Section -->
                            <div class="section-label">Research Profiles &amp; Memberships</div>
                            <div class="detail-grid">
                                <div><span class="k">Vidwan ID:</span> <span class="v"><?= htmlspecialchars($p['vidwan_id'] ?: '—') ?></span></div>
                                <div><span class="k">ORCID:</span> <span class="v"><?= htmlspecialchars($p['orcid'] ?: '—') ?></span></div>
                                <div><span class="k">Scopus ID:</span> <span class="v"><?= htmlspecialchars($p['scopus_id'] ?: '—') ?></span></div>
                                <div><span class="k">Researcher ID:</span> <span class="v"><?= htmlspecialchars($p['researcher_id'] ?: '—') ?></span></div>
                                <div><span class="k">Google Scholar:</span> <span class="v"><?= !empty($p['google_scholar']) ? '<a href="' . htmlspecialchars($p['google_scholar']) . '" target="_blank" class="doc-link">View Profile</a>' : '—' ?></span></div>
                                <div><span class="k">Memberships:</span> <span class="v"><?= htmlspecialchars($p['membership'] ?: '—') ?></span></div>
                                <div><span class="k">Additional Details:</span> <span class="v"><?= htmlspecialchars($p['additional_details'] ?: '—') ?></span></div>
                            </div>

                            <!-- Qualifications Table Section -->
                            <div class="section-label">Qualifications (<?= count($p['qualifications']) ?>)</div>
                            <?php if (empty($p['qualifications'])): ?>
                                <p class="no-doc">No qualification records added.</p>
                            <?php else: ?>
                                <div class="qual-table-container">
                                    <table class="qual-table">
                                        <thead>
                                            <tr>
                                                <th>Examination</th>
                                                <th>Institute Name</th>
                                                <th>Board / University</th>
                                                <th>Specialization / Stream</th>
                                                <th>Passing Year</th>
                                                <th>Marks / CGPA</th>
                                                <th>Percentage</th>
                                                <th>Distinction</th>
                                                <th>Document</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($p['qualifications'] as $q): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($q['examination'] ?? $q['degree']) ?></strong></td>
                                                    <td><?= htmlspecialchars($q['institute_name'] ?? '—') ?></td>
                                                    <td><?= htmlspecialchars($q['university']) ?></td>
                                                    <td><?= htmlspecialchars($q['specialization']) ?></td>
                                                    <td><?= htmlspecialchars($q['graduation_year']) ?></td>
                                                    <td>
                                                        <?php if (!empty($q['marks_cgpa'])): ?>
                                                            <span class="score-pill"><?= htmlspecialchars($q['marks_cgpa']) ?></span>
                                                        <?php else: ?>
                                                            —
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= !empty($q['percentage']) ? htmlspecialchars($q['percentage']) . '%' : '—' ?></td>
                                                    <td><?= htmlspecialchars($q['distinction'] ?? 'No') ?></td>
                                                    <td>
                                                        <?php if (!empty($q['document_file'])): ?>
                                                            <a class="doc-link" href="/uploads/qualifications/<?= urlencode($q['document_file']) ?>" target="_blank">View PDF</a>
                                                        <?php else: ?>
                                                            <span class="no-doc">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>

</body>

</html>