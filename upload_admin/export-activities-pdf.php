<?php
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
    if (!$ts)
        return ['year' => '—', 'sem' => '—'];

    $year = (int) date('Y', $ts);
    $month = (int) date('n', $ts);

    if ($month >= 7) {
        $acadYear = $year . '-' . substr((string) ($year + 1), -2);
        $sem = 'Odd';
    } else {
        $acadYear = ($year - 1) . '-' . substr((string) $year, -2);
        $sem = 'Even';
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
            'semester' => 'Even',
            'from_date' => $pubYear . '-01-01',
            'to_date' => '—',
            'organization' => $row['publisher'] ?? ($row['journal_title'] ?? '—'),
            'topic' => $row['paper_title'] ?? '—'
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
            'topic' => $row['chapter_title'] ?? '—'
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
            'topic' => $row['program_title'] ?? '—'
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
            'topic' => $row['program_title'] ?? '—'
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
            'topic' => $row['fellowship_for'] ?? '—'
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
            'topic' => $row['project_title'] ?? '—'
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
            'topic' => $row['topic'] ?? '—'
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
            'semester' => 'Even',
            'from_date' => $y . '-01-01',
            'to_date' => '—',
            'organization' => $row['entity_name'] ?? '—',
            'topic' => $row['interaction_type'] . ': ' . $row['entity_name']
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
            'semester' => 'Even',
            'from_date' => $y . '-01-01',
            'to_date' => !empty($row['completion_year']) ? $row['completion_year'] . '-12-31' : '—',
            'organization' => !empty($row['client']) ? $row['client'] : ($row['funding_agency'] ?? '—'),
            'topic' => $row['project_title'] . ' (₹' . number_format((float) ($row['amount'] ?? 0), 2) . ')'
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
            'topic' => $row['event_name'] . ' (' . $row['duration'] . ' days)'
        ];
    }
}

// 11. Faculty Workload
$qWorkload = "SELECT fw.*, u.email AS faculty_email, u.name AS faculty_name 
              FROM faculty_workload fw 
              LEFT JOIN users u ON fw.uid = u.uid COLLATE utf8mb4_unicode_ci";
