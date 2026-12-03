<?php
ini_set("display_errors",1);
error_reporting(E_ALL);

require_once "/var/www/fusionpbx/resources/require.php";

global $database;

$token=$_GET['token']??'';
$domain=$_GET['domain']??'';
$action=$_GET['action']??'';

// Token is read from a file outside the web root. Create it with:
//   openssl rand -hex 32 | tee /etc/fusionpbx/domain_control.token
//   chown www-data:www-data /etc/fusionpbx/domain_control.token
//   chmod 640 /etc/fusionpbx/domain_control.token
$api_token = trim((string) @file_get_contents('/etc/fusionpbx/domain_control.token'));

if ($api_token === '' || !hash_equals($api_token, (string) $token)) {
    http_response_code(403);
    die("INVALID_TOKEN");
}
if (!$domain) { die("NO_DOMAIN"); }
if (!in_array($action, ['on', 'off'])) { die("INVALID_ACTION"); }

$sql = "select domain_uuid from v_domains where domain_name = :domain";

$parameters = [];
$parameters['domain'] = $domain;

$domain_uuid = $database->select($sql, $parameters, 'column');

if (!$domain_uuid) { die("DOMAIN_NOT_FOUND"); }

$enabled = ($action == 'on') ? 'true' : 'false';

# DOMAIN ENABLE/DISABLE
$sql = "update v_domains
      set domain_enabled = :enabled
      where domain_uuid = :domain_uuid";

$parameters = [];
$parameters['enabled'] = $enabled;
$parameters['domain_uuid'] = $domain_uuid;

$database->execute($sql, $parameters);

# GET GATEWAYS
$sql = "select gateway_uuid from v_gateways
      where domain_uuid = :domain_uuid";

$parameters = [];
$parameters['domain_uuid'] = $domain_uuid;

$gateways = $database->select($sql, $parameters, 'all');

# GATEWAY REGISTER TRUE/FALSE
$sql = "update v_gateways
      set register = :enabled
      where domain_uuid = :domain_uuid";

$parameters = [];
$parameters['enabled'] = ($action == 'on') ? true : false;
$parameters['domain_uuid'] = $domain_uuid;

$database->execute($sql, $parameters);

# FREESWITCH RELOAD
shell_exec('fs_cli -x "reloadxml"');
shell_exec('fs_cli -x "sofia profile external rescan reloadxml"');

# FORCE KILL GATEWAY WHEN OFF
if ($action == 'off') {
    foreach ($gateways as $gw) {
        $uuid = $gw['gateway_uuid'];
        shell_exec("fs_cli -x 'sofia profile external killgw $uuid'");
    }
}

echo strtoupper($action) . "_SUCCESS";
?>
