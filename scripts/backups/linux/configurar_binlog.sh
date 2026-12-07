#!/usr/bin/env bash
# Activa el Binary Log de MariaDB/MySQL para habilitar los respaldos
# diferenciales e incrementales del módulo de mantenimiento.
#
# Uso (como root o con sudo):
#   sudo bash scripts/backups/linux/configurar_binlog.sh
#
# Después de ejecutarlo hay que reiniciar MariaDB y generar un respaldo
# completo nuevo para que quede el punto de control (checkpoint) inicial.
set -Eeuo pipefail
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/backup_common.sh"

config_file="${MYSQL_CONFIG_FILE_LINUX:-}"
if [[ -z "$config_file" ]]; then
    # Debian/Ubuntu con MySQL o MariaDB, y aaPanel.
    for candidate in \
        /etc/mysql/mariadb.conf.d/50-server.cnf \
        /etc/mysql/mysql.conf.d/mysqld.cnf \
        /etc/mysql/my.cnf \
        /etc/my.cnf \
        /www/server/mysql/etc/my.cnf; do
        if [[ -f "$candidate" ]]; then
            config_file="$candidate"
            break
        fi
    done
fi
if [[ -z "$config_file" || ! -f "$config_file" ]]; then
    echo "ERROR: No se encontro MYSQL_CONFIG_FILE_LINUX ni una configuracion MySQL conocida." >&2
    echo "Indique el archivo manualmente, por ejemplo:" >&2
    echo "  sudo MYSQL_CONFIG_FILE_LINUX=/etc/mysql/mariadb.conf.d/50-server.cnf bash $0" >&2
    exit 1
fi

prefix="${MYSQL_BINLOG_PREFIX:-mysql-bin}"
backup_file="${config_file}.backup.$(date '+%Y%m%d_%H%M%S')"
echo "Configuracion: $config_file"
echo "Copia: $backup_file"
sudo cp "$config_file" "$backup_file"

if grep -Eiq '^[[:space:]]*log[-_]bin[[:space:]]*=' "$config_file"; then
    echo "Ya existe una configuracion log-bin. No se duplicaron parametros."
else
    if grep -Eiq '^[[:space:]]*skip[-_]log[-_]bin' "$config_file"; then
        echo "ATENCION: existe 'skip-log-bin' en la configuracion y anula log-bin." >&2
        echo "Quite o comente esa linea antes de continuar." >&2
        exit 1
    fi
    # server-id: obligatorio para binlog (un solo servidor => 1).
    # binlog_format=ROW: permite recuperar filas exactas.
    # sync_binlog=1: cada transaccion confirmada se escribe al binlog.
    # expire_logs_days=14: evita que el disco se llene.
    printf '\n[mysqld]\nserver-id=1\nlog-bin=%s\nbinlog_format=ROW\nsync_binlog=1\nmax_binlog_size=256M\nexpire_logs_days=14\n' "$prefix" | sudo tee -a "$config_file" >/dev/null
    echo "Configuracion de binlog agregada."
fi

echo
echo "Reinicie MariaDB/MySQL para activar los cambios:"
if command -v systemctl >/dev/null 2>&1; then
    echo "  sudo systemctl restart mariadb    # o: sudo systemctl restart mysql"
else
    echo "  sudo service mariadb restart      # o: sudo service mysql restart"
fi

echo
echo "Verifique que quedo activo:"
echo "  mysql -u root -p -e \"SHOW VARIABLES LIKE 'log_bin'; SHOW MASTER STATUS;\""
echo
echo "IMPORTANTE para el modulo web y los respaldos diferenciales:"
echo "  1. El usuario que ejecuta PHP (www-data/apache) debe poder LEER los"
echo "     archivos del binlog. Opcion recomendada: ejecutar el respaldo"
echo "     diferencial por cron como root."
echo "  2. En el .env del proyecto defina la ruta real del binlog, por ejemplo:"
echo "     MYSQL_BINLOG_DIR=/var/lib/mysql"
echo "  3. Genere un respaldo COMPLETO nuevo despues de activar el binlog;"
echo "     ese respaldo guarda el checkpoint (archivo + posicion) que usan"
echo "     los diferenciales."
echo
read -r -p 'Presione ENTER para finalizar...' _ || true
