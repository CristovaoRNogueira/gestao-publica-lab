#!/usr/bin/env bash
set -euo pipefail

# Production Deployment Script for AWS Lightsail MVP

echo "🚀 Starting Deployment..."

COMMIT=${1:-main}

# 1. Fetch updates
echo "📥 Fetching latest code..."
git fetch origin

# Verify commit/branch exists
if ! git rev-parse --verify "${COMMIT}^{commit}" >/dev/null 2>&1; then
    echo "❌ Error: Branch or commit '$COMMIT' does not exist."
    exit 1
fi

echo "🔄 Checking out $COMMIT..."
git checkout "$COMMIT"

# If it's a branch, pull latest. If it's a hash, this is safely ignored.
if git show-ref --verify --quiet refs/heads/"$COMMIT"; then
    echo "⬇️ Pulling latest changes for branch $COMMIT..."
    git pull origin "$COMMIT"
fi

# 2. Rebuild images with production override
echo "🔨 Building containers..."
docker compose -f compose.yaml -f compose.production.yaml build workspace worker scheduler nginx

# 3. Bring up services
echo "🚀 Starting services..."
docker compose -f compose.yaml -f compose.production.yaml --profile worker up -d

# 4. Migrate database safely
echo "🗄️ Running migrations..."
docker compose -f compose.yaml -f compose.production.yaml exec -T workspace php artisan migrate --force

# 5. Optimize caches
echo "🧹 Optimizing caches..."
docker compose -f compose.yaml -f compose.production.yaml exec -T workspace php artisan optimize

# 6. Verify health
echo "🩺 Verifying health..."
./scripts/smoke-test-production.sh

echo "✅ Deployment finished successfully!"
