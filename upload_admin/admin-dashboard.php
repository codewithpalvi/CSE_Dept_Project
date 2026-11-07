<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$user = $_SESSION['user'];
$currentPage = 'admin-dashboard.php';

$conn = getDbConnection();

// Filters from GET request
$academicYear = trim($_GET['academic_year'] ?? '');
$activityType = trim($_GET['activity_type'] ?? '');
$semester = trim($_GET['semester'] ?? '');
$searchEmail = trim($_GET['search_email'] ?? '');

$allActivities = [];

function getAcademicMeta($dateStr)
{
    if (empty($dateStr) || $dateStr === '0000-00-00') {
        return ['year' => '—', 'sem' => '—'];
    }
    $ts = strtotime($dateStr);
    if (!$ts) {
        return ['year' => '—', 'sem' => '—'];
    }

    $year = (int) date('Y', $ts);
    $month = (int) date('n', $ts);

    if ($month >= 7) {
        $acadYear = $year . '-' . substr((string) ($year + 1), -2);
        $sem = 'Jul-Dec';
    } else {
        $acadYear = ($year - 1) . '-' . substr((string) $year, -2);
        $sem = 'Jan-Jun';
    }
    return ['year' => $acadYear, 'sem' => $sem];
}

// 1. Research Publications
$qPubs = "SELECT rp.*, u.email AS faculty_email, u.name AS faculty_name 
          FROM research_publications rp 
          LEFT JOIN users u ON rp.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qPubs)) {
    while ($row = $res->fetch_assoc()) {
        $pubYear = !empty($row['publication_year']) ? (int) $row['publication_year'] : (int) date('Y', strtotime($row['created_at']));
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Research Paper',
            'nature' => 'Published',
            'academic_year' => $pubYear . '-' . substr((string) ($pubYear + 1), -2),
            'semester' => 'Jan-Jun',
            'from_date' => $pubYear . '-01-01',
            'to_date' => '',
            'organization' => $row['publisher'] ?? ($row['journal_title'] ?? '—'),
            'topic' => $row['paper_title'] ?? '—',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => '../uploads/research-publications/' . ($row['document_file'] ?? '')
        ];
    }
}

// 2. Book Chapters
$qChapters = "SELECT bc.*, u.email AS faculty_email, u.name AS faculty_name 
              FROM book_chapters bc 
              LEFT JOIN users u ON bc.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qChapters)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta($row['created_at']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Book Chapter',
            'nature' => 'Published',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => $row['book_title'] ?? '—',
            'topic' => $row['chapter_title'] ?? '—',
            'document_file' => $row['chapter_file'] ?? '',
            'doc_path' => '../uploads/book-chapters/' . ($row['chapter_file'] ?? '')
        ];
    }
}

// 3. Programs Organized
$qOrg = "SELECT po.*, u.email AS faculty_email, u.name AS faculty_name 
         FROM programs_organized po 
         LEFT JOIN users u ON po.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qOrg)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta($row['start_date']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => !empty($row['program_type']) ? $row['program_type'] : 'Event',
            'nature' => 'Organized',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => $row['start_date'] ?? '',
            'to_date' => $row['end_date'] ?? '',
            'organization' => $row['event_organizer'] ?? '—',
            'topic' => $row['program_title'] ?? '—',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => '../uploads/programs-organized/' . ($row['document_file'] ?? '')
        ];
    }
}

// 4. Programs Attended
$qAtt = "SELECT pa.*, u.email AS faculty_email, u.name AS faculty_name 
         FROM programs_attended pa 
         LEFT JOIN users u ON pa.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qAtt)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta($row['start_date']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => !empty($row['program_type']) ? $row['program_type'] : 'Event',
            'nature' => 'Participated',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => $row['start_date'] ?? '',
            'to_date' => $row['end_date'] ?? '',
            'organization' => $row['event_organizer'] ?? '—',
            'topic' => $row['program_title'] ?? '—',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => '../uploads/programs-attended/' . ($row['document_file'] ?? '')
        ];
    }
}

