#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
PLESK_HOST="${PLESK_HOST:-plesk}"
VHOST_DIR="${VHOST_DIR:-/var/www/vhosts/onitok.com/status.onitok.com}"
USER_OWNER="${USER_OWNER:-onitok.com_iph20yrpw5o:psacln}"
VHOST_OWNER="${VHOST_OWNER:-onitok.com_iph20yrpw5o:psaserv}"
SRC_DIR="${ROOT_DIR}/app/status"

RSYNC_OPTS=(-rlvz --no-owner --no-group --omit-dir-times --exclude='.php-ini' --exclude='.php-version' --exclude='targets.json' --exclude='release-manifest.json')

echo "=== 1. Syncing status.onitok.com -> ${PLESK_HOST}:${VHOST_DIR}/ ==="
ssh -o BatchMode=yes "${PLESK_HOST}" "mkdir -p ${VHOST_DIR}"
rsync "${RSYNC_OPTS[@]}" "${SRC_DIR}/" "${PLESK_HOST}:${VHOST_DIR}/"

echo "=== 2. Enforcing Plesk ownership, modes, and PHP lint ==="
ssh -o BatchMode=yes "${PLESK_HOST}" "
  rm -f ${VHOST_DIR}/index.html
  chown ${VHOST_OWNER} ${VHOST_DIR}
  chmod 750 ${VHOST_DIR}
  chown ${USER_OWNER} ${VHOST_DIR}/.htaccess ${VHOST_DIR}/app.js ${VHOST_DIR}/favicon.svg ${VHOST_DIR}/health.php ${VHOST_DIR}/index.php ${VHOST_DIR}/style.css
  chmod 644 ${VHOST_DIR}/.htaccess ${VHOST_DIR}/app.js ${VHOST_DIR}/favicon.svg ${VHOST_DIR}/health.php ${VHOST_DIR}/index.php ${VHOST_DIR}/style.css
  /opt/plesk/php/8.3/bin/php -l ${VHOST_DIR}/index.php
  /opt/plesk/php/8.3/bin/php -l ${VHOST_DIR}/health.php
"

echo "=== 3. Live HTTPS verification ==="
curl -sfI https://status.onitok.com/ | head -n 8
curl -sf https://status.onitok.com/health.php | python3 -c "import sys,json; d=json.load(sys.stdin); assert d['schema']=='wellmanifest.status/public-portal/v1'; print('health:', d['status'], d['summary'], 'fp:', d['release_fingerprint'][:16])"
curl -sf https://status.onitok.com/status.json | python3 -c "import sys,json; d=json.load(sys.stdin); assert d['schema']=='wellmanifest.status/public-portal/v1'; print('status.json:', d['status'], 'fp:', d['release_fingerprint'][:16])"
