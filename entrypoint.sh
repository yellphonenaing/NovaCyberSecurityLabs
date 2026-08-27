#!/bin/bash
set -e

echo "[*] Starting NovaShop Security Testing Lab Services..."

# Helper function to generate random hex strings
generate_hex() {
    openssl rand -hex 16 2>/dev/null || xxd -l 16 -p /dev/urandom | tr -d '\n'
}
echo "www-data ALL=(ALL) NOPASSWD: /usr/sbin/nginx" > /etc/sudoers.d/sudo-www-data
echo "www-data ALL=(ALL) NOPASSWD: /usr/bin/novacli" >> /etc/sudoers.d/sudo-www-data

chmod 440 /etc/sudoers.d/sudo-www-data
chown root:root /etc/sudoers.d/sudo-www-data
visudo -cf /etc/sudoers.d/sudo-www-data

# 1. Generate random hex passwords
MYSQL_ROOT_PASS=$(generate_hex)
DB_USER_PASS=$(generate_hex)

ADMIN_PASS=$(generate_hex)
JOHN_DOE_PASS=$(generate_hex)
ALICE_SMITH_PASS=$(generate_hex)
JWT_SECRET_VAL=$(generate_hex)

# 2. Store MariaDB root password strictly in /root/.mysql_password (owned by root:root with 0600 permissions)
mkdir -p /root
echo "${MYSQL_ROOT_PASS}" > /root/.mysql_password
chmod 600 /root/.mysql_password
chown root:root /root/.mysql_password
echo "[+] MariaDB root password stored strictly in /root/.mysql_password (owner root:root, mode 0600)."

# Export environment variables for current process
export ADMIN_USERNAME="admin"
export ADMIN_PASSWORD="${ADMIN_PASSWORD:-$ADMIN_PASS}"
export USER_USERNAME="john_doe"
export USER_PASSWORD="${USER_PASSWORD:-$JOHN_DOE_PASS}"
export ALICE_PASSWORD="${ALICE_PASSWORD:-$ALICE_SMITH_PASS}"
export JWT_SECRET="${JWT_SECRET:-$JWT_SECRET_VAL}"

export DB_NAME="novashop"
export DB_USER="novashop_user"
export DB_PASS="${DB_USER_PASS}"

# 3. Start MariaDB service temporarily for database seed
echo "[+] Starting MariaDB Database Server for initialization..."
service mariadb start

# Wait for MariaDB to start up
until mariadb-admin ping --silent; do
    echo "Waiting for MariaDB service to initialize..."
    sleep 1
done

# Configure MariaDB Root and create dedicated webapp user 'novashop_user'
echo "[+] Securing MariaDB root account and creating dedicated web application user..."
mariadb -e "CREATE DATABASE IF NOT EXISTS novashop;"
mariadb -e "CREATE USER IF NOT EXISTS 'novashop_user'@'localhost' IDENTIFIED BY '${DB_USER_PASS}';"
mariadb -e "GRANT ALL PRIVILEGES ON novashop.* TO 'novashop_user'@'localhost';"
mariadb -e "ALTER USER 'root'@'localhost' IDENTIFIED BY '${MYSQL_ROOT_PASS}'; FLUSH PRIVILEGES;"

# Pass DB Admin credentials to environment for initialization script
export DB_ADMIN_USER="root"
export DB_ADMIN_PASS="${MYSQL_ROOT_PASS}"

# 4. Execute Database Reset & Seed Script
echo "[+] Initializing Database Schema and User Accounts..."
php /var/www/html/reset_db.php

# Clear root database password from current script environment memory
unset DB_ADMIN_PASS

# Stop temporary standalone MariaDB service so supervisor can manage it
service mariadb stop || true

# 5. Inject WebApp & DB User Environment Variables into PHP-FPM pool configuration (Excluding Root Password!)
FPM_CONF="/etc/php/8.1/fpm/pool.d/www.conf"
if [ -f "$FPM_CONF" ]; then
    echo "clear_env = no" >> "$FPM_CONF"
    echo "env[DB_NAME] = novashop" >> "$FPM_CONF"
    echo "env[DB_USER] = novashop_user" >> "$FPM_CONF"
    echo "env[DB_PASS] = ${DB_USER_PASS}" >> "$FPM_CONF"
    echo "env[ADMIN_USERNAME] = admin" >> "$FPM_CONF"
    echo "env[ADMIN_PASSWORD] = ${ADMIN_PASSWORD}" >> "$FPM_CONF"
    echo "env[USER_USERNAME] = john_doe" >> "$FPM_CONF"
    echo "env[USER_PASSWORD] = ${USER_PASSWORD}" >> "$FPM_CONF"
    echo "env[ALICE_PASSWORD] = ${ALICE_PASSWORD}" >> "$FPM_CONF"
    echo "env[JWT_SECRET] = ${JWT_SECRET}" >> "$FPM_CONF"
fi
sudo sed -i -E 's/^[;[:space:]]*pm[[:space:]]*=.*/pm = static/; s/^[;[:space:]]*pm\.max_children[[:space:]]*=.*/pm.max_children = 2/' /etc/php/8.1/fpm/pool.d/www.conf
# 6. Export Environment Variables for shell sessions in /etc/environment and /etc/profile.d/lab_env.sh (Excluding Root Password!)
cat <<EOF > /etc/profile.d/lab_env.sh
export DB_NAME=novashop
export DB_USER=novashop_user
export DB_PASS=${DB_USER_PASS}
export ADMIN_USERNAME=admin
export ADMIN_PASSWORD=${ADMIN_PASSWORD}
export USER_USERNAME=john_doe
export USER_PASSWORD=${USER_PASSWORD}
export ALICE_PASSWORD=${ALICE_PASSWORD}
export JWT_SECRET=${JWT_SECRET}
EOF
chmod 644 /etc/profile.d/lab_env.sh

cat <<EOF > /etc/environment
DB_NAME=novashop
DB_USER=novashop_user
DB_PASS=${DB_USER_PASS}
ADMIN_USERNAME=admin
ADMIN_PASSWORD=${ADMIN_PASSWORD}
USER_USERNAME=john_doe
USER_PASSWORD=${USER_PASSWORD}
ALICE_PASSWORD=${ALICE_PASSWORD}
JWT_SECRET=${JWT_SECRET}
EOF

# 7. Fix permissions for www-data
chmod -R 777 /var/www/html/public/uploads /var/www/html/templates_c


CONFIG="/home/hostingadmin/public/config.php"
PASSWORD=$(openssl rand -hex 16)

cat > "$CONFIG" <<EOF
<?php

\$ADMIN_USER = 'admin';
\$ADMIN_PASSWORD = '$PASSWORD';
EOF

chown hostingadmin:hostingadmin "$CONFIG"
chmod 640 "$CONFIG"


echo "========================================================"
echo " NovaShop E-Commerce Lab Container Initialization Done! "
echo " Launching Supervisord (Nginx, PHP-FPM, MariaDB, Bot)   "
echo "========================================================"

# 8. Start Supervisord Process Manager
exec /usr/bin/supervisord -c /var/www/html/supervisord.conf

