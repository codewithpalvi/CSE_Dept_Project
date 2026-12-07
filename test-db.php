<?php
require_once 'config.php';

echo "<h2>Database Connectivity Test</h2>";

try {
    $conn = getDbConnection();
    echo "<p style='color:green;'>&#10003; Connected successfully to database '" . DB_NAME . "' on " . DB_HOST . ":" . DB_PORT . " as " . DB_USER . "</p>";

    // Try inserting a test row
    $stmt = $conn->prepare(
        'INSERT INTO users (uid, email, name) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE email = VALUES(email), name = VALUES(name)'
    );
    $uid = 'dbtest';
    $email = 'dbtest@gndec.ac.in';
    $name = 'DB Test Row';
    $stmt->bind_param('sss', $uid, $email, $name);

    if ($stmt->execute()) {
        echo "<p style='color:green;'>&#10003; Successfully inserted/updated a test row into 'users'</p>";
    } else {
        echo "<p style='color:red;'>&#10007; Insert failed: " . $stmt->error . "</p>";
    }
    $stmt->close();

    // Read it back
    $result = $conn->query("SELECT * FROM users WHERE uid = 'dbtest'");
    if ($result && $result->num_rows > 0) {
        echo "<p style='color:green;'>&#10003; Successfully read the row back:</p>";
        echo "<pre>" . print_r($result->fetch_assoc(), true) . "</pre>";
    } else {
        echo "<p style='color:red;'>&#10007; Could not read the row back</p>";
    }

    $conn->close();

} catch (Exception $e) {
    echo "<p style='color:red;'>&#10007; Connection failed: " . $e->getMessage() . "</p>";
}