// 5. Fellowship & Scholarship
$qFs = "SELECT fs.*, u.email AS faculty_email, u.name AS faculty_name 
        FROM fellowship_scholarship fs 
        LEFT JOIN users u ON fs.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qFs)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta($row['start_date']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => !empty($row['type']) ? $row['type'] : 'Fellowship',
            'nature' => 'Awarded',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => $row['start_date'] ?? '',
            'to_date' => $row['end_date'] ?? '',
            'organization' => $row['awarded_by'] ?? '—',
            'topic' => $row['fellowship_for'] ?? '—',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => '../uploads/fellowship-scholarship/' . ($row['document_file'] ?? '')
        ];
    }
}

// 6. Research Projects
$qRp = "SELECT rpj.*, u.email AS faculty_email, u.name AS faculty_name 
        FROM research_projects rpj 
        LEFT JOIN users u ON rpj.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qRp)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta($row['sanctioned_date']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Research Project',
            'nature' => 'Sanctioned',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => $row['sanctioned_date'] ?? '',
            'to_date' => '',
            'organization' => $row['funding_agency'] ?? '—',
            'topic' => $row['project_title'] ?? '—',
            'document_file' => $row['project_file'] ?? '',
            'doc_path' => '../uploads/research-projects/' . ($row['project_file'] ?? '')
        ];
    }
}

// 7. Expert Talks Delivered
$qTalks = "SELECT et.*, u.email AS faculty_email, u.name AS fallback_name 
           FROM expert_talks et 
           LEFT JOIN users u ON et.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qTalks)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta($row['talk_date']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => !empty($row['faculty_name']) ? $row['faculty_name'] : ($row['fallback_name'] ?? ''),
            'activity_type' => 'Expert Talk',
            'nature' => 'Delivered',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => $row['talk_date'] ?? '',
            'to_date' => '',
            'organization' => $row['organization'] ?? '—',
            'topic' => $row['topic'] ?? '—',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => '../uploads/expert-talks/' . ($row['document_file'] ?? '')
        ];
    }
}

// 8. Interaction with Outside World
$qIow = "SELECT iow.*, u.email AS faculty_email, u.name AS fallback_name 
         FROM interaction_outside_world iow 
         LEFT JOIN users u ON iow.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qIow)) {
    while ($row = $res->fetch_assoc()) {
        $y = (int) $row['year'];
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => !empty($row['faculty_name']) ? $row['faculty_name'] : ($row['fallback_name'] ?? ''),
            'activity_type' => 'Interaction (' . $row['interaction_type'] . ')',
            'nature' => 'Collaborated',
            'academic_year' => $y . '-' . substr((string) ($y + 1), -2),
            'semester' => 'Jan-Jun',
            'from_date' => $y . '-01-01',
            'to_date' => '',
            'organization' => $row['entity_name'] ?? '—',
            'topic' => $row['interaction_type'] . ': ' . $row['entity_name'],
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => '../uploads/interactions/' . ($row['document_file'] ?? '')
        ];
    }
}

// 9. Consultancy / Testing Projects
$qConsult = "SELECT cp.*, u.email AS faculty_email, u.name AS fallback_name 
             FROM consultancy_projects cp 
             LEFT JOIN users u ON cp.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qConsult)) {
    while ($row = $res->fetch_assoc()) {
        $y = (int) $row['commencement_year'];
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['fallback_name'] ?? '',
            'activity_type' => 'Consultancy Project',
            'nature' => $row['project_type'] ?? 'Consultancy',
            'academic_year' => $y . '-' . substr((string) ($y + 1), -2),
            'semester' => 'Jan-Jun',
            'from_date' => $y . '-01-01',
            'to_date' => !empty($row['completion_year']) ? $row['completion_year'] . '-12-31' : '',
            'organization' => !empty($row['client']) ? $row['client'] : ($row['funding_agency'] ?? '—'),
            'topic' => $row['project_title'] . ' (₹' . number_format((float) ($row['amount'] ?? 0), 2) . ')',
            'document_file' => $row['sanction_letter'] ?? '',
            'doc_path' => '../uploads/consultancy-projects/' . ($row['sanction_letter'] ?? '')
        ];
    }
}

