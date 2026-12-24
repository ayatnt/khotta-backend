FROM php:8.3-fpm-alpine

# تثبيت Nginx ومتطلبات PostgreSQL
RUN apk add --no-cache \
    nginx \
    curl \
    git \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql pgsql zip bcmath

# تثبيت Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# نسخ ملفات المشروع
COPY . .

# تثبيت الحزم
RUN composer install --no-dev --optimize-autoloader --no-interaction

# نسخ إعدادات Nginx التي أنشأناها
COPY nginx.conf /etc/nginx/nginx.conf

# ضبط الصلاحيات لمجلدات التخزين
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# المنفذ 10000
EXPOSE 10000

# تشغيل كل من PHP-FPM و Nginx معاً في نفس الحاوية
CMD sh -c "php-fpm -D && nginx -g 'daemon off;'"
