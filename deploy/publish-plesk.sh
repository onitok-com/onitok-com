#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
PLESK_HOST="${PLESK_HOST:-plesk}"
VHOST_ROOT="${VHOST_ROOT:-/var/www/vhosts/onitok.com}"
HTTPDOCS_DIR="${VHOST_ROOT}/httpdocs"
ADMIN_DIR="${VHOST_ROOT}/admin.onitok.com"
APP_LIB_DIR="${VHOST_ROOT}/onitok-dsl-app/lib"
PRIVATE_DIR="${VHOST_ROOT}/onitok-dsl-private"
USER_OWNER="${USER_OWNER:-onitok.com_iph20yrpw5o:psacln}"
VHOST_OWNER="${VHOST_OWNER:-onitok.com_iph20yrpw5o:psaserv}"

RSYNC_OPTS=(-rlvz --no-owner --no-group --omit-dir-times --delete)

echo "=== 1. Ensuring Plesk directories exist ==="
ssh -o BatchMode=yes "${PLESK_HOST}" "mkdir -p ${APP_LIB_DIR} ${HTTPDOCS_DIR}/legal ${ADMIN_DIR} ${PRIVATE_DIR} && chown ${USER_OWNER} ${PRIVATE_DIR} && chmod 700 ${PRIVATE_DIR}"

echo "=== 2. Syncing DSLLM core libraries -> ${APP_LIB_DIR}/ ==="
rsync "${RSYNC_OPTS[@]}" "${ROOT_DIR}/app/lib/" "${PLESK_HOST}:${APP_LIB_DIR}/"

echo "=== 3. Syncing public front controller & legal pages -> ${HTTPDOCS_DIR}/ ==="
rsync "${RSYNC_OPTS[@]}" --exclude='legal/' --exclude='index.html' "${ROOT_DIR}/app/public/" "${PLESK_HOST}:${HTTPDOCS_DIR}/"
rsync "${RSYNC_OPTS[@]}" "${ROOT_DIR}/site/legal/" "${PLESK_HOST}:${HTTPDOCS_DIR}/legal/"

echo "=== 4. Syncing NL->DSL Admin Studio -> ${ADMIN_DIR}/ ==="
rsync "${RSYNC_OPTS[@]}" --exclude='.php-ini' --exclude='.php-version' --exclude='index.html' "${ROOT_DIR}/app/admin/" "${PLESK_HOST}:${ADMIN_DIR}/"

echo "=== 5. Removing legacy static index.html & enforcing Plesk ownership ==="
ssh -o BatchMode=yes "${PLESK_HOST}" "
  rm -f ${HTTPDOCS_DIR}/index.html ${ADMIN_DIR}/index.html
  chown ${VHOST_OWNER} ${HTTPDOCS_DIR} ${ADMIN_DIR} ${VHOST_ROOT}/docs.onitok.com
  chmod 750 ${HTTPDOCS_DIR} ${ADMIN_DIR} ${VHOST_ROOT}/docs.onitok.com
  chown -R ${USER_OWNER} ${VHOST_ROOT}/onitok-dsl-app ${HTTPDOCS_DIR}/* ${ADMIN_DIR}/index.php ${ADMIN_DIR}/api.php ${ADMIN_DIR}/auth-callback.php
  find ${VHOST_ROOT}/onitok-dsl-app ${HTTPDOCS_DIR} ${ADMIN_DIR} -type f ! -name '.php-*' -exec chmod 644 {} +
  find ${VHOST_ROOT}/onitok-dsl-app ${HTTPDOCS_DIR} ${ADMIN_DIR} -mindepth 1 -type d -exec chmod 755 {} +
  /opt/plesk/php/8.3/bin/php -l ${APP_LIB_DIR}/OnitokPageDsl.php
  /opt/plesk/php/8.3/bin/php -l ${APP_LIB_DIR}/OnitokAuth.php
  /opt/plesk/php/8.3/bin/php -l ${APP_LIB_DIR}/OnitokRenderer.php
  /opt/plesk/php/8.3/bin/php -l ${APP_LIB_DIR}/OnitokOqllm.php
  /opt/plesk/php/8.3/bin/php -l ${HTTPDOCS_DIR}/index.php
  /opt/plesk/php/8.3/bin/php -l ${ADMIN_DIR}/api.php
  /opt/plesk/php/8.3/bin/php -l ${ADMIN_DIR}/auth-callback.php
  /opt/plesk/php/8.3/bin/php -l ${ADMIN_DIR}/index.php
"

echo "=== 6. Live HTTPS verification ==="
curl -sfI https://onitok.com/ | head -n 6
curl -sf https://onitok.com/ | grep -o "<!-- onitok-dsl [^>]*-->"
curl -sf https://onitok.com/?op=config | python3 -c "import sys,json; d=json.load(sys.stdin); assert d['schema'] in ('dsllm.onitok-page/1','dsllm.onitok-page/2'); print('config rev:', d['revision'], d['schema'])"
curl -sf https://onitok.com/?op=openapi | python3 -c "import sys,json; d=json.load(sys.stdin); assert d['openapi']=='3.1.0'; print('openapi:', d['openapi'])"
curl -sfI https://admin.onitok.com/ | head -n 4
echo "=== Published https://onitok.com/ and https://admin.onitok.com/ successfully ==="