// 10. Grants Fetched
$qGrants = "SELECT gf.*, u.email AS faculty_email, u.name AS faculty_name 
            FROM grants_fetched gf 
            LEFT JOIN users u ON gf.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qGrants)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta($row['created_at']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Grant Fetched',
            'nature' => $row['level'] ?? 'National',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => $row['funding_agency'] ?? '—',
            'topic' => $row['event_name'] . ' (' . $row['duration'] . ' days)',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => '../uploads/grants-fetched/' . ($row['document_file'] ?? '')
        ];
    }
}

// 11. Faculty Workload
$qWorkload = "SELECT fw.*, u.email AS faculty_email, u.name AS faculty_name 
              FROM faculty_workload fw 
              LEFT JOIN users u ON fw.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qWorkload)) {
    while ($row = $res->fetch_assoc()) {
        $courseEntries = [];

        $c1Code = $row['course1_code'] ?: ($row['course_code'] ?? '');
        $c1Title = $row['course1_title'] ?: ($row['course_title'] ?? '');
        $c1Hours = (string) ($row['course1_hours'] ?: $row['hours_per_week']);
        $c1Batch = $row['course1_batch'] ?: ($row['batch_section'] ?? '');
        $c1Result = $row['course1_result'] ?: ($row['result'] ?? '');
        if (!empty($c1Code) || !empty($c1Title)) {
            $courseEntries[] = "Course 1: {$c1Code} - {$c1Title} ({$c1Hours} hrs/wk, Batch: {$c1Batch}, Result: {$c1Result})";
        }

        if (!empty($row['course2_code']) || !empty($row['course2_title'])) {
            $courseEntries[] = "Course 2: {$row['course2_code']} - {$row['course2_title']} ({$row['course2_hours']} hrs/wk, Batch: {$row['course2_batch']}, Result: {$row['course2_result']})";
        }

        if (!empty($row['course3_code']) || !empty($row['course3_title'])) {
            $courseEntries[] = "Course 3: {$row['course3_code']} - {$row['course3_title']} ({$row['course3_hours']} hrs/wk, Batch: {$row['course3_batch']}, Result: {$row['course3_result']})";
        }

        if (!empty($row['course4_code']) || !empty($row['course4_title'])) {
            $courseEntries[] = "Course 4: {$row['course4_code']} - {$row['course4_title']} ({$row['course4_hours']} hrs/wk, Batch: {$row['course4_batch']}, Result: {$row['course4_result']})";
        }

        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Workload',
            'nature' => 'Teaching',
            'academic_year' => $row['academic_year'] ?? '—',
            'semester' => $row['semester'] ?? '—',
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => 'Batch: ' . ($c1Batch ?: '—'),
            'topic' => !empty($courseEntries) ? implode(' | ', $courseEntries) : 'No course details recorded',
            'document_file' => '',
            'doc_path' => ''
        ];
    }
}

// 12. B.Tech Projects Guided
$qBtech = "SELECT bp.*, u.email AS faculty_email, u.name AS faculty_name 
           FROM btech_projects_guided bp 
           LEFT JOIN users u ON bp.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qBtech)) {
    while ($row = $res->fetch_assoc()) {
        $facName = !empty($row['faculty_name']) ? $row['faculty_name'] : $row['uid'];
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $facName,
            'activity_type' => 'B.Tech Project',
            'nature' => $row['project_type'] . ' Project',
            'academic_year' => !empty($row['academic_year']) ? $row['academic_year'] : '—',
            'semester' => $row['semester'] ?? '—',
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => 'Class: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Students: ' . $row['student_name'] . ')',
            'document_file' => '',
            'doc_path' => ''
        ];
    }
}

// 13. M.Tech Projects Guided
$qMtech = "SELECT mp.*, u.email AS faculty_email, u.name AS faculty_name 
           FROM mtech_projects_guided mp 
           LEFT JOIN users u ON mp.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qMtech)) {
    while ($row = $res->fetch_assoc()) {
        $facName = !empty($row['faculty_name']) ? $row['faculty_name'] : $row['uid'];
        $resTitle = !empty($row['research_title']) ? $row['research_title'] : ($row['project_type'] ?? '—');
        $coSuper = !empty($row['co_supervisor']) ? ' | Co-supervisor: ' . $row['co_supervisor'] : '';

        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $facName,
            'activity_type' => 'M.Tech Project',
            'nature' => 'Guided',
            'academic_year' => !empty($row['academic_year']) ? $row['academic_year'] : '—',
            'semester' => $row['semester'] ?? '—',
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => 'Class: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Title: ' . $resTitle . ', Students: ' . $row['student_name'] . $coSuper . ')',
            'document_file' => '',
            'doc_path' => ''
        ];
    }
}

