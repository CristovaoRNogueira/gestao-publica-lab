#!/usr/bin/env bash
set -e

echo "📦 Running Database Backup..."

# Trigger the backup command inside the container
docker compose -f compose.yaml -f compose.production.yaml exec -T workspace php artisan app:backup-db

echo "🔍 Verifying backup existence..."
docker compose -f compose.yaml -f compose.production.yaml exec -T workspace ls -lh storage/app/private/backups/

echo "✅ Backup operational check complete."
