<?php
// Root-level copy of api/domain_control.php — kept for the existing caller URL:
//   https://srv111.bdpbx.com/domain_control.php?token=...&domain=...&action=on|off
// The token is read from /etc/fusionpbx/domain_control.token (see api/domain_control.php).

require_once __DIR__ . "/api/domain_control.php";
