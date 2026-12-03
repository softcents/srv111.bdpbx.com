# Update log — srv111.bdpbx.com

## 2026-12-03 — FusionPBX 5.5 → upstream master (5.6 line)

**Before:** branch `5.5`, commit `4db9b0955c` (2026-10-02) — 209 commits behind upstream 5.5.

**Now:** upstream `master`, commit `31a74bbe8a` (2026-12-01) — 1,164 commits ahead of the old install.

Steps performed:

1. Full backup of the web root, git history and database (`/var/backups/fpbx-upgrade/20261203/`).
2. A first, conservative merge onto upstream `5.5` was installed and verified
   (211 commits; 3 conflicts resolved by hand in `active_calls_service.php`,
   `destinations.php` and `ring_groups/index.lua`).
3. On request the install was moved to upstream `master`: the master tree was laid down
   and the local customisations were re-applied on top.
4. Database schema upgrade: `php core/upgrade/upgrade.php` → exit 0.
   It stalled at first because an old `pg_dump` held a lock; stopping the dump completed it.
5. `ffmpeg` installed — required by the newer recording / waveform features.

Custom pieces restored after the move:

- `billing_api.php`, `api/`, `sso.php`, `domain_control.php`
- `custom-conf/vars.xml`
- custom panel logos (`themes/default/images/logo*.png`, `favicon.png`)
- add-on apps `app/transcribe`, `app/speech`, `app/language_model`, `app/device_logs`
  (lost during the first swap, copied back from the previous install directory)

Verified after the update: panel 200, billing API ping 200, Databasify 200,
FreeSWITCH up, 74 domains / 460 extensions / 432,526 CDRs intact.

### Known follow-ups

- `app/active_calls` was rewritten upstream. The local per-domain JavaScript filter that
  used to live in that module is gone; upstream now controls the domain column through the
  `call_active_all` permission. Check that no tenant sees another tenant's calls.
- `billing_api.php` still accepts a hardcoded test key — remove it (see security notes).
- Rollback material kept on the server: `/var/www/fusionpbx_prev55` (5.5 install),
  `/var/www/fusionpbx_old_20261203` (pre-update install), database dump
  `/var/backups/fpbx-upgrade/20261203/fusionpbx.dump`.

## 2026-12-03 — Databasify dashboard

- Databasify 0.4.1 installed on the PBX server itself (Docker, port 8090), served at
  `https://dash.bdpbx.com` through nginx with HTTPS.
- The `fusionpbx` database was restored into the Databasify PostgreSQL node
  (PG 18.7, port 25060, TLS) so the panel shows the real PBX data.
- That copy is a **snapshot**, not a live replica.

## 2026-12-03 — fail2ban

- `sshd` jail enabled (5 retries / 10 min window / 1 h ban), because SSH brute force was
  breaking the Databasify login.
