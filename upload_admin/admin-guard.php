<?php
// Include this at the top of any admin-only page, right after session_start()
// and require_once 'config.php'. Redirects non-admins back to the dashboard.

if (empty($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

$adminConn = getDbConnection();
$adminStmt = $adminConn->prepare('SELECT role FROM users WHERE uid = ?');
$adminStmt->bind_param('s', $_SESSION['user']['uid']);
$adminStmt->execute();
$adminResult = $adminStmt->get_result();
$adminRole = 'faculty';
if ($adminRow = $adminResult->fetch_assoc()) {
    $adminRole = $adminRow['role'];
}
$adminStmt->close();
$adminConn->close();

if ($adminRole !== 'admin') {
    header('Location: /dashboard.php');
    exit;
}