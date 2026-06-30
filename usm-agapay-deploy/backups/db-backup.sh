#!/usr/bin/env bash
#
# db-backup.sh — USM Agapay SQL Server full backup (V6 §19.3)
#
# Runs sqlcmd BACKUP DATABASE inside the `sqlserver` container, then copies
# the resulting .bak file to a timestamped path on the host. Keeps 30 days
# of backups and exits non-zero on any failure.
#
# Usage:  ./db-backup.sh [output-dir]
# Env:    MSSQL_SA_PASSWORD, DB_DATABASE  (defaults to deploy/.env values)

set -euo pipefail

OUTPUT_DIR="${1:-/backups/db}"
DB_NAME="${DB_DATABASE:-USM_Agapay}"
SA_PASSWORD="${MSSQL_SA_PASSWORD:-Agapay_Strong!2026}"
COMPOSE_FILE="${COMPOSE_FILE:-deploy/docker-compose.yml}"
SQLCMD="/opt/mssql-tools18/bin/sqlcmd"
SQLSERVER_CONTAINER="deploy-sqlserver-1"

mkdir -p "${OUTPUT_DIR}"

TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
BAK_FILE="/var/opt/mssql/backup/${DB_NAME}_${TIMESTAMP}.bak"
HOST_FILE="${OUTPUT_DIR}/${DB_NAME}_${TIMESTAMP}.bak"

echo "[db-backup] Starting SQL Server full backup of '${DB_NAME}' at ${TIMESTAMP}"

# 1. Run BACKUP DATABASE inside the sqlserver container.
#    -C trusts the server certificate; -b aborts on error.
docker exec \
    -e "ACCEPT_EULA=Y" \
    "${SQLSERVER_CONTAINER}" \
    "${SQLCMD}" \
        -S localhost \
        -U sa \
        -P "${SA_PASSWORD}" \
        -C \
        -b \
        -Q "BACKUP DATABASE [${DB_NAME}] TO DISK = N'${BAK_FILE}' WITH INIT, FORMAT, COMPRESSION, NAME = N'${DB_NAME}-full-${TIMESTAMP}', STATS = 10"

# 2. Copy the .bak file out of the container to the host.
echo "[db-backup] Copying ${BAK_FILE} -> ${HOST_FILE}"
docker cp "${SQLSERVER_CONTAINER}:${BAK_FILE}" "${HOST_FILE}"

# 3. Verify the file exists and is non-empty on host.
if [[ ! -s "${HOST_FILE}" ]]; then
    echo "[db-backup] ERROR: Backup file missing or empty: ${HOST_FILE}" >&2
    exit 1
fi

HOST_SIZE=$(stat -c%s "${HOST_FILE}" 2>/dev/null || stat -f%z "${HOST_FILE}")
echo "[db-backup] Backup complete: ${HOST_FILE} (${HOST_SIZE} bytes)"

# 4. Enforce 30-day retention.
DELETED=$(find "${OUTPUT_DIR}" -maxdepth 1 -type f -name "${DB_NAME}_*.bak" -mtime +30 -delete -print | wc -l)
if [[ "${DELETED}" -gt 0 ]]; then
    echo "[db-backup] Pruned ${DELETED} backup(s) older than 30 days"
fi

echo "[db-backup] OK"
