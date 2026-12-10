# ===== 1) 画面(Tailwind/Vite)をビルド =====
FROM node:20-slim AS assets
WORKDIR /app
COPY . .
RUN (npm ci || npm install) && npm run build

# ===== 2) 本体 =====
FROM php:8.3-cli
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction
COPY --from=assets /app/public/build ./public/build

# 改行コード(CRLF)対策 + 書き込み用フォルダ
RUN sed -i 's/\r$//' docker/start.sh \
    && chmod +x docker/start.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database \
    && chmod -R 777 storage bootstrap/cache database

# Render のHTTPS(プロキシ経由)を Laravel に正しく伝える
RUN echo "auto_prepend_file=/var/www/html/docker/proxy.php" > /usr/local/etc/php/conf.d/zz-proxy.ini

ENV APP_ENV=production APP_DEBUG=false PHP_CLI_SERVER_WORKERS=4
EXPOSE 10000
CMD ["docker/start.sh"]
