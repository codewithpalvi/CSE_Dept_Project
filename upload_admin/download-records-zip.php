<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin-guard.php';

if (!extension_loaded('zip')) {
    die('PHP ZipArchive extension is not enabled on this server.');
}

$filesToZip = [];

// Mode 1: Selected checkboxes via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['selected_files'])) {
    foreach ($_POST['selected_files'] as $entry) {
        $parts = explode('|', $entry);
        $relPath = $parts[0] ?? '';
        $facultyName = $parts[1] ?? 'Faculty';
        $activity = $parts[2] ?? 'Activity';

        if ($relPath) {
            $filesToZip[] = [
                'rel_path' => $relPath,
                'faculty' => preg_replace('/[^A-Za-z0-9_\-]/', '_', $facultyName),
                'activity' => preg_replace('/[^A-Za-z0-9_\-]/', '_', $activity)
            ];
        }
    }
}
// Mode 2: Bulk download of all filtered records from session
elseif (isset($_GET['mode']) && $_GET['mode'] === 'all_filtered' && !empty($_SESSION['filtered_records_for_download'])) {
    foreach ($_SESSION['filtered_records_for_download'] as $rec) {
        if (!empty($rec['rel_path'])) {
            $filesToZip[] = [
                'rel_path' => $rec['rel_path'],
                'faculty' => preg_replace('/[^A-Za-z0-9_\-]/', '_', $rec['faculty_name']),
                'activity' => preg_replace('/[^A-Za-z0-9_\-]/', '_', $rec['activity_type'])
            ];
        }
    }
}

if (empty($filesToZip)) {
    die('No files were selected or available for download.');
}

$zip = new ZipArchive();
$tempZipPath = tempnam(sys_get_temp_dir(), 'records_zip_');

if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die('Cannot create temporary zip archive.');
}

$addedCount = 0;
$baseDir = dirname(__DIR__); // Root folder where uploads directory resides

foreach ($filesToZip as $item) {
    $fullPath = $baseDir . '/' . ltrim($item['rel_path'], '/');
    if (file_exists($fullPath) && is_file($fullPath)) {
        $originalName = basename($fullPath);
        // Clean folder structure inside ZIP: FacultyName/Activity_OriginalFileName.pdf
        $zipEntryName = $item['faculty'] . '/' . $item['activity'] . '_' . $originalName;
        $zip->addFile($fullPath, $zipEntryName);
        $addedCount++;
    }
}

$zip->close();

if ($addedCount === 0) {
    if (file_exists($tempZipPath)) {
        unlink($tempZipPath);
    }
    die('None of the selected files exist on the server filesystem.');
}

$downloadName = 'faculty_uploaded_records_' . date('Y-m-d_His') . '.zip';

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($tempZipPath));
header('Pragma: no-cache');
header('Expires: 0');

readfile($tempZipPath);
unlink($tempZipPath);
exit;