#!/bin/bash
# Update FusionPBX from upstream, keeping the BD PBX customisations.
# Usage: ./apply-upstream-update.sh [branch]     (branch defaults to master)
#
# 1. full backup (web root + git history + database)
# 2. commit whatever is uncommitted, so nothing can be lost
# 3. fetch upstream and merge it into the current branch
# 4. stop before the database upgrade so the result can be reviewed
set -euo pipefail

BRANCH="${1:-master}"
WEBROOT="/var/www/fusionpbx"
STAMP=$(date +%Y%m%d_%H%M)
DEST="/var/backups/fpbx-upgrade/$STAMP"

echo "== 1/4 backup =="
"$(dirname "$0")/backup.sh"

echo "== 2/4 commit local state =="
cd "$WEBROOT"
git config user.email "admin@bdpbx.com"
git config user.name "BD PBX Admin"
if ! git diff --quiet || ! git diff --cached --quiet; then
	git add -A
	git commit -m "checkpoint before upstream update $STAMP"
fi

echo "== 3/4 merge upstream $BRANCH =="
git remote add gh https://github.com/fusionpbx/fusionpbx.git 2>/dev/null || true
git fetch gh "$BRANCH"
git merge "gh/$BRANCH" --no-edit || {
	echo "CONFLICTS — resolve them, then run:"
	echo "  cd $WEBROOT && git add -A && git commit"
	exit 1
}

echo "== 4/4 next steps (run manually after review) =="
cat <<'MSG'
  rm -rf /var/cache/fusionpbx/*
  cd /var/www/fusionpbx && sudo -u www-data php core/upgrade/upgrade.php
  curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: srv111.bdpbx.com' http://127.0.0.1/login.php
MSG
echo "backup kept in $DEST"
