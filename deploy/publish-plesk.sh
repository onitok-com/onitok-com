#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
SITE_DIR="${ROOT_DIR}/site"
PLESK_HOST="${PLESK_HOST:-plesk}"
REMOTE_DIR="${REMOTE_DIR:-/var/www/vhosts/onitok.com/httpdocs}"
REMOTE_OWNER="${REMOTE_OWNER:-onitok.com_iph20yrpw5o:psacln}"

if [ ! -f "${SITE_DIR}/index.html" ]; then
  echo "ERROR: missing ${SITE_DIR}/index.html" >&2
  exit 1
fi

echo "=== Syncing ${SITE_DIR}/ -> ${PLESK_HOST}:${REMOTE_DIR}/ ==="
rsync -avz --delete "${SITE_DIR}/" "${PLESK_HOST}:${REMOTE_DIR}/"

echo "=== Enforcing Plesk vhost ownership (${REMOTE_OWNER}) and permissions ==="
ssh -o BatchMode=yes "${PLESK_HOST}" "chown -R ${REMOTE_OWNER} ${REMOTE_DIR}/* && find ${REMOTE_DIR} -type f -exec chmod 644 {} + && find ${REMOTE_DIR} -mindepth 1 -type d -exec chmod 755 {} +"

echo "=== Live HTTPS verification (https://onitok.com/) ==="
curl -sfI https://onitok.com/ | head -n 6
curl -sf https://onitok.com/ | grep -o "<title>[^<]*</title>"
echo "=== Published https://onitok.com/ successfully ==="
