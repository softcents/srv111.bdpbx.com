# srv111.bdpbx.com — BD PBX (FusionPBX server)

This repository keeps the **custom layer** of the virtual PBX server `srv111.bdpbx.com`
(BD PBX / bdpbx.com), on top of the official FusionPBX project.

| Item | Value |
| --- | --- |
| Server | srv111.bdpbx.com (Debian 12) |
| Web root | `/var/www/fusionpbx` |
| FusionPBX branch | upstream `master` (5.6 development line) |
| Pinned commit | `31a74bbe8a` — 2026-12-01 |
| Database | PostgreSQL 18.7, database `fusionpbx` |
| Telephony | FreeSWITCH 1.11.1 |
| Dashboard | `https://dash.bdpbx.com` (Databasify, Docker on port 8090) |
| Data | 74 domains, 460 extensions, 78 users, 432,526 CDRs |

## What is in here

| Path | Purpose |
| --- | --- |
| `api/` | Call API endpoints (`/api/call/<ext>?k=KEY&n=NUMBER&cid=CALLERID`) |
| `billing_api.php` | Billing / CDR API used by the panel (`/c?...`) |
| `sso.php` | Single sign-on bridge for the billing system |
| `domain_control.php` | Per-domain enable/disable helper |
| `custom-conf/vars.xml` | Local FreeSWITCH variables |
| `docs/` | Update log, security follow-ups and the list of local changes |
| `scripts/` | Backup and upstream-update helpers |

## What is NOT in here

The FusionPBX application itself (thousands of files) is **not** copied here — it comes
straight from <https://github.com/fusionpbx/fusionpbx>. This repo holds only what was
written or changed for BD PBX.

The add-on apps `app/transcribe`, `app/language_model`, `app/device_logs` and
`app/speech` live on the server at `/var/www/fusionpbx/app/…` and in the 2026-12-03
server backup, and are not committed here yet.

## Secrets

No passwords, API keys or database credentials are stored in this repository.
`billing_api.php` reads its key from a file on the server (`$key_file`); the
`domain_control` endpoints read theirs from `/etc/fusionpbx/domain_control.token`.

See [docs/security-notes.md](docs/security-notes.md) for the items that still need fixing
on the live server.

## Restore a file onto the server

```bash
scp api/domain_control.php root@srv111.bdpbx.com:/var/www/fusionpbx/api/
ssh root@srv111.bdpbx.com 'chown -R www-data:www-data /var/www/fusionpbx'
```

## Update the server from upstream

```bash
scp scripts/apply-upstream-update.sh root@srv111.bdpbx.com:/root/
ssh root@srv111.bdpbx.com 'bash /root/apply-upstream-update.sh master'
```

The script backs up the web root, the git history and the database first, commits any
uncommitted work, merges upstream, and then stops so the database upgrade can be run
and checked by hand.
