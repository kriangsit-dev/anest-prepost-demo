FROM php:8.2-apache

# ---------------------------------------------------------------------
#  System packages
#  unzip/git จำเป็นสำหรับ Composer ตอนแตกไฟล์ package
#  (ถ้าไม่มี composer install จะล้มเหลวด้วย "zip extension and unzip commands are both missing")
# ---------------------------------------------------------------------
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

# ---------------------------------------------------------------------
#  PHP extensions และการตั้งค่า
# ---------------------------------------------------------------------
RUN docker-php-ext-install pdo pdo_mysql

RUN a2enmod rewrite headers

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

# ---------------------------------------------------------------------
#  Composer dependencies
#  คัดลอกเฉพาะไฟล์ที่ใช้ resolve dependency ก่อน เพื่อให้ layer นี้ถูก cache
#  ไว้ตราบใดที่ composer.json/lock ไม่เปลี่ยน
# ---------------------------------------------------------------------
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader

# ---------------------------------------------------------------------
#  Application source
#  dist/output.css ถูก build ไว้แล้วและ commit เข้ารีโป จึงไม่ต้องมี Node.js
#  ใน image ตอนแก้ไข style ให้รัน `npm run build:css` บนเครื่องพัฒนา
# ---------------------------------------------------------------------
COPY . /var/www/html/

RUN mkdir -p /var/www/html/storage/logs \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/storage

EXPOSE 80
