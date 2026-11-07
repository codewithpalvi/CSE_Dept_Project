<?php
session_start();
require_once 'config.php';

// If a remember-me cookie exists, delete its matching token from the DB
// too, not just the session, so this device is fully signed out.
if (!empty($_COOKIE['remember_me'])) {
    [$selector] = explode(':', $_COOKIE['remember_me'], 2);
    if ($selector) {
        $conn = getDbConnection();
        $stmt = $conn->prepare('DELETE FROM remember_tokens WHERE selector = ?');
        $stmt->bind_param('s', $selector);
        $stmt->execute();
        $stmt->close();
        $conn->close();
    }
    setcookie('remember_me', '', time() - 3600, '/');
}

$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;