<?php
$c = ldap_connect("ldap", 389);

if ($c === false) {
    echo "LDAP connection initialization failed\n";
    exit(1);
}

ldap_set_option($c, LDAP_OPT_PROTOCOL_VERSION, 3);
ldap_set_option($c, LDAP_OPT_REFERRALS, 0);

echo "LDAP extension: ";
var_dump(extension_loaded("ldap"));

echo "Anonymous bind result: ";
$result = @ldap_bind($c);

var_dump($result);
echo "LDAP error code: " . ldap_errno($c) . "\n";
echo "LDAP error message: " . ldap_error($c) . "\n";

ldap_unbind($c);
?>
