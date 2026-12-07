<?php
// ---------------------------------------------------------------
// OpenLDAP connection settings
// Matched to osixia/openldap in docker-compose.yml
// ---------------------------------------------------------------

define('LDAP_URI', 'ldap://' . (getenv('LDAP_HOST') ?: 'ldap') . ':389');
define('LDAP_BASE_DN', 'dc=gndec,dc=ac,dc=in');
define('LDAP_USER_DN_TEMPLATE', 'uid=%s,ou=people,dc=gndec,dc=ac,dc=in');

// Admin bind credentials matched to docker-compose.yml
define('LDAP_ADMIN_DN', 'cn=admin,dc=gndec,dc=ac,dc=in');
define('LDAP_ADMIN_PASS', 'adminpassword');

// ---------------------------------------------------------------
// MariaDB connection settings
// Reads dynamically from Docker Compose environment variables
// ---------------------------------------------------------------

define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_PORT', 3306);
define('DB_NAME', getenv('DB_NAME') ?: 'gndec_portal');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASSWORD') ?: 'rootpassword');

function getDbConnection(): mysqli
{
    // Use TCP/IP host name 'db' instead of localhost socket
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if ($conn->connect_error) {
        die('Database connection failed: ' . $conn->connect_error);
    }
    return $conn;
}