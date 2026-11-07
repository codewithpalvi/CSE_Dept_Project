<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

$currentPage = 'admin-records.php';
$conn = getDbConnection();

// Filters
$filterFaculty = trim($_GET['faculty_uid'] ?? '');
$filterActivity = trim($_GET['activity_type'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterYear = trim($_GET['academic_year'] ?? '');
$searchQuery = trim($_GET['search'] ?? '');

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
        $sem = 'Jul-Dec';
    } else {
        $acadYear = ($year - 1) . '-' . substr((string) $year, -2);
        $sem = 'Jan-Jun';
    }
    return ['year' => $acadYear, 'sem' => $sem];
}

$allRecords = [];

// ============================================================================
// 1. Faculty Profile -> Qualifications (Sidebar Order 1)
// ============================================================================
$q = "SELECT fq.id, fq.uid, CONCAT(COALESCE(fq.examination, 'Qualification'), ' - ', COALESCE(fq.specialization, '')) AS title, 
             fq.document_file, fq.graduation_year,
             fp.first_name, fp.last_name, fp.email 
      FROM faculty_qualifications fq 
      LEFT JOIN faculty_profiles fp ON fq.uid = fp.uid 
      WHERE fq.document_file IS NOT NULL AND fq.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $allRecords[] = [
            'sidebar_order' => 1,
            'id' => 'fq_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Faculty Profile (Qualification)',
            'title' => $r['title'] ?? 'Qualification Certificate',
            'academic_year' => !empty($r['graduation_year']) ? (string) $r['graduation_year'] : '—',
            'semester' => '—',
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/qualifications/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 2. Research Publications (Sidebar Order 2)
// ============================================================================
$q = "SELECT rp.id, rp.uid, rp.paper_title AS title, rp.document_file, rp.publication_year, rp.created_at, 
             fp.first_name, fp.last_name, fp.email, fp.employee_no 
      FROM research_publications rp 
      LEFT JOIN faculty_profiles fp ON rp.uid = fp.uid 
      WHERE rp.document_file IS NOT NULL AND rp.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $year = !empty($r['publication_year']) ? $r['publication_year'] . '-' . substr((string) (((int) $r['publication_year']) + 1), -2) : '—';
        $allRecords[] = [
            'sidebar_order' => 2,
            'id' => 'rp_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Research Publication',
            'title' => $r['title'] ?? 'Research Paper',
            'academic_year' => $year,
            'semester' => 'Jan-Jun',
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/research-publications/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 3. Expert Talk Delivered (Sidebar Order 3)
// ============================================================================
$q = "SELECT et.id, et.uid, et.topic AS title, et.document_file, et.talk_date,
             fp.first_name, fp.last_name, fp.email 
      FROM expert_talks et 
      LEFT JOIN faculty_profiles fp ON et.uid = fp.uid 
      WHERE et.document_file IS NOT NULL AND et.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta($r['talk_date']);
        $allRecords[] = [
            'sidebar_order' => 3,
            'id' => 'et_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Expert Talk Delivered',
            'title' => $r['title'] ?? 'Expert Talk',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/expert-talks/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 4. Sponsored Projects (Sidebar Order 4)
// ============================================================================
$q = "SELECT sp.id, sp.uid, sp.project_title AS title, sp.sanction_letter AS document_file, sp.year_sanction,
             fp.first_name, fp.last_name, fp.email 
      FROM sponsored_projects sp 
      LEFT JOIN faculty_profiles fp ON sp.uid = fp.uid 
      WHERE sp.sanction_letter IS NOT NULL AND sp.sanction_letter != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $y = (int) $r['year_sanction'];
        $allRecords[] = [
            'sidebar_order' => 4,
            'id' => 'sp_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Sponsored Projects',
            'title' => $r['title'] ?? 'Sponsored Project',
            'academic_year' => $y > 0 ? $y . '-' . substr((string) ($y + 1), -2) : '—',
            'semester' => 'Jan-Jun',
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/sponsored-projects/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 5. Patent & Innovation (Sidebar Order 5)
// ============================================================================
$q = "SELECT p.id, p.uid, p.title, p.document_file, p.year,
             fp.first_name, fp.last_name, fp.email 
      FROM patent_innovation p 
      LEFT JOIN faculty_profiles fp ON p.uid = fp.uid 
      WHERE p.document_file IS NOT NULL AND p.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $y = (int) $r['year'];
        $allRecords[] = [
            'sidebar_order' => 5,
            'id' => 'pat_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Patent & Innovation',
            'title' => $r['title'] ?? 'Patent',
            'academic_year' => $y > 0 ? $y . '-' . substr((string) ($y + 1), -2) : '—',
            'semester' => 'Jan-Jun',
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/patents/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 6. Consultancy / Testing Projects (Sidebar Order 6)
// ============================================================================
$q = "SELECT cp.id, cp.uid, cp.project_title AS title, cp.sanction_letter AS document_file, cp.commencement_year,
             fp.first_name, fp.last_name, fp.email 
      FROM consultancy_projects cp 
      LEFT JOIN faculty_profiles fp ON cp.uid = fp.uid 
      WHERE cp.sanction_letter IS NOT NULL AND cp.sanction_letter != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $y = (int) $r['commencement_year'];
        $allRecords[] = [
            'sidebar_order' => 6,
            'id' => 'cp_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Consultancy / Testing Projects',
            'title' => $r['title'] ?? 'Consultancy',
            'academic_year' => $y > 0 ? $y . '-' . substr((string) ($y + 1), -2) : '—',
            'semester' => 'Jan-Jun',
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/consultancy-projects/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 7. Award & Honors (Sidebar Order 7)
// ============================================================================
$q = "SELECT a.id, a.uid, a.award_name AS title, a.document_file, a.award_date, a.created_at,
             fp.first_name, fp.last_name, fp.email 
      FROM awards_honors a 
      LEFT JOIN faculty_profiles fp ON a.uid = fp.uid 
      WHERE a.document_file IS NOT NULL AND a.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta(!empty($r['award_date']) ? $r['award_date'] : $r['created_at']);
        $allRecords[] = [
            'sidebar_order' => 7,
            'id' => 'aw_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Award & Honors',
            'title' => $r['title'] ?? 'Award',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/awards/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 8. Book Published (Sidebar Order 8)
// ============================================================================
$q = "SELECT b.id, b.uid, b.book_title AS title, b.book_file AS document_file, b.published_year,
             fp.first_name, fp.last_name, fp.email 
      FROM book_published b 
      LEFT JOIN faculty_profiles fp ON b.uid = fp.uid 
      WHERE b.book_file IS NOT NULL AND b.book_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $y = (int) $r['published_year'];
        $allRecords[] = [
            'sidebar_order' => 8,
            'id' => 'bp_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Book Published',
            'title' => $r['title'] ?? 'Book',
            'academic_year' => $y > 0 ? $y . '-' . substr((string) ($y + 1), -2) : '—',
            'semester' => 'Jan-Jun',
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/books-published/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 9. Book Chapter (Sidebar Order 9)
// ============================================================================
$q = "SELECT bc.id, bc.uid, bc.chapter_title AS title, bc.chapter_file AS document_file, bc.created_at,
             fp.first_name, fp.last_name, fp.email 
      FROM book_chapters bc 
      LEFT JOIN faculty_profiles fp ON bc.uid = fp.uid 
      WHERE bc.chapter_file IS NOT NULL AND bc.chapter_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta($r['created_at']);
        $allRecords[] = [
            'sidebar_order' => 9,
            'id' => 'bc_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Book Chapter',
            'title' => $r['title'] ?? 'Book Chapter',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/book-chapters/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 10. Fellowship / Scholarship (Sidebar Order 10)
// ============================================================================
$q = "SELECT fs.id, fs.uid, fs.fellowship_for AS title, fs.type, fs.document_file, fs.start_date,
             fp.first_name, fp.last_name, fp.email 
      FROM fellowship_scholarship fs 
      LEFT JOIN faculty_profiles fp ON fs.uid = fp.uid 
      WHERE fs.document_file IS NOT NULL AND fs.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta($r['start_date']);
        $allRecords[] = [
            'sidebar_order' => 10,
            'id' => 'fs_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Fellowship / Scholarship',
            'title' => $r['title'] ?? 'Fellowship',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/fellowship-scholarship/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 11. Events Organized (Sidebar Order 11)
// ============================================================================
$q = "SELECT po.id, po.uid, po.program_title AS title, po.program_type, po.document_file, po.start_date,
             fp.first_name, fp.last_name, fp.email 
      FROM programs_organized po 
      LEFT JOIN faculty_profiles fp ON po.uid = fp.uid 
      WHERE po.document_file IS NOT NULL AND po.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta($r['start_date']);
        $allRecords[] = [
            'sidebar_order' => 11,
            'id' => 'po_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Events Organized',
            'title' => $r['title'] ?? 'Organized Program',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/programs-organized/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 12. Events Attended (Sidebar Order 12)
// ============================================================================
$q = "SELECT pa.id, pa.uid, pa.program_title AS title, pa.program_type, pa.document_file, pa.start_date,
             fp.first_name, fp.last_name, fp.email 
      FROM programs_attended pa 
      LEFT JOIN faculty_profiles fp ON pa.uid = fp.uid 
      WHERE pa.document_file IS NOT NULL AND pa.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta($r['start_date']);
        $allRecords[] = [
            'sidebar_order' => 12,
            'id' => 'pa_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Events Attended',
            'title' => $r['title'] ?? 'Attended Program',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/programs-attended/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 13. Research Projects (Sidebar Order 13)
// ============================================================================
$q = "SELECT rpj.id, rpj.uid, rpj.project_title AS title, rpj.project_file AS document_file, rpj.sanctioned_date,
             fp.first_name, fp.last_name, fp.email 
      FROM research_projects rpj 
      LEFT JOIN faculty_profiles fp ON rpj.uid = fp.uid 
      WHERE rpj.project_file IS NOT NULL AND rpj.project_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta($r['sanctioned_date']);
        $allRecords[] = [
            'sidebar_order' => 13,
            'id' => 'rpj_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Research Projects',
            'title' => $r['title'] ?? 'Research Project',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/research-projects/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 14. Grants Fetched (Sidebar Order 14)
// ============================================================================
$q = "SELECT gf.id, gf.uid, gf.event_name AS title, gf.document_file, gf.created_at,
             fp.first_name, fp.last_name, fp.email 
      FROM grants_fetched gf 
      LEFT JOIN faculty_profiles fp ON gf.uid = fp.uid 
      WHERE gf.document_file IS NOT NULL AND gf.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta($r['created_at']);
        $allRecords[] = [
            'sidebar_order' => 14,
            'id' => 'gf_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Grants Fetched',
            'title' => $r['title'] ?? 'Grant',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/grants-fetched/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 15. Interaction with Outside World (Sidebar Order 15)
// ============================================================================
$q = "SELECT iow.id, iow.uid, CONCAT(iow.interaction_type, ': ', iow.entity_name) AS title, iow.document_file, iow.year,
             fp.first_name, fp.last_name, fp.email 
      FROM interaction_outside_world iow 
      LEFT JOIN faculty_profiles fp ON iow.uid = fp.uid 
      WHERE iow.document_file IS NOT NULL AND iow.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $y = (int) $r['year'];
        $allRecords[] = [
            'sidebar_order' => 15,
            'id' => 'iow_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Interaction with Outside World',
            'title' => $r['title'] ?? 'Interaction',
            'academic_year' => $y > 0 ? $y . '-' . substr((string) ($y + 1), -2) : '—',
            'semester' => 'Jan-Jun',
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/interactions/' . $r['document_file']
        ];
    }
}

// ============================================================================
// 16. Professional Bodies (Sidebar Order 16)
// ============================================================================
$q = "SELECT pb.id, pb.uid, pb.org_name AS title, pb.document_file, pb.membership_date, pb.created_at,
             fp.first_name, fp.last_name, fp.email 
      FROM professional_bodies pb 
      LEFT JOIN faculty_profiles fp ON pb.uid = fp.uid 
      WHERE pb.document_file IS NOT NULL AND pb.document_file != ''";
if ($res = $conn->query($q)) {
    while ($r = $res->fetch_assoc()) {
        $meta = getAcademicMeta(!empty($r['membership_date']) ? $r['membership_date'] : $r['created_at']);
        $allRecords[] = [
            'sidebar_order' => 16,
            'id' => 'pb_' . $r['id'],
            'uid' => $r['uid'],
            'faculty_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $r['email'],
            'faculty_email' => $r['email'] ?? '—',
            'activity_type' => 'Professional Bodies',
            'title' => $r['title'] ?? 'Membership',
            'academic_year' => $meta['year'],
            'semester' => $meta['sem'],
            'file_name' => $r['document_file'],
            'rel_path' => 'uploads/professional-bodies/' . $r['document_file']
        ];
    }
}

// Fetch list of faculty members for filter dropdown
$facultyList = [];
$facRes = $conn->query("SELECT uid, first_name, last_name, email FROM faculty_profiles ORDER BY first_name ASC");
if ($facRes) {
    while ($f = $facRes->fetch_assoc()) {
        $facultyList[] = $f;
    }
}
$conn->close();

// Distinct years generator (2015-16 to 2035-36)
$singleYears = [];
for ($y = 2015; $y <= max((int) date('Y') + 5, 2035); $y++) {
    $singleYears[] = $y . '-' . str_pad((string) (($y + 1) % 100), 2, '0', STR_PAD_LEFT);
}
rsort($singleYears);

// Filter execution
$filteredRecords = array_filter($allRecords, function ($rec) use ($filterFaculty, $filterActivity, $filterSemester, $filterYear, $searchQuery) {
    if ($filterFaculty !== '' && $rec['uid'] !== $filterFaculty) {
        return false;
    }
    if ($filterActivity !== '' && $rec['activity_type'] !== $filterActivity) {
        return false;
    }
    if ($filterSemester !== '' && $rec['semester'] !== $filterSemester) {
        return false;
    }
    if ($filterYear !== '' && $rec['academic_year'] !== $filterYear) {
        return false;
    }
    if ($searchQuery !== '') {
        $needle = strtolower($searchQuery);
        $haystack = strtolower($rec['faculty_name'] . ' ' . $rec['faculty_email'] . ' ' . $rec['title'] . ' ' . $rec['activity_type']);
        if (strpos($haystack, $needle) === false) {
            return false;
        }
    }
    return true;
});

// Enforce sidebar sequence ordering
usort($filteredRecords, function ($a, $b) {
    if ($a['sidebar_order'] === $b['sidebar_order']) {
        return strcmp($a['faculty_name'], $b['faculty_name']);
    }
    return $a['sidebar_order'] <=> $b['sidebar_order'];
});

// Cache filtered records in session for instant bulk download
$_SESSION['filtered_records_for_download'] = array_values($filteredRecords);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Uploaded Document Records | CSE Admin</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-main-wrap {
            padding: 26px 34px;
            background: #f8fafc;
            min-height: calc(100vh - 72px);
        }

        .top-bar-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .top-bar-flex h1 {
            font-size: 1.35rem;
            color: #0f172a;
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
        }

        .records-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
        }

        .filter-grid {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .filter-select,
        .search-box {
            padding: 9px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.82rem;
            font-family: inherit;
            color: #334155;
            outline: none;
            background: #fff;
        }

        .search-box {
            min-width: 240px;
        }

        .btn-act {
            padding: 9px 18px;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }

        .btn-apply {
            background: #0284c7;
            color: #fff;
        }

        .btn-apply:hover {
            background: #0369a1;
        }

        .btn-reset {
            background: #fff;
            color: #475569;
            border-color: #cbd5e1;
        }

        .btn-reset:hover {
            background: #f1f5f9;
        }

        .btn-download-all {
            background: #16a34a;
            color: #fff;
            border-color: #16a34a;
            margin-left: auto;
        }

        .btn-download-all:hover {
            background: #15803d;
        }

        .btn-download-selected {
            background: #6366f1;
            color: #fff;
            border-color: #6366f1;
        }

        .btn-download-selected:hover {
            background: #4f46e5;
        }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-top: 14px;
        }

        table.rec-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            text-align: left;
        }

        table.rec-table thead tr {
            background: #f1f5f9;
            color: #1e293b;
        }

        table.rec-table th {
            padding: 11px 14px;
            font-weight: 600;
            border-bottom: 1.5px solid #cbd5e1;
            white-space: nowrap;
        }

        table.rec-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        table.rec-table tbody tr:hover {
            background: #f8fafc;
        }

        .pdf-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #fee2e2;
            color: #b91c1c;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.76rem;
            font-weight: 600;
            text-decoration: none;
        }

        .pdf-pill:hover {
            background: #fecaca;
            text-decoration: underline;
        }

        .tag-act {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.74rem;
            font-weight: 600;
            background: #e0f2fe;
            color: #0369a1;
        }

        .empty-box {
            text-align: center;
            padding: 40px 20px;
            color: #94a3b8;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>

    <?php include 'admin-topbar.php'; ?>

    <div class="dashboard-layout">
        <?php include 'admin-sidebar.php'; ?>

        <main class="admin-main-wrap" style="flex:1;">
            <div class="top-bar-flex">
                <div>
                    <h1>📁 All Uploaded Document Records</h1>
                    <p style="color:#64748b; font-size:0.84rem; margin-top:3px;">
                        Manage and download all PDFs uploaded across faculty profiles, research, awards, and events.
                    </p>
                </div>
                <div style="display:flex; gap:10px; align-items:center;">
                    <a href="download-records-zip.php?mode=all_filtered" class="btn-act btn-download-all">
                        📦 Download All Filtered PDFs (ZIP)
                    </a>
                </div>
            </div>

            <div class="records-card">
                <form method="GET" action="admin-records.php" class="filter-row">
                    <div class="filter-grid">
                        <select name="faculty_uid" class="filter-select">
                            <option value="">All Faculty Members</option>
                            <?php foreach ($facultyList as $fac): ?>
                                <?php $facName = trim(($fac['first_name'] ?? '') . ' ' . ($fac['last_name'] ?? '')) ?: $fac['email']; ?>
                                <option value="<?= htmlspecialchars($fac['uid']) ?>" <?= $filterFaculty === $fac['uid'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($facName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <!-- Activity Types strictly in sidebar sequence -->
                        <select name="activity_type" class="filter-select">
                            <option value="">All Activity Types</option>
                            <option value="Faculty Profile (Qualification)" <?= $filterActivity === 'Faculty Profile (Qualification)' ? 'selected' : '' ?>>1. Faculty
                                Profile (Qualifications)</option>
                            <option value="Research Publication" <?= $filterActivity === 'Research Publication' ? 'selected' : '' ?>>2. Research Publication</option>
                            <option value="Expert Talk Delivered" <?= $filterActivity === 'Expert Talk Delivered' ? 'selected' : '' ?>>3. Expert Talk Delivered</option>
                            <option value="Sponsored Projects" <?= $filterActivity === 'Sponsored Projects' ? 'selected' : '' ?>>4. Sponsored Projects</option>
                            <option value="Patent &amp; Innovation" <?= $filterActivity === 'Patent &amp; Innovation' ? 'selected' : '' ?>>5. Patent &amp; Innovation</option>
                            <option value="Consultancy / Testing Projects" <?= $filterActivity === 'Consultancy / Testing Projects' ? 'selected' : '' ?>>6.
                                Consultancy / Testing Projects</option>
                            <option value="Award &amp; Honors" <?= $filterActivity === 'Award &amp; Honors' ? 'selected' : '' ?>>7. Award &amp; Honors</option>
                            <option value="Book Published" <?= $filterActivity === 'Book Published' ? 'selected' : '' ?>>8.
                                Book Published</option>
                            <option value="Book Chapter" <?= $filterActivity === 'Book Chapter' ? 'selected' : '' ?>>9.
                                Book Chapter</option>
                            <option value="Fellowship / Scholarship" <?= $filterActivity === 'Fellowship / Scholarship' ? 'selected' : '' ?>>10. Fellowship / Scholarship</option>
                            <option value="Events Organized" <?= $filterActivity === 'Events Organized' ? 'selected' : '' ?>>11. Events Organized</option>
                            <option value="Events Attended" <?= $filterActivity === 'Events Attended' ? 'selected' : '' ?>>
                                12. Events Attended</option>
                            <option value="Research Projects" <?= $filterActivity === 'Research Projects' ? 'selected' : '' ?>>13. Research Projects</option>
                            <option value="Grants Fetched" <?= $filterActivity === 'Grants Fetched' ? 'selected' : '' ?>>
                                14. Grants Fetched</option>
                            <option value="Interaction with Outside World" <?= $filterActivity === 'Interaction with Outside World' ? 'selected' : '' ?>>15.
                                Interaction with Outside World</option>
                            <option value="Professional Bodies" <?= $filterActivity === 'Professional Bodies' ? 'selected' : '' ?>>16. Professional Bodies</option>
                        </select>

                        <select name="academic_year" class="filter-select">
                            <option value="">All Academic Years</option>
                            <?php foreach ($singleYears as $yr): ?>
                                <option value="<?= htmlspecialchars($yr) ?>" <?= $filterYear === $yr ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($yr) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="semester" class="filter-select">
                            <option value="">All Semesters</option>
                            <option value="Jan-Jun" <?= $filterSemester === 'Jan-Jun' ? 'selected' : '' ?>>Jan-Jun</option>
                            <option value="Jul-Dec" <?= $filterSemester === 'Jul-Dec' ? 'selected' : '' ?>>Jul-Dec</option>
                        </select>

                        <input type="text" name="search" class="search-box"
                            placeholder="Search title, faculty, or file..."
                            value="<?= htmlspecialchars($searchQuery) ?>">

                        <button type="submit" class="btn-act btn-apply">Apply Filters</button>
                        <a href="admin-records.php" class="btn-act btn-reset">Clear</a>
                    </div>
                </form>

                <form id="bulkDownloadForm" method="POST" action="download-records-zip.php">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
                        <div style="font-size:0.83rem; color:#475569; font-weight:600;">
                            Found
                            <?= count($filteredRecords) ?> document record(s)
                        </div>
                        <button type="submit" class="btn-act btn-download-selected" id="btnDownloadSelected"
                            style="display:none;">
                            📥 Download Selected (<span id="selectedCount">0</span>)
                        </button>
                    </div>

                    <div class="table-wrap">
                        <table class="rec-table">
                            <thead>
                                <tr>
                                    <th style="width: 38px; text-align:center;">
                                        <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll(this)">
                                    </th>
                                    <th>S.NO.</th>
                                    <th>Faculty Name</th>
                                    <th>Activity Type</th>
                                    <th>Topic / Title</th>
                                    <th>Year</th>
                                    <th>Semester</th>
                                    <th>Document PDF</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($filteredRecords)): ?>
                                    <tr>
                                        <td colspan="8" class="empty-box">No uploaded documents found matching your filter
                                            criteria.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php $sno = 1; ?>
                                    <?php foreach ($filteredRecords as $rec): ?>
                                        <tr>
                                            <td style="text-align:center;">
                                                <input type="checkbox" name="selected_files[]"
                                                    value="<?= htmlspecialchars($rec['rel_path'] . '|' . $rec['faculty_name'] . '|' . $rec['activity_type']) ?>"
                                                    class="file-chk" onchange="updateSelectedCounter()">
                                            </td>
                                            <td>
                                                <?= $sno++ ?>
                                            </td>
                                            <td>
                                                <strong>
                                                    <?= htmlspecialchars($rec['faculty_name']) ?>
                                                </strong>
                                                <div style="font-size:0.75rem; color:#64748b;">
                                                    <?= htmlspecialchars($rec['faculty_email']) ?>
                                                </div>
                                            </td>
                                            <td><span class="tag-act">
                                                    <?= htmlspecialchars($rec['activity_type']) ?>
                                                </span></td>
                                            <td style="max-width:320px; white-space:normal;">
                                                <?= htmlspecialchars($rec['title']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($rec['academic_year']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($rec['semester']) ?>
                                            </td>
                                            <td>
                                                <a href="/<?= htmlspecialchars($rec['rel_path']) ?>" target="_blank"
                                                    class="pdf-pill" title="Preview PDF">
                                                    📄 View PDF
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function toggleSelectAll(master) {
            const checkboxes = document.querySelectorAll('.file-chk');
            checkboxes.forEach(cb => cb.checked = master.checked);
            updateSelectedCounter();
        }

        function updateSelectedCounter() {
            const selected = document.querySelectorAll('.file-chk:checked').length;
            const btn = document.getElementById('btnDownloadSelected');
            const counter = document.getElementById('selectedCount');
            counter.textContent = selected;
            if (selected > 0) {
                btn.style.display = 'inline-flex';
            } else {
                btn.style.display = 'none';
            }
        }
    </script>
</body>

</html>