if ($res = $conn->query($qWorkload)) {
    while ($row = $res->fetch_assoc()) {
        $semStr = trim($row['semester']);
        $semInt = (int) filter_var($semStr, FILTER_SANITIZE_NUMBER_INT);
        $semLabel = ($semInt > 0) ? (($semInt % 2 !== 0) ? 'Odd' : 'Even') : $semStr;

        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $row['faculty_name'] ?? '',
            'activity_type' => 'Workload',
            'nature' => 'Teaching (' . $row['hours_per_week'] . ' hrs/wk)',
            'academic_year' => $row['academic_year'] ?? '—',
            'semester' => $semLabel,
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '—',
            'organization' => 'Batch: ' . ($row['batch_section'] ?: '—'),
            'topic' => $row['course_code'] . ' - ' . $row['course_title'] . ' (Result: ' . ($row['result'] ?: '—') . ')'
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
        $meta = getAcademicMeta($row['created_at']);
        $semStr = trim($row['semester']);
        $semInt = (int) filter_var($semStr, FILTER_SANITIZE_NUMBER_INT);
        $semLabel = ($semInt > 0) ? (($semInt % 2 !== 0) ? 'Odd' : 'Even') : $semStr;

        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $facName,
            'activity_type' => 'B.Tech Project',
            'nature' => $row['project_type'] . ' Project',
            'academic_year' => !empty($row['academic_year']) ? $row['academic_year'] : $meta['year'],
            'semester' => $semLabel,
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '—',
            'organization' => 'Class: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Students: ' . $row['student_name'] . ')'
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
        $meta = getAcademicMeta($row['created_at']);
        $semStr = trim($row['semester']);
        $semInt = (int) filter_var($semStr, FILTER_SANITIZE_NUMBER_INT);
        $semLabel = ($semInt > 0) ? (($semInt % 2 !== 0) ? 'Odd' : 'Even') : $semStr;
        $resTitle = !empty($row['research_title']) ? $row['research_title'] : ($row['project_type'] ?? '—');
        $coSuper = !empty($row['co_supervisor']) ? ' | Co-supervisor: ' . $row['co_supervisor'] : '';

        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $facName,
            'activity_type' => 'M.Tech Project',
            'nature' => 'Guided',
            'academic_year' => !empty($row['academic_year']) ? $row['academic_year'] : $meta['year'],
            'semester' => $semLabel,
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '—',
            'organization' => 'Class: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Title: ' . $resTitle . ', Students: ' . $row['student_name'] . $coSuper . ')'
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
        $meta = getAcademicMeta($row['created_at']);
        $semStr = trim($row['semester']);
        $semInt = (int) filter_var($semStr, FILTER_SANITIZE_NUMBER_INT);
        $semLabel = ($semInt > 0) ? (($semInt % 2 !== 0) ? 'Odd' : 'Even') : $semStr;
        $resTitle = !empty($row['research_title']) ? $row['research_title'] : ($row['project_type'] ?? '—');
        $univ = !empty($row['university']) ? ' | Univ: ' . $row['university'] : '';
        $coSuper = !empty($row['co_supervisor']) ? ' | Co-supervisor: ' . $row['co_supervisor'] : '';

        $allActivities[] = [
            'faculty_email' => $row['faculty_email'] ?? '',
            'faculty_name' => $facName,
            'activity_type' => 'Ph.D Project',
            'nature' => 'Guidance',
            'academic_year' => !empty($row['academic_year']) ? $row['academic_year'] : $meta['year'],
            'semester' => $semLabel,
            'from_date' => date('Y-m-d', strtotime($row['created_at'])),
            'to_date' => '—',
            'organization' => 'Batch: ' . ($row['class_section'] ?: '—'),
            'topic' => $row['project_name'] . ' (Supervisor: ' . $facName . ', Title: ' . $resTitle . ', Scholars: ' . $row['student_name'] . $univ . $coSuper . ')'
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
            'semester' => 'Even',
            'from_date' => $pYear . '-01-01',
            'to_date' => '—',
            'organization' => !empty($row['patent_no']) ? 'Patent No: ' . $row['patent_no'] : '—',
            'topic' => $row['title'] ?? '—'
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
            'semester' => 'Even',
            'from_date' => $sYear . '-01-01',
            'to_date' => '—',
            'organization' => !empty($row['sponsoring_org']) ? $row['sponsoring_org'] : ($row['collaborating_org'] ?? '—'),
            'topic' => $row['project_title'] . ' (₹' . number_format((float) ($row['amount'] ?? 0), 2) . ', PI: ' . ($row['principal_investigator'] ?? '—') . ')'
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
            'topic' => $row['award_name'] . (!empty($row['description']) ? ' (' . $row['description'] . ')' : '')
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
            'semester' => 'Even',
            'from_date' => $bYear . '-01-01',
            'to_date' => '—',
            'organization' => $row['publisher'] ?? '—',
            'topic' => $row['book_title'] . (!empty($row['isbn']) ? ' (ISBN: ' . $row['isbn'] . ')' : '')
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
            'topic' => 'Membership No: ' . (!empty($row['membership_no']) ? $row['membership_no'] : '—') . ' (' . ($row['org_name'] ?? '—') . ')'
        ];
    }
}

