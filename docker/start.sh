#!/bin/sh
set -e
cd /var/www/html

# 無料プランは再起動のたびにデータが消えるため、起動のたびにデータベースを作り直す
mkdir -p database
touch database/database.sqlite

# APP_KEY が未設定なら起動ごとに自動生成(再起動でログアウトされるが、デモ用なので問題なし)
if [ -z "$APP_KEY" ]; then
    export APP_KEY="$(php artisan key:generate --show)"
fi

php artisan migrate --force
php artisan kintai:create-demo-admin

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
