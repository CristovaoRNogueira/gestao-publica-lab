#!/usr/bin/env bash
set -e

echo "🩺 Running Production Smoke Tests..."

# Check if containers are running
for service in workspace nginx postgres valkey worker scheduler; do
    STATUS=$(docker compose -f compose.yaml -f compose.production.yaml ps -q $service)
    if [ -z "$STATUS" ]; then
        echo "❌ Error: $service is not running!"
        exit 1
    else
        echo "✅ $service is running."
    fi
done

# Check the /up endpoint locally through nginx (assuming it listens on 8080 or port 80 depending on mapping)
# For smoke test within the server, we can query localhost (port 80) which is mapped in compose for production
echo "🌐 Testing HTTP response on localhost..."
HTTP_STATUS=$(curl -o /dev/null -s -w "%{http_code}\n" http://127.0.0.1:80/up || true)

if [ "$HTTP_STATUS" -eq 200 ] || [ "$HTTP_STATUS" -eq 301 ] || [ "$HTTP_STATUS" -eq 302 ]; then
    echo "✅ Application responded with $HTTP_STATUS on /up"
else
    echo "❌ Application did not respond correctly on /up. Status code: $HTTP_STATUS"
    exit 1
fi

echo "✅ All smoke tests passed."
