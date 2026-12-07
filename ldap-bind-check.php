<?php

$uid = 'amit_jain';
$dn = 'uid=amit_jain,ou=people,dc=gndec,dc=ac,dc=in';

$conn = ldap_connect('ldap://172.18.0.2:389');

ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

fwrite(STDERR, "Enter LDAP password (input hidden): ");

system('stty -echo');
$password = fgets(STDIN);
system('stty echo');

fwrite(STDERR, "\n");

if ($password === false) {
    fwrite(STDERR, "Could not read password.\n");
    exit(1);
}

$password = rtrim($password, "\r\n");

$result = @ldap_bind($conn, $dn, $password);

echo "Bind successful: ";
var_export($result);
echo PHP_EOL;
echo "LDAP error code: " . ldap_errno($conn) . PHP_EOL;
echo "LDAP error message: " . ldap_error($conn) . PHP_EOL;

unset($password);
ldap_unbind($conn);
?>