# Security notes / follow-ups

Items found while moving the server to the upstream FusionPBX master build
(2026-12-03). None of them are new; they are pre-existing local code.

## 1. `domain_control` endpoints use a weak shared token

`api/domain_control.php` and `domain_control.php` let the caller enable/disable a tenant
domain and register/unregister its gateways. They authenticate with a single token
compared as a plain string, and the live value is short and guessable.

Recommended fix:

- generate a long random token: `openssl rand -hex 32`
- store it in `/etc/fusionpbx/domain_control.token` (outside the web root, `chmod 640`,
owner `www-data`)
- read it from that file instead of the hardcoded literal
- update the caller (WHMCS) with the new token

The copies committed in this repository already read the token from that file; the live
server still uses the old hardcoded value until it is rotated.

## 2. `billing_api.php` accepts a hardcoded test key

The billing API compares the supplied key against the file-based key, but also has a
debugging short-circuit that accepts one fixed literal value. Remove that branch in
production — otherwise anyone who guesses it can call the billing API.

## 3. SSH

Password login for `root` is enabled and fail2ban protects port 22 with the `sshd` jail.
Consider disabling password authentication in favour of the SSH key and keeping
fail2ban in place.

## 4. Public repository

This repository is public. Do not commit:

- database credentials (`/etc/fusionpbx/config.conf`)
- the Databasify dashboard password
- API keys (`/etc/fusionpbx/*.key`, `$key_file` in `billing_api.php`)
- SSH keys or `files/server-key/*`

GitHub secret scanning push protection is enabled on this repository and will reject
obvious credentials.
