# syntax=docker/dockerfile:1
#
# ระบบจองรถออนไลน์ วิทยาลัยอาชีวศึกษาอุตรดิตถ์ — Docker image
#
#   target "app" : PHP-FPM 8.3 (Laravel) รันด้วยผู้ใช้ www-data (ไม่ใช่ root)
#   target "web" : nginx (unprivileged) เสิร์ฟไฟล์ static และส่ง PHP ต่อให้ app
#
# ห้ามใส่รหัสผ่าน/คีย์ในไฟล์นี้ — ค่าจริงอยู่ในไฟล์ .env (ไม่ถูกคัดลอกเข้า image)

ARG PHP_IMAGE=php:8.3.36-fpm-alpine3.24
ARG NODE_IMAGE=node:22.23.5-alpine3.24
ARG COMPOSER_IMAGE=composer:2.11.3
ARG NGINX_IMAGE=nginxinc/nginx-unprivileged:1.30.5-alpine3.24

FROM ${COMPOSER_IMAGE} AS composer

# ---------------------------------------------------------------------------
# base: PHP + extension ที่ Laravel และ maatwebsite/excel (PhpSpreadsheet) ต้องใช้
# ---------------------------------------------------------------------------
FROM ${PHP_IMAGE} AS base

RUN set -eux; \
    apk add --no-cache libpng libjpeg-turbo freetype libzip sqlite fcgi tzdata; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS libpng-dev libjpeg-turbo-dev freetype-dev libzip-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" gd zip opcache; \
    apk del .build-deps; \
    rm -rf /tmp/* /var/cache/apk/*

ENV TZ=Asia/Bangkok
WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# vendor: ติดตั้งแพ็กเกจ PHP (ไม่รวม dev)
# ---------------------------------------------------------------------------
FROM base AS vendor
COPY --from=composer /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ---------------------------------------------------------------------------
# assets: build หน้าเว็บ (Vite + Tailwind) — Tailwind สแกน view ใน vendor ด้วย
# ---------------------------------------------------------------------------
FROM ${NODE_IMAGE} AS assets
WORKDIR /var/www/html
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# ---------------------------------------------------------------------------
# app: image สำหรับรัน (PHP-FPM)
# ---------------------------------------------------------------------------
FROM base AS app

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
COPY docker/bin/ /usr/local/bin/
# ลบ \r (ไฟล์ที่แก้บน Windows) ไม่อย่างนั้นสคริปต์จะรันไม่ได้: "exec ... no such file or directory"
RUN set -eux; \
    sed -i 's/\r$//' /usr/local/bin/app-entrypoint /usr/local/bin/db-backup /usr/local/bin/db-import \
        /usr/local/etc/php/conf.d/zz-app.ini /usr/local/etc/php-fpm.d/zz-app.conf; \
    chmod 0755 /usr/local/bin/app-entrypoint /usr/local/bin/db-backup /usr/local/bin/db-import

COPY --from=vendor /var/www/html /var/www/html
COPY --from=assets /var/www/html/public/build /var/www/html/public/build

# โฟลเดอร์ที่แอปต้องเขียนได้: storage, bootstrap/cache และ /data (ไฟล์ฐานข้อมูล SQLite)
RUN set -eux; \
    rm -rf storage/logs/* storage/framework/cache/* storage/framework/sessions/* storage/framework/views/* storage/framework/testing; \
    mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
             storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /data; \
    chown -R www-data:www-data storage bootstrap/cache /data; \
    chmod -R ug+rwX storage bootstrap/cache /data

USER www-data

ENV DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite

VOLUME ["/data", "/var/www/html/storage"]
EXPOSE 9000

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm", "--nodaemonize"]

# ---------------------------------------------------------------------------
# web: nginx (รันด้วยผู้ใช้ nginx, ฟังพอร์ต 8080 ภายในคอนเทนเนอร์)
# ---------------------------------------------------------------------------
FROM ${NGINX_IMAGE} AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
USER root
RUN sed -i 's/\r$//' /etc/nginx/conf.d/default.conf
USER nginx
COPY --from=app /var/www/html/public /var/www/html/public
EXPOSE 8080
