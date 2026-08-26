#!/usr/bin/env bash
set -Eeuo pipefail

echo "📦 Running Database Backup..."

AWS_CONFIG="compose.aws.local.yaml"
if [ ! -f "$AWS_CONFIG" ]; then
    echo "❌ Error: $AWS_CONFIG is missing."
    exit 1
fi

COMPOSE_CMD="docker compose -f compose.yaml -f compose.production.yaml -f $AWS_CONFIG"

mkdir -p ./storage/app/private/backups

TIMESTAMP=$(date +"%Y-%m-%d_%H-%M-%S")
BACKUP_FILE="./storage/app/private/backups/backup_gestao_publica_lab_${TIMESTAMP}.sql.gz"

echo "💾 Extracting dump directly from postgres container..."
# Use pg_dump inside the postgres container and gzip on the host
$COMPOSE_CMD exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip > "$BACKUP_FILE"

echo "🔍 Verifying backup existence and integrity..."
if [ ! -f "$BACKUP_FILE" ]; then
    echo "❌ Backup file not found: $BACKUP_FILE"
    exit 1
fi

if ! gzip -t "$BACKUP_FILE"; then
    echo "❌ Backup file integrity check failed (gzip -t)."
    rm -f "$BACKUP_FILE"
    exit 1
fi

echo "✅ Backup operational check complete: $BACKUP_FILE"