// 14. Ph.D Projects Guided
$qPhd = "SELECT pp.*, u.email AS faculty_email, u.name AS faculty_name 
         FROM phd_projects_guided pp 
         LEFT JOIN users u ON pp.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qPhd)) {
    while ($row = $res->fetch_assoc()) {
        $facName = !empty($row['faculty_name']) ? $row['faculty_name'] : $row['uid'];
        $resTitle = !empty($row['research_title']) ? $row['research_title'] : ($row['project_type'] ?? '—');
        $univ = !empty($row['university']) ? ' | Univ: ' . $row['university'] : '';
        $coSuper = !empty($row['co_supervisor']) ? ' | Co-supervisor: ' . $row['co_supervisor'] : '';

        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $facName,
            'activity_type' => 'Ph.D Project',
            'nature' => 'Guidance',
            'academic_year' => !empty($row['academic_year']) ? $row['academic_year'] : '—',
            'semester' => $row['semester'] ?? '—',
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => 'Batch: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Title: ' . $resTitle . ', Scholars: ' . $row['student_name'] . $univ . $coSuper . ')',
            'document_file' => '',
            'doc_path' => ''
        ];
    }
}

// 15. Patents & Innovation
$qPatents = "SELECT p.*, u.email AS faculty_email, u.name AS faculty_name 
             FROM patent_innovation p 
             LEFT JOIN users u ON p.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qPatents)) {
    while ($row = $res->fetch_assoc()) {
        $pYear = !empty($row['year']) ? (int) $row['year'] : (int) date('Y', strtotime($row['created_at']));
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Patent',
            'nature' => !empty($row['status']) ? $row['status'] : 'Filed',
            'academic_year' => $pYear . '-' . substr((string) ($pYear + 1), -2),
            'semester' => 'Jan-Jun',
            'from_date' => $pYear . '-01-01',
            'to_date' => '',
            'organization' => !empty($row['patent_no']) ? 'Patent No: ' . $row['patent_no'] : '—',
            'topic' => $row['title'] ?? '—',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => !empty($row['document_file']) ? '../uploads/patents/' . $row['document_file'] : ''
        ];
    }
}

// 16. Sponsored Projects
$qSponsored = "SELECT sp.*, u.email AS faculty_email, u.name AS faculty_name 
               FROM sponsored_projects sp 
               LEFT JOIN users u ON sp.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qSponsored)) {
    while ($row = $res->fetch_assoc()) {
        $sYear = !empty($row['year_sanction']) ? (int) $row['year_sanction'] : (int) date('Y', strtotime($row['created_at']));
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Sponsored Project',
            'nature' => !empty($row['status']) ? $row['status'] : 'Sanctioned',
            'academic_year' => $sYear . '-' . substr((string) ($sYear + 1), -2),
            'semester' => 'Jan-Jun',
            'from_date' => $sYear . '-01-01',
            'to_date' => '',
            'organization' => !empty($row['sponsoring_org']) ? $row['sponsoring_org'] : ($row['collaborating_org'] ?? '—'),
            'topic' => $row['project_title'] . ' (₹' . number_format((float) ($row['amount'] ?? 0), 2) . ', PI: ' . ($row['principal_investigator'] ?? '—') . ')',
            'document_file' => $row['sanction_letter'] ?? '',
            'doc_path' => !empty($row['sanction_letter']) ? '../uploads/sponsored-projects/' . $row['sanction_letter'] : ''
        ];
    }
}

// 17. Awards & Honors
$qAwards = "SELECT a.*, u.email AS faculty_email, u.name AS faculty_name 
            FROM awards_honors a 
            LEFT JOIN users u ON a.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qAwards)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta(!empty($row['award_date']) ? $row['award_date'] : $row['created_at']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Award & Honor',
            'nature' => !empty($row['award_level']) ? $row['award_level'] : 'Awarded',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => !empty($row['award_date']) ? $row['award_date'] : date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => $row['awarding_agency'] ?? '—',
            'topic' => $row['award_name'] . (!empty($row['description']) ? ' (' . $row['description'] . ')' : ''),
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => !empty($row['document_file']) ? '../uploads/awards/' . $row['document_file'] : ''
        ];
    }
}

