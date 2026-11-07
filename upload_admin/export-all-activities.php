<?php
if (ob_get_level()) {
    ob_end_clean();
}
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$academicYear = trim($_GET['academic_year'] ?? '');
$activityType = trim($_GET['activity_type'] ?? '');
$semester = trim($_GET['semester'] ?? '');
$searchEmail = trim($_GET['search_email'] ?? '');

$conn = getDbConnection();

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

$allActivities = [];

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
            'to_date' => '—',
            'organization' => $row['publisher'] ?? ($row['journal_title'] ?? '—'),
            'topic' => $row['paper_title'] ?? '—',
            'document_file' => !empty($row['document_file']) ? 'uploads/research-publications/' . $row['document_file'] : 'None'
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
            'to_date' => '—',
            'organization' => $row['book_title'] ?? '—',
            'topic' => $row['chapter_title'] ?? '—',
            'document_file' => !empty($row['chapter_file']) ? 'uploads/book-chapters/' . $row['chapter_file'] : 'None'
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
            'from_date' => $row['start_date'] ?? '—',
            'to_date' => !empty($row['end_date']) ? $row['end_date'] : '—',
            'organization' => $row['event_organizer'] ?? '—',
            'topic' => $row['program_title'] ?? '—',
            'document_file' => !empty($row['document_file']) ? 'uploads/programs-organized/' . $row['document_file'] : 'None'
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
            'from_date' => $row['start_date'] ?? '—',
            'to_date' => !empty($row['end_date']) ? $row['end_date'] : '—',
            'organization' => $row['event_organizer'] ?? '—',
            'topic' => $row['program_title'] ?? '—',
            'document_file' => !empty($row['document_file']) ? 'uploads/programs-attended/' . $row['document_file'] : 'None'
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
            'from_date' => $row['start_date'] ?? '—',
            'to_date' => !empty($row['end_date']) ? $row['end_date'] : '—',
            'organization' => $row['awarded_by'] ?? '—',
            'topic' => $row['fellowship_for'] ?? '—',
            'document_file' => !empty($row['document_file']) ? 'uploads/fellowship-scholarship/' . $row['document_file'] : 'None'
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
            'from_date' => $row['sanctioned_date'] ?? '—',
            'to_date' => '—',
            'organization' => $row['funding_agency'] ?? '—',
            'topic' => $row['project_title'] ?? '—',
            'document_file' => !empty($row['project_file']) ? 'uploads/research-projects/' . $row['project_file'] : 'None'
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
            'from_date' => $row['talk_date'] ?? '—',
            'to_date' => '—',
            'organization' => $row['organization'] ?? '—',
            'topic' => $row['topic'] ?? '—',
            'document_file' => !empty($row['document_file']) ? 'uploads/expert-talks/' . $row['document_file'] : 'None'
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
            'to_date' => '—',
            'organization' => $row['entity_name'] ?? '—',
            'topic' => $row['interaction_type'] . ': ' . $row['entity_name'],
            'document_file' => !empty($row['document_file']) ? 'uploads/interactions/' . $row['document_file'] : 'None'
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
            'to_date' => !empty($row['completion_year']) ? $row['completion_year'] . '-12-31' : '—',
            'organization' => !empty($row['client']) ? $row['client'] : ($row['funding_agency'] ?? '—'),
            'topic' => $row['project_title'] . ' (₹' . number_format((float) ($row['amount'] ?? 0), 2) . ')',
            'document_file' => !empty($row['sanction_letter']) ? 'uploads/consultancy-projects/' . $row['sanction_letter'] : 'None'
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
            'to_date' => '—',
            'organization' => $row['funding_agency'] ?? '—',
            'topic' => $row['event_name'] . ' (' . $row['duration'] . ' days)',
            'document_file' => !empty($row['document_file']) ? 'uploads/grants-fetched/' . $row['document_file'] : 'None'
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
            'to_date' => '—',
            'organization' => 'Batch: ' . ($c1Batch ?: '—'),
            'topic' => !empty($courseEntries) ? implode(' | ', $courseEntries) : 'No course details recorded',
            'document_file' => 'None'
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
            'to_date' => '—',
            'organization' => 'Class: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Students: ' . $row['student_name'] . ')',
            'document_file' => 'None'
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
            'to_date' => '—',
            'organization' => 'Class: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Title: ' . $resTitle . ', Students: ' . $row['student_name'] . $coSuper . ')',
            'document_file' => 'None'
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
            'to_date' => '—',
            'organization' => 'Batch: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Title: ' . $resTitle . ', Scholars: ' . $row['student_name'] . $univ . $coSuper . ')',
            'document_file' => 'None'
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
            'to_date' => '—',
            'organization' => !empty($row['patent_no']) ? 'Patent No: ' . $row['patent_no'] : '—',
            'topic' => $row['title'] ?? '—',
            'document_file' => !empty($row['document_file']) ? 'uploads/patents/' . $row['document_file'] : 'None'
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
            'to_date' => '—',
            'organization' => !empty($row['sponsoring_org']) ? $row['sponsoring_org'] : ($row['collaborating_org'] ?? '—'),
            'topic' => $row['project_title'] . ' (₹' . number_format((float) ($row['amount'] ?? 0), 2) . ', PI: ' . ($row['principal_investigator'] ?? '—') . ')',
            'document_file' => !empty($row['sanction_letter']) ? 'uploads/sponsored-projects/' . $row['sanction_letter'] : 'None'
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
            'to_date' => '—',
            'organization' => $row['awarding_agency'] ?? '—',
            'topic' => $row['award_name'] . (!empty($row['description']) ? ' (' . $row['description'] . ')' : ''),
            'document_file' => !empty($row['document_file']) ? 'uploads/awards/' . $row['document_file'] : 'None'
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
            'to_date' => '—',
            'organization' => $row['publisher'] ?? '—',
            'topic' => $row['book_title'] . (!empty($row['isbn']) ? ' (ISBN: ' . $row['isbn'] . ')' : ''),
            'document_file' => !empty($row['book_file']) ? 'uploads/books-published/' . $row['book_file'] : 'None'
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
            'to_date' => '—',
            'organization' => $row['org_name'] ?? '—',
            'topic' => 'Membership No: ' . (!empty($row['membership_no']) ? $row['membership_no'] : '—') . ' (' . ($row['org_name'] ?? '—') . ')',
            'document_file' => !empty($row['document_file']) ? 'uploads/professional-bodies/' . $row['document_file'] : 'None'
        ];
    }
}

