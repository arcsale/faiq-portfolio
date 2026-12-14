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

# Pending migrations: apply each migrations/*.sql once, in filename
# order, and record it in applied_migrations. A migration that fails
# (for example 001 on a database that already has the column) only
# warns and is retried on the next start; it never stops the site
# from starting. Fresh installs already contain every migration's
# effect in install.sql, so the UPDATE migrations are no-ops there
# and 001 is pre-recorded when the column exists.
db() {
  mysql --skip-ssl -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "$MYSQLUSER" -p"$MYSQLPASSWORD" -D "$MYSQLDATABASE" "$@"
}
if [ -n "$MYSQLHOST" ] && [ -d /var/www/html/migrations ]; then
  if db -N -e "SELECT 1;" >/dev/null 2>&1; then
    db -N -e "CREATE TABLE IF NOT EXISTS applied_migrations (filename VARCHAR(255) NOT NULL PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP);" >/dev/null 2>&1 || echo "WARNING: could not create applied_migrations table."
    # Migration 001 only adds the skills.category column; if the
    # column already exists (fresh install or earlier seed), mark
    # 001 applied without running it.
    if db -N -e "SHOW COLUMNS FROM skills LIKE 'category';" 2>/dev/null | grep -q category; then
      db -N -e "INSERT IGNORE INTO applied_migrations (filename) VALUES ('001-skills-category.sql');" >/dev/null 2>&1 || true
    fi
    for f in /var/www/html/migrations/*.sql; do
      [ -e "$f" ] || continue
      name=$(basename "$f")
      if db -N -e "SELECT 1 FROM applied_migrations WHERE filename = '$name';" 2>/dev/null | grep -q 1; then
        continue
      fi
      echo "Applying migration: $name"
      if db --default-character-set=utf8mb4 < "$f" >/dev/null 2>&1; then
        db -N -e "INSERT INTO applied_migrations (filename) VALUES ('$name');" >/dev/null 2>&1 || true
        echo "Migration applied: $name"
      else
        echo "WARNING: migration $name failed; will retry on next start."
      fi
    done
  else
    echo "WARNING: database not reachable; skipping pending migrations."
  fi
fi

# POT token server for the Video Clipper (see Dockerfile). Runs in
# the background on 127.0.0.1:4416 only. If it fails to start, the
# site still boots; the clipper simply skips the POT fallback.
if [ -f /opt/bgutil-pot/server/build/main.js ] && command -v node >/dev/null 2>&1; then
  (cd /opt/bgutil-pot/server && nohup node build/main.js --port 4416 >>/tmp/bgutil-pot.log 2>&1 &) \
    || echo "WARNING: POT token server could not be started."
fi

exec "$@"
