#!/bin/bash
# Full backup of the FusionPBX install on srv111.bdpbx.com
# Usage: ./backup.sh            (run as root on the server)
set -euo pipefail

STAMP=$(date +%Y%m%d_%H%M)
DEST="/var/backups/fpbx-upgrade/$STAMP"
WEBROOT="/var/www/fusionpbx"

mkdir -p "$DEST"

echo "== web root =="
tar czf "$DEST/webroot.tar.gz" -C "$(dirname "$WEBROOT")" "$(basename "$WEBROOT")"

echo "== local git history =="
git -C "$WEBROOT" bundle create "$DEST/local-commits.bundle" --all

echo "== database =="
su - postgres -c "pg_dump -Fc -Z5 -d fusionpbx -f $DEST/fusionpbx.dump"

echo "== checksums =="
(cd "$DEST" && sha256sum ./* > SHA256SUMS)

echo "done: $DEST"
ls -lh "$DEST"
