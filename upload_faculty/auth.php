<?php

// Start output buffering before loading any other files.
ob_start();

// Start the session before processing the login.
if (session_status() !== PHP_SESSION_ACTIVE) {
    if (!session_start()) {
        error_log('GNDEC LOGIN: Unable to start session.');
        http_response_code(500);
        exit('Unable to start your session. Please try again.');
    }
}

require_once __DIR__ . '/config.php';


/**
 * Redirect to login with an error message.
 */
function redirectWithError(string $message): void
{
    $_SESSION['login_error'] = $message;

    header('Location: index.php');
    exit;
}


/**
 * Connect to LDAP and bind as the user.
 * If the LDAP server is not reachable (e.g. still starting after a laptop
 * restart), retry a few times before giving up.
 *
 * Returns the bound connection, or null on failure.
 * $errno / $error are filled with the last LDAP error.
 */
function ldapConnectAndBind(
    string $dn,
    string $password,
    int &$errno,
    string &$error
) {
    $maxAttempts = 5;   // total tries
    $waitSeconds = 3;   // wait between tries

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {

        $conn = @ldap_connect(LDAP_URI);

        if (!$conn) {
            $errno = -1;
            $error = 'Could not initialize LDAP connection';
            sleep($waitSeconds);
            continue;
        }

        ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

        if (defined('LDAP_OPT_NETWORK_TIMEOUT')) {
            ldap_set_option($conn, LDAP_OPT_NETWORK_TIMEOUT, 5);
        }

        if (@ldap_bind($conn, $dn, $password)) {
            return $conn;
        }

        $errno = ldap_errno($conn);
        $error = ldap_error($conn);
        @ldap_unbind($conn);

        error_log(
            '[GNDEC LOGIN] LDAP attempt ' . $attempt . '/' . $maxAttempts
            . ' failed; errno=' . $errno . '; error=' . $error
        );

        // -1 / 81 = cannot contact server -> retry.
        // Anything else (49 invalid credentials, 32 no such object) -> stop.
        if (!in_array($errno, [-1, 81], true)) {
            break;
        }

        if ($attempt < $maxAttempts) {
            sleep($waitSeconds);
        }
    }

    return null;
}


/**
 * Rename uid in every table that has a `uid` column.
 * Picks up newly created tables automatically.
 */
function renameUidEverywhere(mysqli $conn, string $oldUid, string $newUid): void
{
    $res = $conn->query(
        "SELECT c.TABLE_NAME AS tbl
         FROM information_schema.COLUMNS c
         JOIN information_schema.TABLES t
           ON t.TABLE_SCHEMA = c.TABLE_SCHEMA
          AND t.TABLE_NAME = c.TABLE_NAME
         WHERE c.TABLE_SCHEMA = DATABASE()
           AND c.COLUMN_NAME = 'uid'
           AND t.TABLE_TYPE = 'BASE TABLE'"
    );

    $tables = [];
    while ($r = $res->fetch_assoc()) {
        $tables[] = $r['tbl'];
    }

    foreach ($tables as $table) {
        $stmt = $conn->prepare("UPDATE `{$table}` SET uid = ? WHERE uid = ?");
        $stmt->bind_param('ss', $newUid, $oldUid);
        $stmt->execute();
        $stmt->close();
    }

    error_log("[GNDEC LOGIN] UID renamed {$oldUid} -> {$newUid}");
}


/**
 * Synchronize the authenticated LDAP user with MariaDB.
 * Matches by LDAP uidNumber, so a renamed uid keeps all its data.
 * Existing database roles are preserved.
 */
