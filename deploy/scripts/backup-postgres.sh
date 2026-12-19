#!/usr/bin/env bash
set -euo pipefail

# ASTRA Automated Daily PostgreSQL Backup Script (Cron: 0 2 * * *)
TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/astra}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
CONTAINER="${PG_CONTAINER:-astra_pg_prod}"
DB_NAME="${DB_DATABASE:-astra}"
DB_USER="${DB_USERNAME:-astra}"

mkdir -p "${BACKUP_DIR}"
OUT_FILE="${BACKUP_DIR}/astra_${TIMESTAMP}.sql.gz"

echo "[ASTRA Backup] Starting dump of ${DB_NAME} at ${TIMESTAMP}..."
docker exec "${CONTAINER}" pg_dump -U "${DB_USER}" -d "${DB_NAME}" --no-owner --format=plain | gzip -9 > "${OUT_FILE}"

# Verify archive integrity
gzip -t "${OUT_FILE}"
echo "[ASTRA Backup] Verified archive: ${OUT_FILE} ($(du -h "${OUT_FILE}" | cut -f1))"

# Prune backups older than retention window
find "${BACKUP_DIR}" -name "astra_*.sql.gz" -type f -mtime "+${RETENTION_DAYS}" -delete
echo "[ASTRA Backup] Cleanup complete (retention=${RETENTION_DAYS} days)."
