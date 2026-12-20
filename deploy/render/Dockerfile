# =====================================================================
#  Anest Pre/Post — image สำหรับเปิด demo ออนไลน์บน Render (Free plan)
#
#  ต่างจาก dockerfile หลักตรงที่รวม MariaDB ไว้ใน container เดียวกับเว็บ
#  เพราะ Render Free ไม่มีบริการ MySQL ให้
#
#  ฐานข้อมูลถูกสร้างใหม่จาก db/init/*.sql ทุกครั้งที่ container เริ่มทำงาน
#  ข้อมูลที่ผู้เข้าชมกรอกไว้จึงถูกล้างกลับเป็นข้อมูลตัวอย่างเองเมื่อ service
#  หลับ (ไม่มีคนเข้า 15 นาที) หรือ restart — เหมาะกับเว็บสาธิตที่เปิดให้ทุกคนเข้า
#
#  ใช้กับ docker compose บนเครื่องตัวเองไม่ได้ ให้ใช้ dockerfile หลักแทน
# =====================================================================
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git mariadb-server \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo pdo_mysql
RUN a2enmod rewrite headers setenvif

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/render/proxy-https.conf /etc/apache2/conf-enabled/zz-proxy-https.conf
COPY deploy/render/mariadb-demo.cnf /etc/mysql/mariadb.conf.d/99-demo.cnf

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader

COPY . /var/www/html/

RUN rm -rf /var/www/html/deploy \
    && mkdir -p /var/www/html/storage/logs \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/storage

COPY deploy/render/start.sh /usr/local/bin/start-demo.sh
RUN chmod +x /usr/local/bin/start-demo.sh

ENV DEMO_MODE=1 \
    TZ=Asia/Bangkok \
    MYSQL_HOST=127.0.0.1 \
    MYSQL_PORT=3306 \
    MYSQL_DATABASE=anest_demo \
    MYSQL_USER=anest

EXPOSE 10000
CMD ["/usr/local/bin/start-demo.sh"]
