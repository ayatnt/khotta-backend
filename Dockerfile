# استخدام صورة PHP 8.2 الخفيفة المبنية على Alpine Linux
FROM php:8.2-fpm-alpine

# تثبيت الحزم والمتطلبات الأساسية ومحرك Nginx
RUN apk add --no-cache \
    nginx \
    curl \
    git \
    libpq-dev \
    libzip-dev \
    zip \
    unzip

# تثبيت امتدادات PHP لقاعدة بيانات PostgreSQL و لارافيل
RUN docker-php-ext-install pdo pdo_pgsql pgsql zip bcmath opcache

# تثبيت أداة Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# تحديد مسار العمل
WORKDIR /var/www

# نسخ كود المشروع
COPY . .

# تثبيت حزم PHP المعتمدة للإنتاج
RUN composer install --no-dev --optimize-autoloader --no-interaction

# نسخ إعدادات Nginx وسكربت التشغيل
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# ضبط الصلاحيات لمجلدات التخزين
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# تحديد السكربت الذي سيعمل عند تشغيل الحاوية
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]