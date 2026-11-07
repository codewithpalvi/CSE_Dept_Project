<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$uid = $user['uid'];
$currentPage = 'faculty-profile.php';

$role = 'faculty';
$conn = getDbConnection();

// Fetch User Role
$stmt = $conn->prepare('SELECT role FROM users WHERE uid = ?');
if ($stmt) {
    $stmt->bind_param('s', $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $role = $row['role'];
    }
    $stmt->close();
}

// Fetch Profile Info
$profile = [];
$pstmt = $conn->prepare('SELECT * FROM faculty_profiles WHERE uid = ?');
if ($pstmt) {
    $pstmt->bind_param('s', $uid);
    $pstmt->execute();
    $profile = $pstmt->get_result()->fetch_assoc() ?? [];
    $pstmt->close();
}

// Fetch Qualifications
$qualifications = [];
$qstmt = $conn->prepare('SELECT * FROM faculty_qualifications WHERE uid = ? ORDER BY graduation_year DESC');
if ($qstmt) {
    $qstmt->bind_param('s', $uid);
    $qstmt->execute();
    $qualifications = $qstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $qstmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Profile | CSE Faculty Portal</title>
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
            margin-bottom: 24px;
        }

        .form-card-header {
            background: var(--navy-dark);
            color: var(--white);
            padding: 14px 24px;
            border-bottom: 3px solid var(--gold);
        }

        .form-card-header h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.05rem;
            font-weight: 600;
        }

        .profile-photo-wrapper {
            padding: 22px 24px 16px;
        }

        .profile-photo-title {
            font-size: 0.88rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 10px;
        }

        .photo-container {
            width: 130px;
        }

        .photo-box {
            width: 130px;
            height: 145px;
            border: 1px solid #cbd5e1;
            background: #e2e8f0;
            border-radius: 2px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .photo-box img#avatarPreview {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .photo-box .placeholder-silhouette {
            width: 100%;
            height: 100%;
            background: #d8dee9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .photo-box .placeholder-silhouette svg {
            width: 85px;
            height: 85px;
            fill: #ffffff;
        }

        .change-profile-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.88);
            text-align: center;
            padding: 5px 0;
            cursor: pointer;
            border-top: 1px solid rgba(203, 213, 225, 0.7);
            transition: background 0.2s ease;
        }

        .change-profile-overlay:hover {
            background: #ffffff;
        }

        .change-profile-text {
            font-size: 0.76rem;
            font-weight: 600;
            color: #0284c7;
            text-decoration: none;
            display: block;
            cursor: pointer;
        }

        .file-hint-text {
            font-size: 0.74rem;
            color: #64748b;
            margin-top: 6px;
            display: block;
            line-height: 1.3;
        }

        .section-divider {
            padding: 14px 24px 6px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--navy-dark, #132a4c);
            letter-spacing: 0.3px;
        }

        .section-header-collapsible {
            padding: 10px 24px;
            background: #f1f5f9;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--navy);
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .fields-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 40px;
            padding: 16px 24px;
        }

        .form-group {
            display: grid;
            grid-template-columns: 190px 1fr;
            align-items: center;
            gap: 12px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
        }

        .form-group.full-width textarea {
            width: 100%;
            min-height: 70px;
        }

        .form-group.align-top {
            align-items: start;
        }

        .form-group label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--navy-dark);
            line-height: 1.2;
        }

        .required {
            color: var(--error);
            font-weight: 700;
        }

        input[type="text"],
        input[type="email"],
        input[type="number"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 7px 10px;
            font-size: 0.83rem;
            font-family: inherit;
            color: var(--ink);
            background: var(--white);
            border: 1.5px solid var(--border);
            border-radius: 4px;
            outline: none;
            box-sizing: border-box;
        }

        textarea {
            resize: vertical;
            min-height: 48px;
        }

        .custom-date-box {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
        }

        .custom-date-box input {
            padding-right: 30px !important;
        }

        .custom-date-box .cal-icon {
            position: absolute;
            right: 8px;
            pointer-events: none;
            font-size: 0.8rem;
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

        .proj-table-section {
            padding: 16px 24px;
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
            min-width: 1000px;
            background: #ffffff;
        }

        table.proj-table th {
            background: #f8fafc;
            color: var(--navy-dark);
            padding: 8px 12px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #d1d5db;
        }

        table.proj-table td {
            padding: 8px 12px;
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

        .actions-bar {
            padding: 16px 24px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            background: #fafafa;
        }

        .btn {
            padding: 7px 18px;
            font-size: 0.83rem;
            font-weight: 600;
            border-radius: 4px;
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

        .btn-reset {
            background: #0d9488;
            color: #ffffff;
        }

        .btn-close {
            background: #e11d48;
            color: #ffffff;
            text-decoration: none;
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
            <?php if (!empty($_SESSION['profile_success'])): ?>
                <div class="alert alert-success">
                    &#10004;
                    <?= htmlspecialchars($_SESSION['profile_success']) ?>
                </div>
                <?php unset($_SESSION['profile_success']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['profile_error'])): ?>
                <div class="alert alert-danger">
                    &#9888;
                    <?= htmlspecialchars($_SESSION['profile_error']) ?>
                </div>
                <?php unset($_SESSION['profile_error']); ?>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-card-header">
                    <h2>Faculty Profile</h2>
                </div>

                <form id="profileMainForm" action="process-faculty-profile.php" method="POST"
                    enctype="multipart/form-data">
                    <input type="hidden" name="form_action" value="save_profile">

                    <!-- Profile Photo Box -->
                    <div class="profile-photo-wrapper">
                        <div class="profile-photo-title">Upload your profile photo:</div>

                        <div class="photo-container">
                            <div class="photo-box">
                                <?php if (!empty($profile['profile_photo'])): ?>
                                    <img id="avatarPreview"
                                        src="uploads/profiles/<?= htmlspecialchars($profile['profile_photo']) ?>"
                                        alt="Profile Photo">
                                <?php else: ?>
                                    <div class="placeholder-silhouette" id="placeholderIcon">
                                        <svg viewBox="0 0 24 24">
                                            <path
                                                d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z" />
                                        </svg>
                                    </div>
                                    <img id="avatarPreview" src="" alt="Profile Photo" style="display:none;">
                                <?php endif; ?>

                                <label for="profile_photo_input" class="change-profile-overlay">
                                    <span class="change-profile-text">Change profile</span>
                                </label>
                            </div>

                            <input type="file" name="profile_photo" id="profile_photo_input"
                                accept="image/jpeg,image/png,image/jpg" style="display:none;"
                                onchange="previewProfileImage(this)">

                            <span class="file-hint-text">Allowed formats: JPG, JPEG, PNG (Max size: 5MB)</span>
                        </div>
                    </div>

                    <div class="section-header-collapsible">&#9662; Employee Details</div>

                    <!-- Personal Details -->
                    <div class="section-divider">Personal Details:</div>
                    <div class="fields-grid">
                        <div class="form-group">
                            <label>Title:&nbsp;<span class="required">*</span></label>
                            <select name="title" required>
                                <option value="Prof." <?= ($profile['title'] ?? '') === 'Prof.' ? 'selected' : '' ?>>Prof.
                                </option>
                                <option value="Er." <?= ($profile['title'] ?? '') === 'Er.' ? 'selected' : '' ?>>Er.
                                </option>
                                <option value="Dr." <?= ($profile['title'] ?? '') === 'Dr.' ? 'selected' : '' ?>>Dr.
                                </option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>First Name:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="first_name" placeholder="Enter First Name"
                                value="<?= htmlspecialchars($profile['first_name'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Last Name:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="last_name" placeholder="Enter Last Name"
                                value="<?= htmlspecialchars($profile['last_name'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Mother's Name:</label>
                            <input type="text" name="mother_name" placeholder="Enter Mother's Name"
                                value="<?= htmlspecialchars($profile['mother_name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Father's Name:</label>
                            <input type="text" name="father_name" placeholder="Enter Father's Name"
                                value="<?= htmlspecialchars($profile['father_name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Marital Status:</label>
                            <select name="marital_status">
                                <option value="">Select Status</option>
                                <option value="Married" <?= ($profile['marital_status'] ?? '') === 'Married' ? 'selected' : '' ?>>Married</option>
                                <option value="Unmarried" <?= ($profile['marital_status'] ?? '') === 'Unmarried' ? 'selected' : '' ?>>Unmarried</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Gender:</label>
                            <select name="gender">
                                <option value="">Select Gender</option>
                                <option value="Male" <?= ($profile['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male
                                </option>
                                <option value="Female" <?= ($profile['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>
                                    Female</option>
                                <option value="Other" <?= ($profile['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Nationality:</label>
                            <input type="text" name="nationality" placeholder="Enter Nationality"
                                value="<?= htmlspecialchars($profile['nationality'] ?? 'Indian') ?>">
                        </div>

                        <div class="form-group">
                            <label>Category:</label>
                            <select name="category">
                                <option value="">Select Category</option>
                                <?php foreach (['General', 'OBC', 'SC', 'ST', 'EWS', 'Other'] as $cat): ?>
                                    <option value="<?= $cat ?>" <?= ($profile['category'] ?? '') === $cat ? 'selected' : '' ?>>
                                        <?= $cat ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Email Id(s):&nbsp;<span class="required">*</span></label>
                            <input type="text" name="email" placeholder="e.g. primary@gndec.ac.in, secondary@gmail.com"
                                value="<?= htmlspecialchars($profile['email'] ?? $user['email'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Contact Number:</label>
                            <input type="text" name="contact_number" placeholder="Enter Contact Number"
                                value="<?= htmlspecialchars($profile['contact_number'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Aadhaar Number:</label>
                            <input type="text" name="aadhar_number" placeholder="Enter Aadhaar Number"
                                value="<?= htmlspecialchars($profile['aadhar_number'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>PAN Number:</label>
                            <input type="text" name="pan_number" placeholder="Enter PAN Number"
                                value="<?= htmlspecialchars($profile['pan_number'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Passport Number:</label>
                            <input type="text" name="passport_number" placeholder="Enter Passport Number"
                                value="<?= htmlspecialchars($profile['passport_number'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Voter Card No.:</label>
                            <input type="text" name="voter_card_no" placeholder="Enter Voter Card No."
                                value="<?= htmlspecialchars($profile['voter_card_no'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Punjabi passed upto matric:</label>
                            <select name="punjabi_matric">
                                <option value="Yes" <?= ($profile['punjabi_matric'] ?? '') === 'Yes' ? 'selected' : '' ?>>
                                    Yes</option>
                                <option value="No" <?= ($profile['punjabi_matric'] ?? 'No') === 'No' ? 'selected' : '' ?>>
                                    No</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Highest Qualification:&nbsp;<span class="required">*</span></label>
                            <select name="highest_qualification" required>
                                <option value="Ph.D" <?= ($profile['highest_qualification'] ?? '') === 'Ph.D' ? 'selected' : '' ?>>Ph.D</option>
                                <option value="M.Tech / M.E." <?= ($profile['highest_qualification'] ?? '') === 'M.Tech / M.E.' ? 'selected' : '' ?>>M.Tech / M.E.</option>
                                <option value="B.Tech / B.E." <?= ($profile['highest_qualification'] ?? '') === 'B.Tech / B.E.' ? 'selected' : '' ?>>B.Tech / B.E.</option>
                                <option value="MCA" <?= ($profile['highest_qualification'] ?? '') === 'MCA' ? 'selected' : '' ?>>MCA</option>
                                <option value="BCA" <?= ($profile['highest_qualification'] ?? '') === 'BCA' ? 'selected' : '' ?>>BCA</option>
                                <option value="Diploma" <?= ($profile['highest_qualification'] ?? '') === 'Diploma' ? 'selected' : '' ?>>Diploma</option>
                                <option value="12th" <?= ($profile['highest_qualification'] ?? '') === '12th' ? 'selected' : '' ?>>12th</option>
                                <option value="10th" <?= ($profile['highest_qualification'] ?? '') === '10th' ? 'selected' : '' ?>>10th</option>
                            </select>
                        </div>

                        <div class="form-group align-top">
                            <label>Correspondence Address:</label>
                            <textarea name="correspondence_address"
                                placeholder="Enter Correspondence Address"><?= htmlspecialchars($profile['correspondence_address'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group align-top">
                            <label>Permanent Address:</label>
                            <textarea name="permanent_address"
                                placeholder="Enter Permanent Address"><?= htmlspecialchars($profile['permanent_address'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Website:</label>
                            <input type="text" name="website" placeholder="Enter Website"
                                value="<?= htmlspecialchars($profile['website'] ?? '') ?>">
                        </div>

                        <div class="form-group align-top">
                            <label>Membership:</label>
                            <textarea name="membership"
                                placeholder="Enter professional or society memberships"><?= htmlspecialchars($profile['membership'] ?? '') ?></textarea>
                        </div>

                        <!-- Research Profiles & Identifiers -->
                        <div class="form-group">
                            <label>Vidwan ID:</label>
                            <input type="text" name="vidwan_id" placeholder="Enter Vidwan ID"
                                value="<?= htmlspecialchars($profile['vidwan_id'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>ORCID ID:</label>
                            <input type="text" name="orcid" placeholder="Enter ORCID (e.g. 0000-0002-1825-0097)"
                                value="<?= htmlspecialchars($profile['orcid'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Scopus ID:</label>
                            <input type="text" name="scopus_id" placeholder="Enter Scopus Author ID"
                                value="<?= htmlspecialchars($profile['scopus_id'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Researcher ID:</label>
                            <input type="text" name="researcher_id" placeholder="Enter Web of Science ResearcherID"
                                value="<?= htmlspecialchars($profile['researcher_id'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Google Scholar Profile:</label>
                            <input type="text" name="google_scholar" placeholder="Enter Google Scholar Profile URL"
                                value="<?= htmlspecialchars($profile['google_scholar'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Date of Birth:&nbsp;<span class="required">*</span></label>
                            <div class="custom-date-box">
                                <input type="text" name="dob" value="<?= htmlspecialchars($profile['dob'] ?? '') ?>"
                                    placeholder="dd-mm-yyyy" onfocus="this.type='date'"
                                    onblur="if(!this.value) this.type='text'" required>
                                <span class="cal-icon">&#128197;</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Blood Group:</label>
                            <select name="blood_group">
                                <option value="">Select Blood Group</option>
                                <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg): ?>
                                    <option value="<?= $bg ?>" <?= ($profile['blood_group'] ?? '') === $bg ? 'selected' : '' ?>>
                                        <?= $bg ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div></div>
                    </div>

                    <!-- Professional Details -->
                    <div class="section-divider">Professional Details:</div>
                    <div class="fields-grid">
                        <div class="form-group">
                            <label>Employee No:</label>
                            <input type="text" name="employee_no" placeholder="Enter Employee No."
                                value="<?= htmlspecialchars($profile['employee_no'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Faculty Type:&nbsp;<span class="required">*</span></label>
                            <select name="faculty_type" required>
                                <option value="Teaching" <?= ($profile['faculty_type'] ?? '') === 'Teaching' ? 'selected' : '' ?>>Teaching</option>
                                <option value="Non-Teaching" <?= ($profile['faculty_type'] ?? '') === 'Non-Teaching' ? 'selected' : '' ?>>Non-Teaching</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Date of Joining:&nbsp;<span class="required">*</span></label>
                            <div class="custom-date-box">
                                <input type="text" name="doj" value="<?= htmlspecialchars($profile['doj'] ?? '') ?>"
                                    placeholder="dd-mm-yyyy" onfocus="this.type='date'"
                                    onblur="if(!this.value) this.type='text'" required>
                                <span class="cal-icon">&#128197;</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Relieving Date:</label>
                            <div class="custom-date-box">
                                <input type="text" name="relieving_date"
                                    value="<?= htmlspecialchars($profile['relieving_date'] ?? '') ?>"
                                    placeholder="dd-mm-yyyy" onfocus="this.type='date'"
                                    onblur="if(!this.value) this.type='text'">
                                <span class="cal-icon">&#128197;</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Teaching Experience(In Years):</label>
                            <input type="number" step="0.1" name="teaching_exp"
                                value="<?= htmlspecialchars((string) ($profile['teaching_exp'] ?? '0.0')) ?>">
                        </div>
                        <div class="form-group">
                            <label>Industrial Experience(In Years):</label>
                            <input type="number" step="0.1" name="industrial_exp"
                                value="<?= htmlspecialchars((string) ($profile['industrial_exp'] ?? '0.0')) ?>">
                        </div>

                        <div class="form-group">
                            <label>Faculty Serving:&nbsp;<span class="required">*</span></label>
                            <select name="faculty_serving" required>
                                <option value="Serving" <?= ($profile['faculty_serving'] ?? '') === 'Serving' ? 'selected' : '' ?>>Serving</option>
                                <option value="Retired" <?= ($profile['faculty_serving'] ?? '') === 'Retired' ? 'selected' : '' ?>>Retired</option>
                                <option value="Resigned" <?= ($profile['faculty_serving'] ?? '') === 'Resigned' ? 'selected' : '' ?>>Resigned</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Last Promotion:</label>
                            <input type="number" min="1900" max="2099" name="last_promotion" placeholder="Select year"
                                value="<?= htmlspecialchars((string) ($profile['last_promotion'] ?? '')) ?>">
                        </div>

                        <div class="form-group align-top">
                            <label>Remarks:</label>
                            <textarea name="remarks"
                                placeholder="Enter Remarks"><?= htmlspecialchars($profile['remarks'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group align-top">
                            <label>Responsibilities:</label>
                            <textarea name="responsibilities"
                                placeholder="Enter Responsibilities"><?= htmlspecialchars($profile['responsibilities'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Current Designation:&nbsp;<span class="required">*</span></label>
                            <select name="current_designation" required>
                                <option value="Professor" <?= ($profile['current_designation'] ?? '') === 'Professor' ? 'selected' : '' ?>>Professor</option>
                                <option value="Associate Professor" <?= ($profile['current_designation'] ?? '') === 'Associate Professor' ? 'selected' : '' ?>>Associate Professor</option>
                                <option value="Assistant Professor" <?= ($profile['current_designation'] ?? 'Assistant Professor') === 'Assistant Professor' ? 'selected' : '' ?>>Assistant
                                    Professor</option>
                                <option value="Lecturer" <?= ($profile['current_designation'] ?? '') === 'Lecturer' ? 'selected' : '' ?>>Lecturer</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Retirement Date:</label>
                            <div class="custom-date-box">
                                <input type="text" name="retirement_date"
                                    value="<?= htmlspecialchars($profile['retirement_date'] ?? '') ?>"
                                    placeholder="dd-mm-yyyy" onfocus="this.type='date'"
                                    onblur="if(!this.value) this.type='text'">
                                <span class="cal-icon">&#128197;</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Salary Pay(in &#8377; ):</label>
                            <input type="number" step="0.01" name="salary_pay"
                                value="<?= htmlspecialchars((string) ($profile['salary_pay'] ?? '0.00')) ?>">
                        </div>
                        <div></div>

                        <div class="form-group align-top">
                            <label>Research Interest:</label>
                            <textarea name="research_interest"
                                placeholder="Enter Research Interest"><?= htmlspecialchars($profile['research_interest'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group align-top">
                            <label>Specialization:</label>
                            <textarea name="specialization"
                                placeholder="Enter Specialization"><?= htmlspecialchars($profile['specialization'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group align-top">
                            <label>Skills:</label>
                            <textarea name="skills"
                                placeholder="Enter Skills"><?= htmlspecialchars($profile['skills'] ?? '') ?></textarea>
                        </div>
                        <div></div>
                    </div>

                    <!-- Qualification Details Table Section -->
                    <div class="section-divider">Qualification Details:</div>
                    <div class="proj-table-section" style="padding-top: 4px;">
                        <div class="proj-table-container">
                            <table class="proj-table">
                                <thead>
                                    <tr>
                                        <th>Sl No.</th>
                                        <th>Examination</th>
                                        <th>Institute Name</th>
                                        <th>Board / University</th>
                                        <th>Specialization / Stream</th>
                                        <th>Year of Passing</th>
                                        <th>CGPA / Marks</th>
                                        <th>Percentage</th>
                                        <th>Distinction</th>
                                        <th>Upload</th>
                                        <th>Edit</th>
                                        <th>Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($qualifications)): ?>
                                        <tr>
                                            <td colspan="12" style="text-align:center; color:var(--muted); padding: 12px;">
                                                No Qualification Details Added Yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($qualifications as $i => $q): ?>
                                            <tr>
                                                <td>
                                                    <?= $i + 1 ?>
                                                </td>
                                                <td><strong>
                                                        <?= htmlspecialchars($q['examination'] ?? $q['degree']) ?>
                                                    </strong></td>
                                                <td>
                                                    <?= htmlspecialchars($q['institute_name'] ?? '—') ?>
                                                </td>
                                                <td>
                                                    <?= htmlspecialchars($q['university']) ?>
                                                </td>
                                                <td>
                                                    <?= htmlspecialchars($q['specialization']) ?>
                                                </td>
                                                <td>
                                                    <?= htmlspecialchars((string) $q['graduation_year']) ?>
                                                </td>
                                                <td>
                                                    <?= !empty($q['marks_cgpa']) ? htmlspecialchars($q['marks_cgpa']) : '—' ?>
                                                </td>
                                                <td>
                                                    <?= !empty($q['percentage']) ? htmlspecialchars($q['percentage']) . '%' : '—' ?>
                                                </td>
                                                <td>
                                                    <?= htmlspecialchars($q['distinction'] ?? 'No') ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($q['document_file'])): ?>
                                                        <a href="uploads/qualifications/<?= urlencode($q['document_file']) ?>"
                                                            target="_blank" class="action-link edit">View</a>
                                                    <?php else: ?>
                                                        <span style="color:var(--muted);">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><a class="action-link edit"
                                                        href="edit-qualification.php?id=<?= (int) $q['id'] ?>">Edit</a></td>
                                                <td><a class="action-link delete"
                                                        href="process-faculty-profile.php?action=delete_qual&id=<?= (int) $q['id'] ?>"
                                                        onclick="return confirm('Delete this qualification?');">Delete</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Additional Details Text Box -->
                    <div class="fields-grid" style="padding-top: 10px;">
                        <div class="form-group full-width">
                            <label><strong>Any Additional Details:</strong></label>
                            <textarea name="additional_details"
                                placeholder="Enter any other personal, academic, or professional details..."><?= htmlspecialchars($profile['additional_details'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Actions Bar with True Reset Functionality -->
                    <div class="actions-bar">
                        <button type="submit" class="btn btn-save">&#128190; Save Profile</button>
                        <button type="button" class="btn btn-reset" onclick="resetEntireProfileForm()">&#8635;
                            Reset</button>
                        <a href="dashboard.php" class="btn btn-close">&#10006; Close</a>
                    </div>
                </form>

                <!-- Form for Adding a New Qualification Entry -->
                <div class="section-header-collapsible">&#10133; Add New Qualification Entry</div>

                <form action="process-faculty-profile.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="form_action" value="add_qualification">
                    <div class="fields-grid">
                        <div class="form-group">
                            <label>Examination:&nbsp;<span class="required">*</span></label>
                            <select name="examination" required>
                                <option value="" disabled selected>Select Examination</option>
                                <option value="10">10</option>
                                <option value="12">12</option>
                                <option value="Diploma">Diploma</option>
                                <option value="B.Tech">B.Tech</option>
                                <option value="M.Tech">M.Tech</option>
                                <option value="Ph.D">Ph.D</option>
                                <option value="BCA">BCA</option>
                                <option value="MCA">MCA</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Institute Name:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="institute_name" placeholder="Enter Institute Name" required>
                        </div>

                        <div class="form-group">
                            <label>Board / University:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="university" placeholder="Enter Board or University" required>
                        </div>

                        <div class="form-group">
                            <label>Specialization / Stream:&nbsp;<span class="required">*</span></label>
                            <input type="text" name="specialization" placeholder="e.g. Non-Medical / CSE" required>
                        </div>

                        <div class="form-group">
                            <label>Year of Passing:&nbsp;<span class="required">*</span></label>
                            <input type="number" min="1900" max="2099" name="graduation_year" placeholder="Select Year"
                                required>
                        </div>

                        <div class="form-group">
                            <label>CGPA / Marks:</label>
                            <input type="text" name="marks_cgpa" placeholder="e.g. 8.75 CGPA or 450/500">
                        </div>

                        <div class="form-group">
                            <label>Percentage:</label>
                            <input type="text" name="percentage" placeholder="e.g. 85.5%">
                        </div>

                        <div class="form-group">
                            <label>Distinction:</label>
                            <select name="distinction">
                                <option value="No" selected>No</option>
                                <option value="Yes">Yes</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Upload Document:&nbsp;<span class="required">*</span></label>
                            <div>
                                <input type="file" name="document_file" accept="application/pdf" required>
                                <span class="file-hint-text">Allowed format: PDF (Max size: 10MB) - Mandatory</span>
                            </div>
                        </div>
                        <div></div>
                    </div>

                    <div class="actions-bar" style="background: #f1f5f9;">
                        <button type="submit" class="btn btn-save">&#10133; Submit Qualification Entry</button>
                    </div>
                </form>

            </div>
        </main>
    </div>

    <!-- Live Photo Preview & Clean Reset Functions -->
    <script>
        function previewProfileImage(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];

                if (file.size > 5 * 1024 * 1024) {
                    alert('File size exceeds the 5MB limit.');
                    input.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    const previewImg = document.getElementById('avatarPreview');
                    const placeholder = document.getElementById('placeholderIcon');

                    if (placeholder) {
                        placeholder.style.display = 'none';
                    }
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        }

        function resetEntireProfileForm() {
            if (confirm('Are you sure you want to clear/reset all fields in the profile form?')) {
                const form = document.getElementById('profileMainForm');
                form.querySelectorAll('input:not([type="hidden"]), textarea').forEach(el => el.value = '');
                form.querySelectorAll('select').forEach(sel => sel.selectedIndex = 0);
            }
        }
    </script>
</body>

</html>