function syncUserToDatabase(
    string $uid,
    string $email,
    string $name,
    ?int $uidNumber = null
): void {

    $conn = getDbConnection();

    try {

        $conn->begin_transaction();

        // Already in DB under an OLD uid? Rename everywhere first.
        if ($uidNumber !== null) {

            $stmt = $conn->prepare(
                'SELECT uid FROM users WHERE uid_number = ? LIMIT 1'
            );

            $stmt->bind_param('i', $uidNumber);
            $stmt->execute();

            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row && $row['uid'] !== $uid) {
                renameUidEverywhere($conn, $row['uid'], $uid);
            }
        }


        $stmt = $conn->prepare(
            'INSERT INTO users (uid, uid_number, email, name)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                 uid_number = COALESCE(VALUES(uid_number), uid_number),
                 email = VALUES(email),
                 name = VALUES(name)'
        );

        $stmt->bind_param('siss', $uid, $uidNumber, $email, $name);
        $stmt->execute();
        $stmt->close();


        // Record successful login.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $status = 'success';

        $logStmt = $conn->prepare(
            'INSERT INTO login_logs (uid, ip_address, status)
             VALUES (?, ?, ?)'
        );

        $logStmt->bind_param('sss', $uid, $ip, $status);
        $logStmt->execute();
        $logStmt->close();

        $conn->commit();

    } catch (Throwable $e) {

        $conn->rollback();
        throw $e;

    } finally {
        $conn->close();
    }
}


/**
 * Create a Remember Me token.
 */
function createRememberToken(string $uid): void
{
    $conn = getDbConnection();

    try {

        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));

        $hashedValidator = hash('sha256', $validator);

        $expiresAt = date(
            'Y-m-d H:i:s',
            time() + (60 * 60 * 24 * 30)
        );

        $stmt = $conn->prepare(
            'INSERT INTO remember_tokens
             (uid, selector, token_hash, expires_at)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->bind_param(
            'ssss',
            $uid,
            $selector,
            $hashedValidator,
            $expiresAt
        );

        $stmt->execute();
        $stmt->close();

    } finally {
        $conn->close();
    }

    setcookie(
        'remember_me',
        $selector . ':' . $validator,
        [
            'expires' => time() + (60 * 60 * 24 * 30),
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS'])
                && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]
    );
}


/**
 * Redirect according to the user's existing database role.
 */
function redirectByRole(string $uid): void
{
    $conn = getDbConnection();

    try {

        $stmt = $conn->prepare(
            'SELECT role FROM users WHERE uid = ? LIMIT 1'
        );

        $stmt->bind_param('s', $uid);
        $stmt->execute();

        $result = $stmt->get_result();

        $role = 'faculty';

        if ($row = $result->fetch_assoc()) {
            $role = $row['role'];
        }

        $stmt->close();

    } finally {
        $conn->close();
    }

    if ($role === 'admin') {
        header('Location: /admin/admin-dashboard.php');
    } else {
        header('Location: dashboard.php');
    }

    exit;
}


/**
 * Accept POST requests only.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: index.php');
    exit;
}


/**
 * Read login form data.
 */
$uid = trim($_POST['uid'] ?? '');
$password = $_POST['password'] ?? '';


if ($uid === '' || $password === '') {
    redirectWithError('Please enter both UID and password.');
}


/**
 * Validate UID.
 */
if (!preg_match('/^[a-zA-Z0-9._-]+$/', $uid)) {
    redirectWithError('Please enter a valid UID.');
}


/**
 * Check LDAP extension.
 */
if (!extension_loaded('ldap')) {

    error_log('GNDEC LOGIN: PHP LDAP extension is not enabled.');

    redirectWithError(
        'Authentication service is temporarily unavailable.'
    );
}


/**
 * Construct the faculty user's DN.
 */
$userDn = sprintf(
    LDAP_USER_DN_TEMPLATE,
    ldap_escape($uid, '', LDAP_ESCAPE_DN)
);


/**
 * Authenticate against LDAP (with retry if the server is still starting).
 */
$ldapErrorNumber = 0;
$ldapErrorMessage = '';

$ldapConn = ldapConnectAndBind(
    $userDn,
    $password,
    $ldapErrorNumber,
    $ldapErrorMessage
);