$conn->close();

// Robust normalized filter matching
$filteredRows = array_filter($allActivities, function ($item) use ($academicYear, $activityType, $semester, $searchEmail) {
    if ($academicYear !== '' && $item['academic_year'] !== $academicYear) {
        return false;
    }
    if ($activityType !== '') {
        $target = strtolower(trim($activityType));
        $current = strtolower(trim($item['activity_type']));
        if ($target !== $current && stripos($current, $target) === false && stripos($target, $current) === false) {
            return false;
        }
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

$filename = 'faculty_activities_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'S.NO.',
    'Faculty / Supervisor Name',
    'Faculty Email',
    'Academic Year',
    'Semester',
    'Activity',
    'Nature',
    'From',
    'To',
    'Organization / Agency',
    'Topic / Title',
    'Document File'
]);

if (!empty($filteredRows)) {
    $sno = 1;
    foreach ($filteredRows as $r) {
        fputcsv($output, [
            $sno++,
            $r['faculty_name'],
            $r['faculty_email'],
            $r['academic_year'],
            $r['semester'],
            $r['activity_type'],
            $r['nature'],
            $r['from_date'],
            $r['to_date'],
            $r['organization'],
            $r['topic'],
            $r['document_file']
        ]);
    }
} else {
    fputcsv($output, ['No records found matching filters']);
}

fclose($output);
exit;