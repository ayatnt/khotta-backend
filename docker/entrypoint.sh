#!/bin/sh

# 1. ضبط المنفذ الخاص بـ Render ديناميكياً
export PORT=${PORT:-10000}
sed -i "s/PORT_PLACEHOLDER/$PORT/g" /etc/nginx/http.d/default.conf

# 2. تحسين أداء لارافيل للإنتاج
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 3. تشغيل الميجريشن تلقائياً لإنشاء الجداول في PostgreSQL
php artisan migrate --force

# 4. تشغيل PHP-FPM وسيرفر Nginx
php-fpm -D
nginx -g "daemon off;"