<?php
// api/get_patents.php
session_start();

header("Content-Type: application/json; charset=UTF-8");

// 1. Session / Authentication check (OpenLDAP session)
// Adjust 'user_id' or 'username' to match whatever your LDAP login stores in $_SESSION
if (!isset($_SESSION['username']) && !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized. Please log in through LDAP."
    ]);
    exit;
}

// 2. Database credentials (or replace with: require_once '../db.php';)
$host = 'localhost';
$db = 'gndec_portal';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // 3. Query Logic: fetch specific faculty or all patents
    if (!empty($_GET['faculty_name'])) {
        $stmt = $pdo->prepare("SELECT id, faculty_name, faculty_uid, title, patent_no, year, status, proof_url, submitted_on 
                               FROM faculty_patents 
                               WHERE faculty_name = ? 
                               ORDER BY year DESC, id DESC");
        $stmt->execute([$_GET['faculty_name']]);
    } else {
        $stmt = $pdo->query("SELECT id, faculty_name, faculty_uid, title, patent_no, year, status, proof_url, submitted_on 
                             FROM faculty_patents 
                             ORDER BY year DESC, id DESC");
    }

    $patents = $stmt->fetchAll();

    echo json_encode([
        "status" => "success",
        "count" => count($patents),
        "data" => $patents
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
}