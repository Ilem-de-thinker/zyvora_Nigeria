#!/usr/bin/env bash
# Zyvora one-command backup script.
# Purpose: Safely back up the SQLite database and uploaded merchant media into storage/backups/.
# Usage:   ./scripts/backup.sh [optional_backup_dir]
# Note:    This repository stores SQLite at storage/database.sqlite and uploads at public/uploads/.
#          Override via DB_PATH and UPLOADS_PATH env vars if your host mounts data elsewhere.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DB_PATH="${DB_PATH:-${ROOT_DIR}/storage/database.sqlite}"
UPLOADS_PATH="${UPLOADS_PATH:-${ROOT_DIR}/public/uploads}"
BACKUP_DIR="${1:-${ROOT_DIR}/storage/backups}"
STAMP="$(date -u +%Y%m%d-%H%M%S)"
CREATED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
DB_OUT="${BACKUP_DIR}/zyvora-db-${STAMP}.sqlite"
UPLOADS_OUT="${BACKUP_DIR}/zyvora-uploads-${STAMP}.tar.gz"
META_OUT="${BACKUP_DIR}/last_backup.json"

if [[ ! -f "${DB_PATH}" ]]; then
  echo "Error: Database not found at ${DB_PATH}" >&2
  exit 1
fi

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}" 2>/dev/null || true

# Use SQLite online backup (via sqlite3 CLI or PHP PDO VACUUM INTO) so live WAL databases stay consistent.
if command -v sqlite3 >/dev/null 2>&1; then
  sqlite3 "${DB_PATH}" ".backup '${DB_OUT}'"
elif command -v php >/dev/null 2>&1; then
  php -r '$pdo = new PDO("sqlite:" . $argv[1]); $pdo->exec("VACUUM INTO " . $pdo->quote($argv[2]));' "${DB_PATH}" "${DB_OUT}"
else
  echo "Error: Neither sqlite3 nor php is available to perform a consistent SQLite backup." >&2
  exit 1
fi

if [[ -d "${UPLOADS_PATH}" ]]; then
  tar -czf "${UPLOADS_OUT}" -C "$(dirname "${UPLOADS_PATH}")" "$(basename "${UPLOADS_PATH}")"
else
  echo "Warning: Uploads directory not found at ${UPLOADS_PATH}; skipping archive." >&2
fi

DB_BYTES="$(wc -c < "${DB_OUT}" | tr -d ' ')"
UPLOADS_BYTES=0
UPLOADS_NAME=""
if [[ -f "${UPLOADS_OUT}" ]]; then
  UPLOADS_BYTES="$(wc -c < "${UPLOADS_OUT}" | tr -d ' ')"
  UPLOADS_NAME="$(basename "${UPLOADS_OUT}")"
fi

# Atomically record metadata so /admin/health displays the last successful backup.
cat > "${META_OUT}.tmp" <<EOF
{
  "created_at": "${CREATED_AT}",
  "db_file": "$(basename "${DB_OUT}")",
  "db_bytes": ${DB_BYTES},
  "uploads_file": "${UPLOADS_NAME}",
  "uploads_bytes": ${UPLOADS_BYTES}
}
EOF
mv "${META_OUT}.tmp" "${META_OUT}"

echo "Backup complete:"
echo "  Database: ${DB_OUT} (${DB_BYTES} bytes)"
if [[ -n "${UPLOADS_NAME}" ]]; then
  echo "  Uploads:  ${UPLOADS_OUT} (${UPLOADS_BYTES} bytes)"
fi
echo "  Metadata: ${META_OUT}"
