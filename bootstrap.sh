#!/bin/bash
set -e

PROJECT_ROOT="/var/www/cms"
PUBLIC_ROOT="$PROJECT_ROOT/public"
APACHE_SITE="/etc/apache2/sites-available/cms.conf"

echo "[1/7] Updating package list..."
apt update

echo "[2/7] Installing required packages..."
apt install -y \
    apache2 \
    mariadb-server \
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

echo "[3/7] Enabling Apache modules..."
a2enmod rewrite

echo "[4/7] Setting basic permissions..."
mkdir -p "$PUBLIC_ROOT"
chown -R www-data:www-data "$PROJECT_ROOT/storage" "$PROJECT_ROOT/public/assets/uploads"
chmod -R 755 "$PROJECT_ROOT"
chmod -R 775 "$PROJECT_ROOT/storage" "$PROJECT_ROOT/public/assets/uploads"

echo "[5/7] Creating Apache virtual host..."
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

echo "[6/7] Enabling site..."
a2dissite 000-default.conf || true
a2ensite cms.conf

echo "[7/7] Restarting services..."
systemctl enable apache2 mariadb
systemctl restart mariadb
systemctl restart apache2

echo
echo "Bootstrap complete."
echo "Now open the installer in your browser."