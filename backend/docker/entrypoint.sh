#!/usr/bin/env bash
set -e

host="${DB_HOST:-db}"
port="${DB_PORT:-3306}"

echo "Waiting for MySQL at ${host}:${port} ..."
for _ in $(seq 1 60); do
    if php -r '
        $h = getenv("DB_HOST") ?: "db";
        $p = getenv("DB_PORT") ?: "3306";
        $u = getenv("DB_USER") ?: "root";
        $w = getenv("DB_PASSWORD") ?: "";
        try { new PDO("mysql:host=$h;port=$p", $u, $w); exit(0); }
        catch (Throwable $e) { exit(1); }
    '; then
        echo "MySQL is ready."
        break
    fi
    sleep 2
done

echo "Running migrations ..."
php yii migrate --interactive=0

exec "$@"
