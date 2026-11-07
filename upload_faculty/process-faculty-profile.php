<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$uid = (string) $user['uid'];
$conn = getDbConnection();

function clean($v)
{
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

// 1. Delete Qualification
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'delete_qual') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $fstmt = $conn->prepare('SELECT document_file FROM faculty_qualifications WHERE id = ? AND uid = ?');
        $fstmt->bind_param('is', $id, $uid);
        $fstmt->execute();
        $fres = $fstmt->get_result()->fetch_assoc();
        $fstmt->close();

        if ($fres && !empty($fres['document_file'])) {
            $path = __DIR__ . '/uploads/qualifications/' . $fres['document_file'];
            if (file_exists($path)) {
                unlink($path);
            }
        }

        $dstmt = $conn->prepare('DELETE FROM faculty_qualifications WHERE id = ? AND uid = ?');
        if ($dstmt) {
            $dstmt->bind_param('is', $id, $uid);
            $dstmt->execute();
            $dstmt->close();
            $_SESSION['profile_success'] = 'Qualification deleted successfully.';
        } else {
            $_SESSION['profile_error'] = 'Database error: ' . $conn->error;
        }
    }
    $conn->close();
    header('Location: faculty-profile.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: faculty-profile.php');
    exit;
}

$action = $_POST['form_action'] ?? '';