// 18. Book Published
$qBooks = "SELECT b.*, u.email AS faculty_email, u.name AS faculty_name 
           FROM book_published b 
           LEFT JOIN users u ON b.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qBooks)) {
    while ($row = $res->fetch_assoc()) {
        $bYear = !empty($row['published_year']) ? (int) $row['published_year'] : (int) date('Y', strtotime($row['created_at']));
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Book Published',
            'nature' => !empty($row['book_type']) ? $row['book_type'] : 'Book',
            'academic_year' => $bYear . '-' . substr((string) ($bYear + 1), -2),
            'semester' => 'Jan-Jun',
            'from_date' => $bYear . '-01-01',
            'to_date' => '',
            'organization' => $row['publisher'] ?? '—',
            'topic' => $row['book_title'] . (!empty($row['isbn']) ? ' (ISBN: ' . $row['isbn'] . ')' : ''),
            'document_file' => $row['book_file'] ?? '',
            'doc_path' => !empty($row['book_file']) ? '../uploads/books-published/' . $row['book_file'] : ''
        ];
    }
}

// 19. Professional Bodies
$qPb = "SELECT pb.*, u.email AS faculty_email, u.name AS faculty_name 
        FROM professional_bodies pb 
        LEFT JOIN users u ON pb.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qPb)) {
    while ($row = $res->fetch_assoc()) {
        $meta = getAcademicMeta(!empty($row['membership_date']) ? $row['membership_date'] : $row['created_at']);
        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Professional Body',
            'nature' => !empty($row['membership_type']) ? $row['membership_type'] . ' Member' : 'Member',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'from_date' => !empty($row['membership_date']) ? $row['membership_date'] : date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '',
            'organization' => $row['org_name'] ?? '—',
            'topic' => 'Membership No: ' . (!empty($row['membership_no']) ? $row['membership_no'] : '—') . ' (' . ($row['org_name'] ?? '—') . ')',
            'document_file' => $row['document_file'] ?? '',
            'doc_path' => !empty($row['document_file']) ? '../uploads/professional-bodies/' . $row['document_file'] : ''
        ];
    }
}

$conn->close();

// Strict consecutive 1-year spans
$singleYears = [];
$startYear = 2015;
$currentYear = (int) date('Y');
$endYear = max($currentYear + 5, 2035);

for ($y = $startYear; $y <= $endYear; $y++) {
    $nextShort = str_pad((string) (($y + 1) % 100), 2, '0', STR_PAD_LEFT);
    $singleYears[] = $y . '-' . $nextShort;
}
rsort($singleYears);

// Filter array in PHP: checks supervisor name/email first, followed by topic search
$filteredRows = array_filter($allActivities, function ($item) use ($academicYear, $activityType, $semester, $searchEmail) {
    if ($academicYear !== '' && $item['academic_year'] !== $academicYear) {
        return false;
    }
    if ($activityType !== '' && stripos($item['activity_type'], $activityType) === false) {
        return false;
    }
    if ($semester !== '') {
        $targetSem = strtolower(trim($semester));
        $itemSem = strtolower(trim($item['semester']));
        if ($targetSem === 'odd' && $itemSem !== 'jul-dec' && $itemSem !== 'odd') {
            return false;
        } elseif ($targetSem === 'even' && $itemSem !== 'jan-jun' && $itemSem !== 'even') {
            return false;
        } elseif ($targetSem !== 'odd' && $targetSem !== 'even' && $itemSem !== $targetSem) {
            return false;
        }
    }
    if ($searchEmail !== '') {
        $query = strtolower($searchEmail);
        $facName = strtolower($item['faculty_name']);
        $facEmail = strtolower($item['faculty_email']);
        $topic = strtolower($item['topic']);

        // Matches supervisor name or email directly; or matches the general topic
        if (strpos($facName, $query) === false && strpos($facEmail, $query) === false && strpos($topic, $query) === false) {
            return false;
        }
    }
    return true;
});

usort($filteredRows, function ($a, $b) {
    return strcmp($b['from_date'], $a['from_date']);
});

