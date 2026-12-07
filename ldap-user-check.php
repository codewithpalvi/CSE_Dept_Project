<?php
require_once __DIR__ . '/config.php';

$uid = 'amit_jain'; // Replace with the UID you are testing.

$conn = ldap_connect(LDAP_URI);
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

$dn = sprintf(
    LDAP_USER_DN_TEMPLATE,
    ldap_escape($uid, '', LDAP_ESCAPE_DN)
);

echo "Configured LDAP URI: " . LDAP_URI . "\n";
echo "Constructed user DN: " . $dn . "\n";

$result = @ldap_read(
    $conn,
    $dn,
    '(objectClass=*)',
    ['uid', 'cn']
);

if ($result === false) {
    echo "LDAP search failed.\n";
    echo "Error code: " . ldap_errno($conn) . "\n";
    echo "Error: " . ldap_error($conn) . "\n";
} else {
    $entries = ldap_get_entries($conn, $result);
    echo "Entries found: " . $entries['count'] . "\n";

    if ($entries['count'] > 0) {
        echo "UID found: "
            . ($entries[0]['uid'][0] ?? '(missing)')
            . "\n";
    }
}

ldap_unbind($conn);
?>
