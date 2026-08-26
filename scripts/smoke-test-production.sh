#!/usr/bin/env bash
set -Eeuo pipefail

echo "🩺 Running Production Smoke Tests..."

AWS_CONFIG="compose.aws.local.yaml"
if [ ! -f "$AWS_CONFIG" ]; then
    echo "❌ Error: $AWS_CONFIG is missing."
    exit 1
fi

COMPOSE_CMD="docker compose -f compose.yaml -f compose.production.yaml -f $AWS_CONFIG"

# Check if containers are running
for service in workspace nginx postgres valkey worker scheduler; do
    STATUS=$($COMPOSE_CMD ps -q $service || true)
    if [ -z "$STATUS" ]; then
        echo "❌ Error: $service is not running!"
        exit 1
    else
        echo "✅ $service is running."
    fi
done

echo "⏳ Waiting for healthchecks to pass..."
# Wait up to 30 seconds for workspace to be healthy
for i in {1..30}; do
    HEALTH=$(docker inspect --format='{{json .State.Health.Status}}' $($COMPOSE_CMD ps -q workspace) 2>/dev/null || echo '"unknown"')
    if [ "$HEALTH" = '"healthy"' ]; then
        echo "✅ workspace is healthy."
        break
    elif [ "$HEALTH" = '"unhealthy"' ]; then
        echo "❌ Error: workspace is unhealthy."
        exit 1
    fi
    sleep 1
    if [ $i -eq 30 ]; then
        echo "❌ Error: Timeout waiting for workspace healthcheck."
        exit 1
    fi
done

# Wait up to 30 seconds for nginx to be healthy
for i in {1..30}; do
    HEALTH=$(docker inspect --format='{{json .State.Health.Status}}' $($COMPOSE_CMD ps -q nginx) 2>/dev/null || echo '"unknown"')
    if [ "$HEALTH" = '"healthy"' ]; then
        echo "✅ nginx is healthy."
        break
    elif [ "$HEALTH" = '"unhealthy"' ]; then
        echo "❌ Error: nginx is unhealthy."
        exit 1
    fi
    sleep 1
    if [ $i -eq 30 ]; then
        echo "❌ Error: Timeout waiting for nginx healthcheck."
        exit 1
    fi
done

echo "🌐 Testing HTTP response on localhost ( / )..."
HTTP_STATUS=$(curl -k -o /dev/null -s -w "%{http_code}\n" -H 'Host: sgpc.crnsistemas.com.br' https://127.0.0.1/ || true)

if [ "$HTTP_STATUS" -eq 200 ] || [ "$HTTP_STATUS" -eq 301 ] || [ "$HTTP_STATUS" -eq 302 ]; then
    echo "✅ Application responded with $HTTP_STATUS on /"
else
    echo "❌ Application did not respond correctly on /. Status code: $HTTP_STATUS"
    exit 1
fi

echo "🌐 Testing /login route..."
LOGIN_STATUS=$(curl -k -o /dev/null -s -w "%{http_code}\n" -H 'Host: sgpc.crnsistemas.com.br' https://127.0.0.1/login || true)
if [ "$LOGIN_STATUS" -eq 200 ] || [ "$LOGIN_STATUS" -eq 301 ] || [ "$LOGIN_STATUS" -eq 302 ]; then
    echo "✅ Application responded with $LOGIN_STATUS on /login"
else
    echo "❌ Application did not respond correctly on /login. Status code: $LOGIN_STATUS"
    exit 1
fi

echo "🌐 Testing non-existent route for 404..."
NOTFOUND_STATUS=$(curl -k -o /dev/null -s -w "%{http_code}\n" -H 'Host: sgpc.crnsistemas.com.br' https://127.0.0.1/non-existent-route-12345 || true)
if [ "$NOTFOUND_STATUS" -eq 404 ]; then
    echo "✅ Application responded with 404 on non-existent route"
else
    echo "❌ Application did not respond with 404 on non-existent route. Status code: $NOTFOUND_STATUS"
    exit 1
fi

echo "✅ All smoke tests passed."