$conn->close();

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
    if ($semester !== '' && $item['semester'] !== $semester) {
        return false;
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Faculty_Activities_Report</title>
    <!-- html2pdf.js bundle -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 12px;
            font-size: 10px;
            background: #ffffff;
        }

        #reportContainer {
            width: 100%;
            max-width: 1060px;
            margin: 0 auto;
            background: #ffffff;
        }

        .report-header {
            border-bottom: 2.5px solid #132a4c;
            padding-bottom: 8px;
            margin-bottom: 10px;
            text-align: center;
        }

        .report-header h1 {
            font-size: 15px;
            color: #132a4c;
            margin: 0 0 3px;
            text-transform: uppercase;
            font-weight: 700;
        }

        .report-header p {
            margin: 0;
            font-size: 11px;
            color: #475569;
            font-weight: 600;
        }

        .filter-meta-bar {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 9.5px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        table.activities-report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 9px;
        }

        table.activities-report-table th,
        table.activities-report-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: top;
        }

        table.activities-report-table th {
            background-color: #132a4c;
            color: #ffffff;
            font-weight: 700;
            text-align: left;
        }

        table.activities-report-table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        table.activities-report-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .no-data {
            text-align: center;
            padding: 24px;
            color: #94a3b8;
            font-style: italic;
        }

        .download-notice {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #132a4c;
            color: #ffffff;
            padding: 10px 24px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
            z-index: 9999;
        }
    </style>
</head>

<body>

    <div class="download-notice" id="downloadNotice">
        Generating PDF, please wait...
    </div>

    <div id="reportContainer">
        <div class="report-header">
            <h1>Guru Nanak Dev Engineering College, Ludhiana</h1>
            <p>Department of Computer Science &amp; Engineering &mdash; Faculty Activities Report</p>
        </div>

        <div class="filter-meta-bar">
            <span><strong>Academic Year:</strong>
                <?= $academicYear ? htmlspecialchars($academicYear) : 'All' ?>
            </span>
            <span><strong>Activity Type:</strong>
                <?= $activityType ? htmlspecialchars($activityType) : 'All' ?>
            </span>
            <span><strong>Semester:</strong>
                <?= $semester ? htmlspecialchars($semester) : 'All' ?>
            </span>
            <span><strong>Filter Query:</strong>
                <?= $searchEmail ? htmlspecialchars($searchEmail) : 'None' ?>
            </span>
            <span><strong>Total Records:</strong>
                <?= count($filteredRows) ?>
            </span>
        </div>

        <table class="activities-report-table">
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 17%;">Faculty (Supervisor) / Email</th>
                    <th style="width: 8%;">Acad Year</th>
                    <th style="width: 6%;">Sem</th>
                    <th style="width: 13%;">Activity</th>
                    <th style="width: 10%;">Nature</th>
                    <th style="width: 8%;">From</th>
                    <th style="width: 8%;">To</th>
                    <th style="width: 13%;">Organization / Venue</th>
                    <th style="width: 13%;">Topic / Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredRows)): ?>
                    <tr>
                        <td colspan="10" class="no-data">No records match the specified search parameters.</td>
                    </tr>
                <?php else: ?>
                    <?php $i = 1;
                    foreach ($filteredRows as $row): ?>
                        <tr>
                            <td>
                                <?= $i++ ?>
                            </td>
                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['faculty_name'] ?: '—') ?>
                                </strong><br>
                                <span style="color:#64748b; font-size: 8.5px;">
                                    <?= htmlspecialchars($row['faculty_email']) ?>
                                </span>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['academic_year']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['semester']) ?>
                            </td>
                            <td><strong>
                                    <?= htmlspecialchars($row['activity_type']) ?>
                                </strong></td>
                            <td>
                                <?= htmlspecialchars($row['nature']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['from_date']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['to_date']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['organization']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['topic']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', function () {
            const element = document.getElementById('reportContainer');
            const notice = document.getElementById('downloadNotice');

            const opt = {
                margin: [8, 8, 8, 8],
                filename: 'Faculty_Activities_Report_<?= date('Y-m-d') ?>.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
            html2canvas: {
                scale: 2,
                    useCORS: true,
                        letterRendering: true,
                            scrollY: 0
            },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' },
            pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
        };

        html2pdf().set(opt).from(element).save().then(function () {
            if (notice) notice.innerText = 'Download Complete!';
            setTimeout(function () {
                window.close();
            }, 750);
        }).catch(function (err) {
            if (notice) notice.innerText = 'Error generating PDF. Please try again.';
        });
        });
    </script>
</body>

</html>