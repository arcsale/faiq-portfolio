#!/bin/sh
# Faiq Imran Portfolio — Railway entrypoint.
# Make Apache listen on $PORT (Railway sets it) instead of 80.
set -e
PORT="${PORT:-80}"
if [ "$PORT" != "80" ]; then
  sed -i "s/^Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
  sed -i "s/:80>/:$PORT>/" /etc/apache2/sites-available/000-default.conf
fi

# First-boot database import: if the settings table is missing,
# import install.sql once using the linked MySQL service.
# (A no-op on later restarts, once the tables exist.)
# NOTE: Railway MySQL presents a self-signed certificate, so the
# mysql CLI must skip TLS here (same as the PHP PDO connection,
# which connects without TLS on the private Railway network).
if [ -n "$MYSQLHOST" ] && [ -f /var/www/html/install.sql ]; then
  for i in 1 2 3 4 5 6 7 8 9 10 11 12; do
    if mysql --skip-ssl -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "$MYSQLUSER" -p"$MYSQLPASSWORD" -D "$MYSQLDATABASE" -N -e "SELECT 1;" >/dev/null 2>&1; then
      break
    fi
    sleep 5
  done
  if ! mysql --skip-ssl -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "$MYSQLUSER" -p"$MYSQLPASSWORD" -D "$MYSQLDATABASE" -N -e "SHOW TABLES LIKE 'settings';" | grep -q settings; then
    echo "First-boot DB import: settings table missing, importing install.sql..."
    mysql --skip-ssl -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "$MYSQLUSER" -p"$MYSQLPASSWORD" -D "$MYSQLDATABASE" --default-character-set=utf8mb4 < /var/www/html/install.sql && echo "First-boot DB import: done." || echo "WARNING: first-boot DB import failed."
  fi
fi

exec "$@"
