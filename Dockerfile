FROM php:8.3-apache

# Install ekstensi wajib PBL-OES (PostgreSQL PDO, GD + WebP/JPEG/PNG, EXIF)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_pgsql gd exif \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Konfigurasi PHP production (upload 10 MB, zona waktu WIB, keamanan session)
RUN printf "upload_max_filesize = 10M\npost_max_size = 16M\nmemory_limit = 256M\ndate.timezone = Asia/Jakarta\ndisplay_errors = Off\nlog_errors = On\nsession.cookie_httponly = 1\nsession.cookie_samesite = Lax\n" \
    > /usr/local/etc/php/conf.d/oes-production.ini

# Kunci DocumentRoot Apache ke folder public/ & blokir eksekusi PHP di /uploads/
RUN printf "<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
        Options -Indexes +FollowSymLinks\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    <Directory /var/www/html/public/uploads>\n\
        php_flag engine off\n\
        Options -ExecCGI -Indexes\n\
        <FilesMatch \"\\.(php|phtml|phar)$\">\n\
            Require all denied\n\
        </FilesMatch>\n\
    </Directory>\n\
    ErrorLog \${APACHE_LOG_DIR}/error.log\n\
    CustomLog \${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>\n" > /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html

# Gunakan config database cloud berbasis Environment Variable pada container
RUN cp /var/www/html/config/database.docker.php /var/www/html/config/database.php \
    && mkdir -p /var/www/html/public/uploads/presensi /var/www/html/public/uploads/jobdesk \
    && chown -R www-data:www-data /var/www/html/public/uploads \
    && chmod -R 775 /var/www/html/public/uploads

EXPOSE 8080

# Render menyediakan env PORT secara dinamis; sesuaikan port Apache saat startup
CMD ["sh", "-c", "PORT_VAL=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT_VAL}/g\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT_VAL}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