if (!$ldapConn) {

    error_log(
        '[GNDEC LOGIN] LDAP login failed for UID '
        . $uid
        . '; errno=' . $ldapErrorNumber
        . '; error=' . $ldapErrorMessage
        . '; dn=' . $userDn
        . '; uri=' . LDAP_URI
    );

    // Server not reachable: do NOT blame the password.
    if (in_array($ldapErrorNumber, [-1, 81], true)) {
        redirectWithError(
            'Authentication server is not ready yet. Please wait a minute and try again.'
        );
    }

    // 49 = wrong password, 32 = user not found. Same message for both.
    redirectWithError('Invalid UID or password.');
}


/**
 * Retrieve LDAP user attributes.
 */
$entries = @ldap_read(
    $ldapConn,
    $userDn,
    '(objectClass=*)',
    ['uid', 'cn', 'mail', 'uidNumber']
);


if (!$entries) {

    $ldapErrorMessage = ldap_error($ldapConn);

    error_log(
        '[GNDEC LOGIN] LDAP attribute lookup failed for UID '
        . $uid
        . '; error=' . $ldapErrorMessage
    );

    ldap_unbind($ldapConn);

    redirectWithError(
        'Unable to retrieve your account details. Please contact the administrator.'
    );
}


/**
 * Extract LDAP information.
 */
$info = ldap_get_entries($ldapConn, $entries);

if (
    !isset($info['count']) ||
    $info['count'] < 1 ||
    empty($info[0]['uid'][0]) ||
    strcasecmp($info[0]['uid'][0], $uid) !== 0
) {

    ldap_unbind($ldapConn);

    redirectWithError(
        'Unable to verify your LDAP account. Please contact the administrator.'
    );
}


$displayName = !empty($info[0]['cn'][0])
    ? trim($info[0]['cn'][0])
    : $uid;

$email = !empty($info[0]['mail'][0])
    ? trim($info[0]['mail'][0])
    : '';

// Permanent LDAP number: never changes even if uid / name is renamed.
$uidNumber = isset($info[0]['uidnumber'][0])
    ? (int) $info[0]['uidnumber'][0]
    : null;

ldap_unbind($ldapConn);


/**
 * Validate email before MariaDB synchronization.
 */
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    redirectWithError(
        'Your LDAP account does not have a valid email address. Please contact the administrator.'
    );
}


/**
 * Synchronize user information with MariaDB.
 */
try {

    syncUserToDatabase(
        $uid,
        $email,
        $displayName,
        $uidNumber
    );

} catch (Throwable $e) {

    error_log(
        '[GNDEC LOGIN] Database synchronization failed for UID '
        . $uid . ': ' . $e->getMessage()
    );

    redirectWithError(
        'Unable to complete login right now. Please try again later.'
    );
}


/**
 * Regenerate the session ID after successful authentication.
 */
if (session_status() === PHP_SESSION_ACTIVE) {

    if (!session_regenerate_id(true)) {
        error_log(
            '[GNDEC LOGIN] Session ID regeneration failed for UID ' . $uid
        );
    }

} else {

    error_log(
        '[GNDEC LOGIN] Session was not active after LDAP authentication.'
    );

    redirectWithError(
        'Unable to establish your login session. Please try again.'
    );
}


/**
 * Store authenticated user information.
 */
$_SESSION['user'] = [
    'uid' => $uid,
    'email' => $email,
    'name' => $displayName
];


/**
 * Optional Remember Me functionality.
 */
if (!empty($_POST['remember'])) {

    try {

        createRememberToken($uid);

    } catch (Throwable $e) {

        error_log(
            '[GNDEC LOGIN] Remember token creation failed for UID '
            . $uid . ': ' . $e->getMessage()
        );

        // Continue normal login even if Remember Me fails.
    }
}


/**
 * Redirect to the correct dashboard.
 */
redirectByRole($uid);