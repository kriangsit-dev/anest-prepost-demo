#!/bin/sh
# =====================================================================
#  เริ่ม MariaDB ใน container → โหลด schema + ข้อมูลตัวอย่าง → เปิด Apache
#  Render ส่งพอร์ตที่ต้องฟังมาทาง $PORT (ค่าเริ่มต้น 10000)
# =====================================================================
set -eu

PORT="${PORT:-10000}"
DB_NAME="${MYSQL_DATABASE:-anest_demo}"
DB_USER="${MYSQL_USER:-anest}"

SOCK=/run/mysqld/mysqld.sock
# ตัวแปร MYSQL_HOST ของแอปทำให้ client ต่อผ่าน TCP — คำสั่งฝั่ง root ต้องบังคับใช้ socket
root_sql() { env -u MYSQL_HOST -u MYSQL_PORT mariadb -h localhost --protocol=socket -S "$SOCK" -uroot "$@"; }

random() { head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 32; }

# รหัสผ่านฐานข้อมูลและกุญแจ JWT: ใช้ค่าที่ตั้งไว้ใน Render ถ้ามี ไม่งั้นสุ่มใหม่ทุกครั้งที่เปิด
MYSQL_PASSWORD="${MYSQL_PASSWORD:-$(random)}"
JWT_SECRET_KEY="${JWT_SECRET_KEY:-$(random)}"
export MYSQL_PASSWORD JWT_SECRET_KEY

# ---------- Apache ฟังพอร์ตที่ Render กำหนด ----------
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# ---------- MariaDB: สร้างฐานข้อมูลใหม่ทุกครั้ง (demo จะ reset เอง) ----------
mkdir -p /run/mysqld
chown mysql:mysql /run/mysqld
rm -rf /var/lib/mysql/*
mariadb-install-db --user=mysql --datadir=/var/lib/mysql > /dev/null

mariadbd --user=mysql --datadir=/var/lib/mysql --socket="$SOCK" --bind-address=127.0.0.1 --port=3306 &

i=0
until env -u MYSQL_HOST -u MYSQL_PORT mariadb-admin -h localhost --protocol=socket -S "$SOCK" --silent ping > /dev/null 2>&1; do
    i=$((i + 1))
    if [ "$i" -gt 60 ]; then
        echo "MariaDB did not start in time" >&2
        exit 1
    fi
    sleep 1
done

root_sql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${MYSQL_PASSWORD}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${MYSQL_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

for f in /var/www/html/db/init/*.sql; do
    echo "Loading $(basename "$f")"
    root_sql "${DB_NAME}" < "$f"
done

echo "Demo ready on port ${PORT}"
exec apache2-foreground