$totalRecords = count($filteredRows);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Faculty Activities | CSE Portal</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-main-wrap {
            padding: 24px 32px;
            background: #f8fafc;
            min-height: calc(100vh - 72px);
        }

        .dashboard-top-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .dashboard-top-row h1 {
            font-size: 1.25rem;
            color: #1e293b;
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }

        .badge-counter {
            background: #e0e7ff;
            color: #3730a3;
            padding: 6px 14px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .card-container {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
        }

        .filter-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .filter-select,
        .search-input {
            padding: 8px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.82rem;
            font-family: inherit;
            color: #334155;
            outline: none;
            background: #fff;
        }

        .search-input {
            min-width: 220px;
        }

        .btn-action {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }

        .btn-search {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }

        .btn-search:hover {
            background: #1d4ed8;
        }

        .btn-reset {
            background: #fff;
            color: #475569;
            border-color: #cbd5e1;
        }

        .btn-reset:hover {
            background: #f1f5f9;
        }

        .btn-pdf {
            background: #fff;
            color: #dc2626;
            border-color: #f87171;
        }

        .btn-pdf:hover {
            background: #fef2f2;
        }

        .btn-excel {
            background: #fff;
            color: #16a34a;
            border-color: #4ade80;
        }

        .btn-excel:hover {
            background: #f0fdf4;
        }

        .activities-table-wrapper {
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        table.activities-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            text-align: left;
            white-space: nowrap;
        }

        table.activities-table thead tr {
            background: #e2e8f0;
            color: #1e293b;
        }

        table.activities-table th {
            padding: 12px 14px;
            font-weight: 600;
            border-bottom: 1.5px solid #cbd5e1;
        }

        table.activities-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        table.activities-table tbody tr:hover {
            background: #f8fafc;
        }

        .doc-link {
            color: #0284c7;
            text-decoration: none;
            font-weight: 600;
        }

        .doc-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php include 'admin-sidebar.php'; ?>

        <main class="admin-main-wrap" style="flex:1;">
            <div class="dashboard-top-row">
                <h1>All Faculty Activities</h1>
                <div class="badge-counter">Total Records :
                    <?= (int) $totalRecords ?>
                </div>
            </div>

            <div class="card-container">
                <form method="GET" action="admin-dashboard.php" class="filter-row">
                    <select name="academic_year" class="filter-select">
                        <option value="">Academic Year</option>
                        <?php foreach ($singleYears as $yr): ?>
                            <option value="<?= htmlspecialchars($yr) ?>" <?= $academicYear === $yr ? 'selected' : '' ?>>
                                <?= htmlspecialchars($yr) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="activity_type" class="filter-select">
                        <option value="">Activity Type</option>
                        <option value="Workload" <?= $activityType === 'Workload' ? 'selected' : '' ?>>Faculty Workload
                        </option>
                        <option value="B.Tech Project" <?= $activityType === 'B.Tech Project' ? 'selected' : '' ?>>B.Tech
                            Projects Guided</option>
                        <option value="M.Tech Project" <?= $activityType === 'M.Tech Project' ? 'selected' : '' ?>>M.Tech
                            Projects Guided</option>
                        <option value="Ph.D Project" <?= $activityType === 'Ph.D Project' ? 'selected' : '' ?>>Ph.D
                            Projects Guided</option>
                        <option value="Patent" <?= $activityType === 'Patent' ? 'selected' : '' ?>>Patent &amp; Innovation
                        </option>
                        <option value="Sponsored Project" <?= $activityType === 'Sponsored Project' ? 'selected' : '' ?>
                            >Sponsored Projects</option>
                        <option value="Award & Honor" <?= $activityType === 'Award & Honor' ? 'selected' : '' ?>>Award
                            &amp; Honors</option>
                        <option value="Book Published" <?= $activityType === 'Book Published' ? 'selected' : '' ?>>Book
                            Published</option>
                        <option value="Professional Body" <?= $activityType === 'Professional Body' ? 'selected' : '' ?>
                            >Professional Bodies</option>
                        <option value="Training" <?= $activityType === 'Training' ? 'selected' : '' ?>>Training</option>
                        <option value="FDP" <?= $activityType === 'FDP' ? 'selected' : '' ?>>FDP</option>
                        <option value="Conference" <?= $activityType === 'Conference' ? 'selected' : '' ?>>Conference
                        </option>
                        <option value="Seminar" <?= $activityType === 'Seminar' ? 'selected' : '' ?>>Seminar</option>
                        <option value="Workshop" <?= $activityType === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                        <option value="Research Paper" <?= $activityType === 'Research Paper' ? 'selected' : '' ?>>Research
                            Paper</option>
                        <option value="Book Chapter" <?= $activityType === 'Book Chapter' ? 'selected' : '' ?>>Book Chapter
                        </option>
                        <option value="Research Project" <?= $activityType === 'Research Project' ? 'selected' : '' ?>
                            >Research Project</option>
                        <option value="Expert Talk" <?= $activityType === 'Expert Talk' ? 'selected' : '' ?>>Expert Talk
                        </option>
                        <option value="Interaction" <?= $activityType === 'Interaction' ? 'selected' : '' ?>>Interaction
                            with Outside World</option>
                        <option value="Consultancy" <?= $activityType === 'Consultancy' ? 'selected' : '' ?>>Consultancy
                            Project</option>
                        <option value="Grant" <?= $activityType === 'Grant' ? 'selected' : '' ?>>Grants Fetched</option>
                    </select>

                    <select name="semester" class="filter-select">
                        <option value="">Semester</option>
                        <option value="Jan-Jun" <?= $semester === 'Jan-Jun' ? 'selected' : '' ?>>Jan-Jun</option>
                        <option value="Jul-Dec" <?= $semester === 'Jul-Dec' ? 'selected' : '' ?>>Jul-Dec</option>
                    </select>

                    <input type="text" name="search_email" class="search-input"
                        placeholder="Search Faculty / Supervisor / Topic" value="<?= htmlspecialchars($searchEmail) ?>">

                    <button type="submit" class="btn-action btn-search">Search</button>
                    <a href="admin-dashboard.php" class="btn-action btn-reset">Reset</a>

                    <?php
                    $exportQuery = http_build_query([
                        'academic_year' => $academicYear,
                        'activity_type' => $activityType,
                        'semester' => $semester,
                        'search_email' => $searchEmail
                    ]);
                    ?>
                    <a href="export-activities-pdf.php<?= $exportQuery ? '?' . $exportQuery : '' ?>" target="_blank"
                        class="btn-action btn-pdf">&#128438; Download PDF</a>
                    <a href="export-all-activities.php<?= $exportQuery ? '?' . $exportQuery : '' ?>"
                        class="btn-action btn-excel">Download Excel</a>
                </form>

                <div class="activities-table-wrapper">
                    <table class="activities-table">
                        <thead>
                            <tr>
                                <th>Faculty (Supervisor) / Email</th>
                                <th>Academic Year</th>
                                <th>Semester</th>
                                <th>Activity</th>
                                <th>Nature</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Organization</th>
                                <th>Topic</th>
                                <th>Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($filteredRows)): ?>
                                <tr>
                                    <td colspan="10" style="text-align:center; padding: 24px; color: #94a3b8;">No activity
                                        records found matching filters.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($filteredRows as $r): ?>
                                    <tr>
                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($r['faculty_name'] ?: '—') ?>
                                            </strong><br>
                                            <span style="color:#64748b; font-size: 0.78rem;">
                                                <?= htmlspecialchars($r['faculty_email'] ?: '—') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($r['academic_year'] ?: '—') ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($r['semester'] ?: '—') ?>
                                        </td>
                                        <td><strong>
                                                <?= htmlspecialchars($r['activity_type']) ?>
                                            </strong></td>
                                        <td>
                                            <?= htmlspecialchars($r['nature']) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($r['from_date'] ?: '—') ?>
                                        </td>
                                        <td>
                                            <?= !empty($r['to_date']) ? htmlspecialchars($r['to_date']) : '—' ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($r['organization'] ?: '—') ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($r['topic']) ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($r['document_file'])): ?>
                                                <a href="<?= htmlspecialchars($r['doc_path']) ?>" target="_blank"
                                                    class="doc-link">View PDF</a>
                                            <?php else: ?>
                                                <span style="color:#94a3b8;">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

</body>

</html>