// 2. Add New Qualification Entry
if ($action === 'add_qualification') {
    $examination = clean($_POST['examination'] ?? '');
    $institute_name = clean($_POST['institute_name'] ?? '');
    $university = clean($_POST['university'] ?? '');
    $specialization = clean($_POST['specialization'] ?? '');
    $graduation_year = !empty($_POST['graduation_year']) ? (int) $_POST['graduation_year'] : 0;
    $marks_cgpa = clean($_POST['marks_cgpa'] ?? '');
    $percentage = clean($_POST['percentage'] ?? '');
    $distinction = clean($_POST['distinction'] ?? 'No');

    if (!$examination || !$institute_name || !$university || !$specialization || !$graduation_year) {
        $_SESSION['profile_error'] = 'Please fill all required qualification fields.';
        $conn->close();
        header('Location: faculty-profile.php');
        exit;
    }

    if (empty($_FILES['document_file']['name']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['profile_error'] = 'Uploading a qualification document (PDF) is mandatory.';
        $conn->close();
        header('Location: faculty-profile.php');
        exit;
    }

    $tmpPath = $_FILES['document_file']['tmp_name'];
    $fileSize = $_FILES['document_file']['size'];
    $mimeType = mime_content_type($tmpPath);

    if ($fileSize > 10 * 1024 * 1024) {
        $_SESSION['profile_error'] = 'Document size exceeds maximum limit of 10MB.';
        $conn->close();
        header('Location: faculty-profile.php');
        exit;
    }

    if ($mimeType !== 'application/pdf') {
        $_SESSION['profile_error'] = 'Invalid document format. Only PDF files are allowed.';
        $conn->close();
        header('Location: faculty-profile.php');
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/qualifications/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $docFile = $uid . '_qual_' . time() . '.pdf';
    move_uploaded_file($tmpPath, $uploadDir . $docFile);

    $stmt = $conn->prepare('INSERT INTO faculty_qualifications (uid, examination, institute_name, specialization, university, graduation_year, marks_cgpa, percentage, distinction, document_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        $_SESSION['profile_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: faculty-profile.php');
        exit;
    }

    $stmt->bind_param('sssssissss', $uid, $examination, $institute_name, $specialization, $university, $graduation_year, $marks_cgpa, $percentage, $distinction, $docFile);
    if ($stmt->execute()) {
        $_SESSION['profile_success'] = 'Qualification added successfully.';
    } else {
        $_SESSION['profile_error'] = 'Could not save qualification: ' . $stmt->error;
    }
    $stmt->close();
    $conn->close();

    header('Location: faculty-profile.php');
    exit;
}

// 3. Save / Update Full Faculty Profile
if ($action === 'save_profile') {
    // Personal Details
    $title = clean($_POST['title'] ?? 'Prof.');
    $first_name = clean($_POST['first_name'] ?? '');
    $last_name = clean($_POST['last_name'] ?? '');
    $mother_name = clean($_POST['mother_name'] ?? '');
    $father_name = clean($_POST['father_name'] ?? '');
    $marital_status = clean($_POST['marital_status'] ?? '');
    $gender = clean($_POST['gender'] ?? '');
    $nationality = clean($_POST['nationality'] ?? 'Indian');
    $category = clean($_POST['category'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $contact_number = clean($_POST['contact_number'] ?? '');
    $aadhar_number = clean($_POST['aadhar_number'] ?? '');
    $pan_number = clean($_POST['pan_number'] ?? '');
    $passport_number = clean($_POST['passport_number'] ?? '');
    $voter_card_no = clean($_POST['voter_card_no'] ?? '');
    $punjabi_matric = clean($_POST['punjabi_matric'] ?? 'No');
    $highest_qualification = clean($_POST['highest_qualification'] ?? '');
    $correspondence_address = clean($_POST['correspondence_address'] ?? '');
    $permanent_address = clean($_POST['permanent_address'] ?? '');
    $website = clean($_POST['website'] ?? '');
    $membership = clean($_POST['membership'] ?? '');
    $additional_details = clean($_POST['additional_details'] ?? '');

    // Identifiers & Research IDs
    $vidwan_id = clean($_POST['vidwan_id'] ?? '');
    $orcid = clean($_POST['orcid'] ?? '');
    $scopus_id = clean($_POST['scopus_id'] ?? '');
    $researcher_id = clean($_POST['researcher_id'] ?? '');
    $google_scholar = clean($_POST['google_scholar'] ?? '');
    $dob = !empty($_POST['dob']) ? trim($_POST['dob']) : null;
    $blood_group = clean($_POST['blood_group'] ?? '');

    // Professional Details (Fully captured)
    $employee_no = clean($_POST['employee_no'] ?? '');
    $faculty_type = clean($_POST['faculty_type'] ?? 'Teaching');
    $doj = !empty($_POST['doj']) ? trim($_POST['doj']) : null;
    $relieving_date = !empty($_POST['relieving_date']) ? trim($_POST['relieving_date']) : null;
    $teaching_exp = !empty($_POST['teaching_exp']) ? (float) $_POST['teaching_exp'] : 0.0;
    $industrial_exp = !empty($_POST['industrial_exp']) ? (float) $_POST['industrial_exp'] : 0.0;
    $faculty_serving = clean($_POST['faculty_serving'] ?? 'Serving');
    $last_promotion = !empty($_POST['last_promotion']) ? (int) $_POST['last_promotion'] : null;
    $remarks = clean($_POST['remarks'] ?? '');
    $responsibilities = clean($_POST['responsibilities'] ?? '');
    $current_designation = clean($_POST['current_designation'] ?? 'Assistant Professor');
    $retirement_date = !empty($_POST['retirement_date']) ? trim($_POST['retirement_date']) : null;
    $salary_pay = !empty($_POST['salary_pay']) ? (float) $_POST['salary_pay'] : 0.0;
    $research_interest = clean($_POST['research_interest'] ?? '');
    $specialization = clean($_POST['specialization'] ?? '');
    $skills = clean($_POST['skills'] ?? '');

    if (!$first_name || !$last_name || !$email) {
        $_SESSION['profile_error'] = 'First Name, Last Name, and Email Id are required.';
        $conn->close();
        header('Location: faculty-profile.php');
        exit;
    }

    // Photo Handling
    $photoFile = null;
    if (!empty($_FILES['profile_photo']['name']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['profile_photo']['tmp_name'];
        $fileSize = $_FILES['profile_photo']['size'];
        $mimeType = mime_content_type($tmpPath);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'];

        if ($fileSize > 5 * 1024 * 1024) {
            $_SESSION['profile_error'] = 'Profile image exceeds maximum limit of 5MB.';
            $conn->close();
            header('Location: faculty-profile.php');
            exit;
        }

        if (!in_array($mimeType, $allowedMimes, true)) {
            $_SESSION['profile_error'] = 'Invalid image format. Only JPG, JPEG, and PNG files are allowed.';
            $conn->close();
            header('Location: faculty-profile.php');
            exit;
        }

        $ext = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
        $uploadDir = __DIR__ . '/uploads/profiles/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $photoFile = $uid . '_avatar_' . time() . '.' . $ext;
        move_uploaded_file($tmpPath, $uploadDir . $photoFile);
    }

    // Build query with photo or without
    if ($photoFile) {
        $sql = "INSERT INTO faculty_profiles (
            uid, title, first_name, last_name, mother_name, father_name, marital_status, gender,
            nationality, category, email, contact_number, aadhar_number, pan_number, passport_number,
            voter_card_no, punjabi_matric, highest_qualification, correspondence_address, permanent_address,
            website, membership, additional_details, vidwan_id, orcid, scopus_id, researcher_id,
            google_scholar, dob, blood_group, employee_no, faculty_type, doj, relieving_date,
            teaching_exp, industrial_exp, faculty_serving, last_promotion, remarks, responsibilities,
            current_designation, retirement_date, salary_pay, research_interest, specialization, skills, profile_photo
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?
        ) ON DUPLICATE KEY UPDATE
            title=VALUES(title), first_name=VALUES(first_name), last_name=VALUES(last_name),
            mother_name=VALUES(mother_name), father_name=VALUES(father_name), marital_status=VALUES(marital_status),
            gender=VALUES(gender), nationality=VALUES(nationality), category=VALUES(category), email=VALUES(email),
            contact_number=VALUES(contact_number), aadhar_number=VALUES(aadhar_number), pan_number=VALUES(pan_number),
            passport_number=VALUES(passport_number), voter_card_no=VALUES(voter_card_no), punjabi_matric=VALUES(punjabi_matric),
            highest_qualification=VALUES(highest_qualification), correspondence_address=VALUES(correspondence_address),
            permanent_address=VALUES(permanent_address), website=VALUES(website), membership=VALUES(membership),
            additional_details=VALUES(additional_details), vidwan_id=VALUES(vidwan_id), orcid=VALUES(orcid),
            scopus_id=VALUES(scopus_id), researcher_id=VALUES(researcher_id), google_scholar=VALUES(google_scholar),
            dob=VALUES(dob), blood_group=VALUES(blood_group), employee_no=VALUES(employee_no), faculty_type=VALUES(faculty_type),
            doj=VALUES(doj), relieving_date=VALUES(relieving_date), teaching_exp=VALUES(teaching_exp),
            industrial_exp=VALUES(industrial_exp), faculty_serving=VALUES(faculty_serving), last_promotion=VALUES(last_promotion),
            remarks=VALUES(remarks), responsibilities=VALUES(responsibilities), current_designation=VALUES(current_designation),
            retirement_date=VALUES(retirement_date), salary_pay=VALUES(salary_pay), research_interest=VALUES(research_interest),
            specialization=VALUES(specialization), skills=VALUES(skills), profile_photo=VALUES(profile_photo)";

        $params = [
            $uid,
            $title,
            $first_name,
            $last_name,
            $mother_name,
            $father_name,
            $marital_status,
            $gender,
            $nationality,
            $category,
            $email,
            $contact_number,
            $aadhar_number,
            $pan_number,
            $passport_number,
            $voter_card_no,
            $punjabi_matric,
            $highest_qualification,
            $correspondence_address,
            $permanent_address,
            $website,
            $membership,
            $additional_details,
            $vidwan_id,
            $orcid,
            $scopus_id,
            $researcher_id,
            $google_scholar,
            $dob,
            $blood_group,
            $employee_no,
            $faculty_type,
            $doj,
            $relieving_date,
            $teaching_exp,
            $industrial_exp,
            $faculty_serving,
            $last_promotion,
            $remarks,
            $responsibilities,
            $current_designation,
            $retirement_date,
            $salary_pay,
            $research_interest,
            $specialization,
            $skills,
            $photoFile
        ];
    } else {
        $sql = "INSERT INTO faculty_profiles (
            uid, title, first_name, last_name, mother_name, father_name, marital_status, gender,
            nationality, category, email, contact_number, aadhar_number, pan_number, passport_number,
            voter_card_no, punjabi_matric, highest_qualification, correspondence_address, permanent_address,
            website, membership, additional_details, vidwan_id, orcid, scopus_id, researcher_id,
            google_scholar, dob, blood_group, employee_no, faculty_type, doj, relieving_date,
            teaching_exp, industrial_exp, faculty_serving, last_promotion, remarks, responsibilities,
            current_designation, retirement_date, salary_pay, research_interest, specialization, skills
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?
        ) ON DUPLICATE KEY UPDATE
            title=VALUES(title), first_name=VALUES(first_name), last_name=VALUES(last_name),
            mother_name=VALUES(mother_name), father_name=VALUES(father_name), marital_status=VALUES(marital_status),
            gender=VALUES(gender), nationality=VALUES(nationality), category=VALUES(category), email=VALUES(email),
            contact_number=VALUES(contact_number), aadhar_number=VALUES(aadhar_number), pan_number=VALUES(pan_number),
            passport_number=VALUES(passport_number), voter_card_no=VALUES(voter_card_no), punjabi_matric=VALUES(punjabi_matric),
            highest_qualification=VALUES(highest_qualification), correspondence_address=VALUES(correspondence_address),
            permanent_address=VALUES(permanent_address), website=VALUES(website), membership=VALUES(membership),
            additional_details=VALUES(additional_details), vidwan_id=VALUES(vidwan_id), orcid=VALUES(orcid),
            scopus_id=VALUES(scopus_id), researcher_id=VALUES(researcher_id), google_scholar=VALUES(google_scholar),
            dob=VALUES(dob), blood_group=VALUES(blood_group), employee_no=VALUES(employee_no), faculty_type=VALUES(faculty_type),
            doj=VALUES(doj), relieving_date=VALUES(relieving_date), teaching_exp=VALUES(teaching_exp),
            industrial_exp=VALUES(industrial_exp), faculty_serving=VALUES(faculty_serving), last_promotion=VALUES(last_promotion),
            remarks=VALUES(remarks), responsibilities=VALUES(responsibilities), current_designation=VALUES(current_designation),
            retirement_date=VALUES(retirement_date), salary_pay=VALUES(salary_pay), research_interest=VALUES(research_interest),
            specialization=VALUES(specialization), skills=VALUES(skills)";

        $params = [
            $uid,
            $title,
            $first_name,
            $last_name,
            $mother_name,
            $father_name,
            $marital_status,
            $gender,
            $nationality,
            $category,
            $email,
            $contact_number,
            $aadhar_number,
            $pan_number,
            $passport_number,
            $voter_card_no,
            $punjabi_matric,
            $highest_qualification,
            $correspondence_address,
            $permanent_address,
            $website,
            $membership,
            $additional_details,
            $vidwan_id,
            $orcid,
            $scopus_id,
            $researcher_id,
            $google_scholar,
            $dob,
            $blood_group,
            $employee_no,
            $faculty_type,
            $doj,
            $relieving_date,
            $teaching_exp,
            $industrial_exp,
            $faculty_serving,
            $last_promotion,
            $remarks,
            $responsibilities,
            $current_designation,
            $retirement_date,
            $salary_pay,
            $research_interest,
            $specialization,
            $skills
        ];
    }

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $_SESSION['profile_error'] = 'Database error: ' . $conn->error;
        $conn->close();
        header('Location: faculty-profile.php');
        exit;
    }

    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);

    if (!$stmt->execute()) {
        $_SESSION['profile_error'] = 'Could not save profile: ' . $stmt->error;
    } else {
        $_SESSION['profile_success'] = 'Faculty profile saved successfully with all details.';
    }

    $stmt->close();
    $conn->close();
    header('Location: faculty-profile.php');
    exit;
}