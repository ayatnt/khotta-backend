FROM php:8.3-fpm-alpine

# تثبيت Nginx ومتطلبات قاعدة بيانات PostgreSQL
RUN apk add --no-cache \
    nginx \
    curl \
    git \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql pgsql zip bcmath

# تثبيت أداة Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# نسخ ملفات المشروع
COPY . .

# تثبيت حزم لارافيل للإنتاج
RUN composer install --no-dev --optimize-autoloader --no-interaction

# كتابة إعدادات Nginx تلقائياً داخل الحاوية (دون الحاجة لملف خارجي)
RUN printf '%s\n' \
    'worker_processes auto;' \
    'pid /run/nginx.pid;' \
    'events { worker_connections 1024; }' \
    'http {' \
    '    include /etc/nginx/mime.types;' \
    '    default_type application/octet-stream;' \
    '    server {' \
    '        listen 10000;' \
    '        server_name _;' \
    '        root /var/www/public;' \
    '        index index.php index.html;' \
    '        location / {' \
    '            try_files $uri $uri/ /index.php?$query_string;' \
    '        }' \
    '        location ~ \.php$ {' \
    '            fastcgi_pass 127.0.0.1:9000;' \
    '            fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;' \
    '            include fastcgi_params;' \
    '        }' \
    '    }' \
    '}' > /etc/nginx/nginx.conf

# ضبط الصلاحيات لمجلدات التخزين والكاش
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# المنفذ القياسي لمنصة Render
EXPOSE 10000

# تشغيل PHP-FPM وسيرفر Nginx معاً
CMD sh -c "php-fpm -D && nginx -g 'daemon off;'"
