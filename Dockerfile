FROM php:8.3-cli-alpine

# تثبيت المتطلبات الضرورية لقاعدة بيانات PostgreSQL
RUN apk add --no-cache \
    curl \
    git \
    libpq-dev \
    libzip-dev \
    zip \
    unzip

# تثبيت امتدادات PHP الخاصة بقاعدة البيانات
RUN docker-php-ext-install pdo pdo_pgsql pgsql zip bcmath

# تثبيت أداة Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# نسخ ملفات المشروع
COPY . .

# تثبيت الحزم للإنتاج
RUN composer install --no-dev --optimize-autoloader --no-interaction

# ضبط صلاحيات مجلدات التخزين
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# تحديد المنفذ الافتراضي لـ Render
EXPOSE 10000

# تشغيل الميجريشن وفتح السيرفر فوراً على المنفذ المطلوب
CMD sh -c "php artisan config:clear && (php artisan migrate --force || true) && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"
# ضبط الصلاحيات لمجلدات التخزين
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# تحديد السكربت الذي سيعمل عند تشغيل الحاوية
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
