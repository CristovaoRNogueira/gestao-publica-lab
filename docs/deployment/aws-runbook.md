# AWS Production Runbook

This runbook provides the operational commands and procedures for managing the Gestão Pública Lab on AWS Lightsail.

## 1. Bootstrap
Before the first deploy, prepare the server environment:
- Provision Ubuntu 24.04 on Lightsail.
- Install Docker Engine and Docker Compose.
- Clone the repository into `/opt/gestao-publica-lab`.
- Copy `.env.example` to `.env` and configure production values.

**CRITICAL PRODUCTION REQUIREMENTS:**
- `APP_URL=https://DOMINIO_REAL` (You MUST set this to the real domain. `http://localhost:8080` is only a template and MUST NOT remain in production).
- `SESSION_SECURE_COOKIE=true` (Must be enabled when HTTPS is active).
- `APP_KEY` must be generated.

### Database Bootstrap (First Deploy Only)
After the very first deployment, the database schema will be created but catalogs will be empty. Run the following idempotent seeders to populate the required catalogs. Do NOT run the default DatabaseSeeder in production as it creates demonstration users.

```bash
docker compose -f compose.yaml -f compose.production.yaml exec -T workspace php artisan db:seed --class=PermissionCatalogSeeder --force
docker compose -f compose.yaml -f compose.production.yaml exec -T workspace php artisan db:seed --class=PlatformPermissionCatalogSeeder --force
```

## 2. Deploy
To deploy a new version from the main branch:
```bash
./scripts/deploy-production.sh main
```
This script will safely pull, rebuild, apply migrations, and verify the health of the application.

## 3. Rollback
In case of a critical failure during a deploy:
1. Identify the previous stable commit hash.
2. Run the deployment script with that hash:
```bash
./scripts/deploy-production.sh <stable_commit_hash>
```
3. If migrations were destructive and cause issues, restore the database from the pre-deploy backup. Restore is a DESTRUCTIVE operation, confirm before proceeding:
```bash
docker compose -f compose.yaml -f compose.production.yaml stop workspace
# Use the real backup filename instead of latest.sql.gz
gunzip -c storage/app/private/backups/backup_gestao_publica_lab_YYYY-MM-DD_HH-MM-SS.sql.gz | docker compose -f compose.yaml -f compose.production.yaml exec -T postgres psql -U gestao_publica_lab gestao_publica_lab
docker compose -f compose.yaml -f compose.production.yaml start workspace
```

## 4. Backup & Restore
Backups are triggered daily by the Laravel Scheduler. To trigger manually:
```bash
./scripts/backup-production.sh
```
> **⏳ Configurar destino externo de backup:** Currently backups are stored locally (`BACKUP_DISK=local`). For production safety, configure an external destination (e.g. S3).
To test restoration:
```bash
# Create temporary database
docker compose exec postgres psql -U gestao_publica_lab -c "CREATE DATABASE restore_test;"
# Restore dump
gunzip -c storage/app/private/backups/<filename>.sql.gz | docker compose exec -T postgres psql -U gestao_publica_lab restore_test
```

## 5. Health & Logs
Check application health:
```bash
./scripts/smoke-test-production.sh
```
View logs for all services:
```bash
docker compose -f compose.yaml -f compose.production.yaml logs --tail=100 -f
```

## 6. Restart Services
To safely restart all services without losing data:
```bash
docker compose -f compose.yaml -f compose.production.yaml restart
```
To restart only the queue worker (e.g., after changing job logic without full deploy):
```bash
docker compose -f compose.yaml -f compose.production.yaml restart worker
```

## 7. Troubleshooting
- **OOM (Out of Memory)**: Check `dmesg -T | grep -i oom`. If the PostgreSQL or Workspace container was killed, consider upgrading the Lightsail instance RAM or increasing swap.
- **Queue not processing**: Verify the worker is running: `docker compose ps worker`. Check logs: `docker compose logs worker`.
- **Nginx 502 Bad Gateway**: The workspace container might be down or not responding. Check: `docker compose logs workspace`.
