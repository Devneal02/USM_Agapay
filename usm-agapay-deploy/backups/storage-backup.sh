#!/usr/bin/env bash
#
# storage-backup.sh — USM Agapay MinIO bucket mirror (V6 §19.3)
#
# Uses mc mirror to replicate the attachments bucket into a timestamped
# directory on the host. Keeps 30 days of mirror snapshots and exits
# non-zero on any failure.
#
# Usage:  ./storage-backup.sh [output-dir]
# Env:    MINIO_ROOT_USER, MINIO_ROOT_PASSWORD, MINIO_ENDPOINT, AWS_BUCKET

set -euo pipefail

OUTPUT_DIR="${1:-/backups/storage}"
MC_ALIAS="${MC_ALIAS:-agapay}"
MINIO_ENDPOINT="${MINIO_ENDPOINT:-http://minio:9000}"
MINIO_USER="${MINIO_ROOT_USER:-agapay_minio}"
MINIO_PASSWORD="${MINIO_ROOT_PASSWORD:-Agapay_MinIO!2026}"
BUCKET_NAME="${AWS_BUCKET:-usm-agapay}"
MINIO_CONTAINER="${MINIO_CONTAINER:-deploy-minio-1}"
COMPOSE_FILE="${COMPOSE_FILE:-deploy/docker-compose.yml}"

mkdir -p "${OUTPUT_DIR}"

TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
SNAPSHOT_DIR="${OUTPUT_DIR}/${BUCKET_NAME}-${TIMESTAMP}"

echo "[storage-backup] Starting MinIO mirror of '${BUCKET_NAME}' at ${TIMESTAMP}"
echo "[storage-backup] Endpoint: ${MINIO_ENDPOINT}"
echo "[storage-backup] Snapshot: ${SNAPSHOT_DIR}"

mkdir -p "${SNAPSHOT_DIR}"

# Run the entire mirror pipeline inside the minio container — `mc` is
# already present in the image and has network access to localhost:9000.
docker exec \
    -e "MC_ALIAS=${MC_ALIAS}" \
    -e "MINIO_ENDPOINT=${MINIO_ENDPOINT}" \
    -e "MINIO_USER=${MINIO_USER}" \
    -e "MINIO_PASSWORD=${MINIO_PASSWORD}" \
    -e "BUCKET_NAME=${BUCKET_NAME}" \
    -e "SNAPSHOT_DIR_HOST=${SNAPSHOT_DIR}" \
    "${MINIO_CONTAINER}" \
    bash -c '
        set -euo pipefail
        mc alias set "${MC_ALIAS}" "${MINIO_ENDPOINT}" "${MINIO_USER}" "${MINIO_PASSWORD}" >/dev/null
        if ! mc ls "${MC_ALIAS}/${BUCKET_NAME}" >/dev/null 2>&1; then
            echo "[storage-backup] Bucket ${BUCKET_NAME} not present — nothing to mirror" >&2
            exit 1
        fi
        mc mirror --overwrite --remove "${MC_ALIAS}/${BUCKET_NAME}" "/tmp/snapshot"
    '

# Copy the mirrored snapshot out to the host.
echo "[storage-backup] Copying mirror to host: ${SNAPSHOT_DIR}"
docker cp "${MINIO_CONTAINER}:/tmp/snapshot/." "${SNAPSHOT_DIR}/"

# Verify the snapshot is non-empty.
FILE_COUNT=$(find "${SNAPSHOT_DIR}" -type f | wc -l)
if [[ "${FILE_COUNT}" -eq 0 ]]; then
    echo "[storage-backup] ERROR: Snapshot is empty: ${SNAPSHOT_DIR}" >&2
    exit 1
fi

echo "[storage-backup] Mirror complete: ${SNAPSHOT_DIR} (${FILE_COUNT} file(s))"

# Enforce 30-day retention on top-level snapshot directories.
DELETED=$(find "${OUTPUT_DIR}" -maxdepth 1 -type d -name "${BUCKET_NAME}-*" -mtime +30 -exec rm -rf {} + -print 2>/dev/null | wc -l)
if [[ "${DELETED}" -gt 0 ]]; then
    echo "[storage-backup] Pruned ${DELETED} snapshot(s) older than 30 days"
fi

echo "[storage-backup] OK"
