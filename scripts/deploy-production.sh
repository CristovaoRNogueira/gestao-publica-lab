#!/usr/bin/env bash
set -Eeuo pipefail

# Production Deployment Script for AWS Lightsail MVP

echo "🚀 Starting Deployment..."

if [ $# -eq 0 ]; then
    echo "❌ Error: Commit SHA or branch name is required."
    echo "Usage: $0 <commit-sha-or-branch>"
    exit 1
fi

COMMIT=$1

AWS_CONFIG="compose.aws.local.yaml"
if [ ! -f "$AWS_CONFIG" ]; then
    echo "❌ Error: $AWS_CONFIG is missing. Deployment cannot proceed without AWS-specific configuration."
    exit 1
fi

COMPOSE_CMD="docker compose -f compose.yaml -f compose.production.yaml -f $AWS_CONFIG"

# A. PRÉ-VALIDAÇÃO
echo "📥 Fetching latest code..."
git fetch origin

if ! git rev-parse --verify "${COMMIT}^{commit}" >/dev/null 2>&1; then
    echo "❌ Error: Commit or branch '$COMMIT' does not exist."
    exit 1
fi

COMMIT_SHA=$(git rev-parse --verify "${COMMIT}^{commit}")
echo "🎯 Target commit: $COMMIT_SHA"

echo "🔄 Checking out target..."
git checkout "$COMMIT"

if git show-ref --verify --quiet refs/heads/"$COMMIT"; then
    echo "⬇️ Pulling latest changes for branch $COMMIT..."
    git pull origin "$COMMIT"
fi

# B. BACKUP
echo "📦 Calling official backup script..."
if [ -x "./scripts/backup-production.sh" ]; then
    ./scripts/backup-production.sh
else
    echo "❌ Error: ./scripts/backup-production.sh not found or not executable."
    exit 1
fi

# C. BUILD
echo "🔨 Building containers..."
$COMPOSE_CMD build workspace worker scheduler nginx storage-init

# D. STORAGE-INIT
echo "📂 Synchronizing public assets (storage-init)..."
$COMPOSE_CMD run --rm storage-init

echo "✅ Validating synchronization..."
SRC_HASH=$($COMPOSE_CMD run --rm --entrypoint sh storage-init -c "md5sum /opt/sgpc-public/build/manifest.json | awk '{print \$1}'")
DST_HASH=$($COMPOSE_CMD run --rm --entrypoint sh storage-init -c "md5sum /shared_public/build/manifest.json | awk '{print \$1}'")

if [ -z "$SRC_HASH" ] || [ "$SRC_HASH" != "$DST_HASH" ]; then
    echo "❌ Error: manifest.json hashes do not match or manifest is missing."
    exit 1
fi

SYMLINK_TARGET=$($COMPOSE_CMD run --rm --entrypoint sh storage-init -c "readlink /shared_public/storage")
if [ "$SYMLINK_TARGET" != "../storage/app/public" ]; then
    echo "❌ Error: public/storage symlink does not point to ../storage/app/public."
    exit 1
fi
echo "✅ Synchronization verified."

# E. CONTAINERS
echo "🚀 Starting services..."
$COMPOSE_CMD --profile worker up -d

echo "🔄 Reloading Nginx to prevent stale upstream IPs..."
$COMPOSE_CMD up -d --force-recreate nginx

# F. MIGRATIONS
echo "🗄️ Checking for pending migrations..."
MIGRATION_STATUS=$($COMPOSE_CMD exec -T workspace php artisan migrate:status || true)
if echo "$MIGRATION_STATUS" | grep -q "Pending"; then
    echo "⚠️ Pending migrations detected. Running migrations..."
    $COMPOSE_CMD exec -T workspace php artisan migrate --force
else
    echo "✅ No pending migrations."
fi

# G. OPTIMIZE
echo "🧹 Optimizing caches..."
$COMPOSE_CMD exec -T workspace php artisan optimize

# H. HEALTH CHECK / SMOKE TEST
echo "🩺 Verifying health..."
./scripts/smoke-test-production.sh

echo "✅ Deployment finished successfully!"
