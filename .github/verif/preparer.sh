set -e
mkdir -p storage/framework/{sessions,views,cache/data} storage/logs
touch /tmp/demo.sqlite
printf 'APP_NAME=ComptaFlow\nAPP_ENV=local\nAPP_DEBUG=true\nAPP_URL=http://127.0.0.1:8000\nAPP_KEY=\nDB_CONNECTION=sqlite\nDB_DATABASE=/tmp/demo.sqlite\nSESSION_DRIVER=file\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\nMAIL_MAILER=array\nAPP_LOCALE=fr\n' > .env
php artisan key:generate --force
php artisan migrate --force > /tmp/migrate.log 2>&1 || { tail -30 /tmp/migrate.log; exit 1; }
if [ -f .github/verif/demo.php ]; then php .github/verif/demo.php; fi
PHP_CLI_SERVER_WORKERS=4 nohup php artisan serve --host=127.0.0.1 --port=8000 > /tmp/serve.log 2>&1 &
mkdir -p /tmp/pw sorties && cd /tmp/pw && npm init -y >/dev/null && npm i playwright-core --no-audit --no-fund >/dev/null
sleep 2; curl -s -o /dev/null -w 'guide %{http_code}\n' http://127.0.0.1:8000/guide
cd "$GITHUB_WORKSPACE"; tail -5 /tmp/migrate.log
grep -hE "ERROR" storage/logs/*.log | cut -c1-900 | tail -3
