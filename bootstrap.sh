#!/bin/bash
set -euo pipefail

PROJECT_ROOT="/var/www/cms"
PUBLIC_ROOT="$PROJECT_ROOT/public"
APACHE_SITE="/etc/apache2/sites-available/cms.conf"
CONFIG_DIR="$PROJECT_ROOT/config"
CONFIG_FILE="$CONFIG_DIR/config.php"
UPLOAD_DIR="$PUBLIC_ROOT/assets/uploads"
STORAGE_DIR="$PROJECT_ROOT/storage"
LOCK_FILE="$STORAGE_DIR/install.lock"

DB_HOST="${DB_HOST:-localhost}"
DB_NAME="${DB_NAME:-cms_db}"
DB_USER="${DB_USER:-cms_user}"
DB_PASS="${DB_PASS:-CmsPass123!}"
APP_URL="${APP_URL:-http://localhost}"

echo "[1/9] Installing required packages..."
apt update
apt install -y \
    apache2 \
    mariadb-server \
    adminer \
    git \
    curl \
    unzip \
    php \
    libapache2-mod-php \
    php-mysql \
    php-mbstring \
    php-xml \
    php-curl \
    php-zip \
    php-gd

echo "[2/9] Enabling Apache modules/config..."
a2enmod rewrite
a2enconf adminer

echo "[3/9] Creating directories..."
mkdir -p "$CONFIG_DIR" "$STORAGE_DIR/logs" "$UPLOAD_DIR"

echo "[4/9] Writing Apache virtual host..."
cat > "$APACHE_SITE" <<EOF
<VirtualHost *:80>
    ServerAdmin root@localhost
    DocumentRoot $PUBLIC_ROOT

    <Directory $PUBLIC_ROOT>
        AllowOverride All
        Require all granted
        Options Indexes FollowSymLinks
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/cms_error.log
    CustomLog \${APACHE_LOG_DIR}/cms_access.log combined
</VirtualHost>
EOF

a2dissite 000-default.conf || true
a2ensite cms.conf

echo "[5/9] Starting services..."
systemctl enable apache2 mariadb
systemctl restart mariadb
systemctl restart apache2

echo "[6/9] Creating database and database user if needed..."
mariadb <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
GRANT CREATE ON *.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "[7/9] Writing config/config.php..."
cat > "$CONFIG_FILE" <<EOF
<?php
return [
    'db_host' => '${DB_HOST}',
    'db_name' => '${DB_NAME}',
    'db_user' => '${DB_USER}',
    'db_pass' => '${DB_PASS}',
    'app_url' => '${APP_URL}',
    'installed' => true,
];
EOF

echo "[8/9] Creating installation lock..."
echo "Installed by bootstrap on $(date '+%Y-%m-%d %H:%M:%S')" > "$LOCK_FILE"

echo "[9/9] Fixing permissions..."
chown -R www-data:www-data "$CONFIG_DIR" "$STORAGE_DIR" "$UPLOAD_DIR"
chmod -R 775 "$CONFIG_DIR" "$STORAGE_DIR" "$UPLOAD_DIR"
chmod -R 755 "$PROJECT_ROOT"
chmod 664 "$LOCK_FILE"

echo
echo "Bootstrap finished."
echo "CMS:     ${APP_URL}/"
echo "Installer (optional): ${APP_URL}/install.php"
echo "Adminer: ${APP_URL}/adminer"