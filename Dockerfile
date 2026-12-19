# ---------- Tahap 1: build frontend Vue ----------
FROM node:22-alpine AS frontend
WORKDIR /app/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
# vite.config.js menulis hasil build ke ../public  ->  /app/public
RUN npm run build

# ---------- Tahap 2: PHP + Apache ----------
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql gd exif \
 && rm -rf /var/lib/apt/lists/*

# mod_rewrite + izinkan .htaccess di folder web, sembunyikan versi server
COPY docker/apache.conf /etc/apache2/conf-available/kas-donasi.conf
RUN a2enmod rewrite headers && a2enconf kas-donasi

COPY docker/php.ini /usr/local/etc/php/conf.d/kas-donasi.ini

WORKDIR /var/www/html
COPY --from=frontend /app/public/ ./
COPY api/ ./api/
RUN rm -f api/config.php \
 && mkdir -p /var/www/storage/bukti \
 && chown -R www-data:www-data /var/www/storage

# Foto/nota disimpan di luar folder web; pasang volume di sini
ENV UPLOAD_DIR=/var/www/storage/bukti \
    TZ=Asia/Jakarta
VOLUME ["/var/www/storage/bukti"]

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/api/me") === false ? 1 : 0);'
