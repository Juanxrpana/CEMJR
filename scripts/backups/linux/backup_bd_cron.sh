#!/usr/bin/env bash
# ===========================================================================
# backup_bd_cron.sh
# ===========================================================================
# Respaldo de las bases MariaDB de CEMJR alineado con el cron del backup MIDI:
#   1. mysqldump consistente (--single-transaction)
#   2. verificación de que el volcado no esté vacío y tenga tablas
#   3. gzip -9
#   4. SHA-256 de cada artefacto
#   5. subida a rclone con --checksum y verificación posterior
#
# Uso:
#   /ruta/al/proyecto/scripts/backups/linux/backup_bd_cron.sh
#
# Variables opcionales en .env:
#   BACKUP_DIR=/ruta/local/de/respaldos
#   RCLONE_REMOTE=midi-crypt
#   RCLONE_BD_PATH=midi/db
#   RETENTION_DAYS=30
#   MYSQLDUMP_BIN=/usr/bin/mysqldump
#   RCLONE_BIN=/usr/bin/rclone
# ===========================================================================

set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../../.." && pwd)"
ENV_FILE="${ENV_FILE:-$PROJECT_ROOT/.env}"

log() {
    printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

fail() {
    log "ERROR: $*" >&2
    exit 1
}

[[ -f "$ENV_FILE" ]] || fail "No existe el archivo .env: $ENV_FILE"

# El .env puede tener saltos de línea Windows; se limpian al cargarlo.
set -a
# shellcheck disable=SC1090
source <(tr -d '\r' < "$ENV_FILE")
set +a

: "${DB_HOST:?Falta DB_HOST en .env}"
: "${DB_USER:?Falta DB_USER en .env}"
: "${DB_NAME:?Falta DB_NAME en .env}"
: "${DB_NAME_SEGURITY:?Falta DB_NAME_SEGURITY en .env}"

BACKUP_DIR="${BACKUP_DIR:-$PROJECT_ROOT/database/respaldos}"
BACKUP_DIR="${BACKUP_DIR%/}"
mkdir -p "$BACKUP_DIR"

MYSQLDUMP_BIN="${MYSQLDUMP_BIN:-$(command -v mysqldump || true)}"
RCLONE_BIN="${RCLONE_BIN:-$(command -v rclone || true)}"
[[ -n "$MYSQLDUMP_BIN" && -x "$MYSQLDUMP_BIN" ]] || fail "No se encontró mysqldump."
[[ -n "$RCLONE_BIN" && -x "$RCLONE_BIN" ]] || fail "No se encontró rclone."

RCLONE_REMOTE="${RCLONE_REMOTE:-midi-crypt}"
RCLONE_BD_PATH="${RCLONE_BD_PATH:-midi/db}"
REMOTE="${RCLONE_REMOTE}:${RCLONE_BD_PATH}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"

export MYSQL_PWD="${DB_PASS:-}"
MYSQL_ARGS=(-h "$DB_HOST" -u "$DB_USER")
# Si el .env define DB_SSL_CA, la cuenta puede exigir SSL (REQUIRE SSL).
if [[ -n "${DB_SSL_CA:-}" ]]; then
    MYSQL_ARGS+=(--ssl --ssl-ca="$DB_SSL_CA")
fi

log "Carpeta local: $BACKUP_DIR"
log "Destino nube: $REMOTE"

timestamp="$(date '+%Y-%m-%d_%H-%M-%S')"
prefix="cemjr"
tmpdir="$(mktemp -d "${TMPDIR:-/tmp}/cemjr_bd_XXXXXX")"

cleanup() {
    rm -rf "$tmpdir"
    unset MYSQL_PWD
}
trap cleanup EXIT

dump_db() {
    local db="$1"
    local salida="$2"

    log "Volcando $db..."
    if ! "$MYSQLDUMP_BIN" "${MYSQL_ARGS[@]}" \
        --single-transaction --quick --routines --triggers --events \
        --default-character-set=utf8mb4 "$db" >"$salida"; then
        fail "mysqldump falló para $db."
    fi

    [[ -s "$salida" ]] || fail "El volcado de $db está vacío."
    grep -q 'CREATE TABLE' "$salida" || fail "El volcado de $db no contiene tablas."
}

dump_db "$DB_NAME" "$tmpdir/${prefix}_bd_${timestamp}.sql"
dump_db "$DB_NAME_SEGURITY" "$tmpdir/${prefix}_segurity_${timestamp}.sql"

log "Comprimiendo y calculando SHA-256..."
for sql in "$tmpdir"/*.sql; do
    gzip -9 -c "$sql" >"$sql.gz"
    gzip -t "$sql.gz" || fail "El gzip quedó corrupto: $sql.gz"
    rm -f "$sql"

    base="$(basename "$sql.gz")"
    (
        cd "$tmpdir"
        sha256sum "$base" >"$base.sha256"
    )
done

log "Guardando copia local en $BACKUP_DIR..."
for artefacto in "$tmpdir"/*.gz "$tmpdir"/*.sha256; do
    cp -f "$artefacto" "$BACKUP_DIR/"
done

# Verificación local del checksum.
for checksum in "$BACKUP_DIR"/${prefix}_*.sha256; do
    [[ -f "$checksum" ]] || continue
    (
        cd "$BACKUP_DIR"
        sha256sum -c "$(basename "$checksum")" >/dev/null
    ) || fail "El checksum local no coincide: $(basename "$checksum")"
done

log "Subiendo a $REMOTE..."
"$RCLONE_BIN" copy "$tmpdir" "$REMOTE" \
    --checksum --include "cemjr_*" -v

log "Verificando la copia en la nube..."
# Solo se comparan los archivos de CEMJR; el mismo remoto también contiene
# los respaldos MIDI y no deben contarse como diferencias.
"$RCLONE_BIN" check "$tmpdir" "$REMOTE" \
    --checksum --include "cemjr_*" --one-way \
    || fail "rclone check falló: la copia en la nube no coincide."

# Retención local. La nube se deja intacta para no borrar por error.
find "$BACKUP_DIR" -maxdepth 1 -type f \
    \( -name "${prefix}_bd_*.sql.gz" -o -name "${prefix}_bd_*.sql.gz.sha256" \
       -o -name "${prefix}_segurity_*.sql.gz" -o -name "${prefix}_segurity_*.sql.gz.sha256" \) \
    -mtime +"$RETENTION_DAYS" -delete

log "Respaldo de BD completado correctamente."
exit 0
