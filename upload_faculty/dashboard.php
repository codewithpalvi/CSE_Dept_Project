<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];

// Pull this person's role from MariaDB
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
$conn->close();

// Admins go to the admin dashboard; faculty members land directly on their profile
if ($role === 'admin') {
    header('Location: /admin/admin-dashboard.php');
} else {
    header('Location: faculty-profile.php');
}
exit;