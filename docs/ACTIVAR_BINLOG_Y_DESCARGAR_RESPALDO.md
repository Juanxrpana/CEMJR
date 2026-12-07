# Activar el Binary Log y descargar respaldos del VPS

**Fecha:** 2026-12-07  
**Alcance:** MariaDB del VPS y módulo de Mantenimiento.

---

## 1. Por qué salió el aviso

El respaldo **completo** no necesita Binary Log: se genera igual y el sistema lo avisa. El Binary Log solo hace falta para los respaldos **diferenciales** e **incrementales**, porque necesitan saber desde qué archivo y posición continuar.

Mientras esté desactivado:

- El respaldo completo funciona.
- El diferencial y el incremental fallan con “El Binary Log está desactivado”.
- El checkpoint para diferenciales no existe.

---

## 2. Activar el Binary Log en el VPS

Entrar por SSH como root (o con `sudo`) y ejecutar el script del repositorio:

```bash
cd /ruta/al/proyecto
sudo bash scripts/backups/linux/configurar_binlog.sh
```

El script:

1. Hace copia del archivo de configuración (`*.backup.AAAAMMDD_HHMMSS`).
2. Agrega, si no existe:

```ini
[mysqld]
server-id=1
log-bin=mysql-bin
binlog_format=ROW
sync_binlog=1
max_binlog_size=256M
expire_logs_days=14
```

3. Indica el comando para reiniciar.

Reiniciar MariaDB:

```bash
sudo systemctl restart mariadb
# Si el servicio se llama mysql:
# sudo systemctl restart mysql
```

Verificar:

```bash
mysql -u root -p -e "SHOW VARIABLES LIKE 'log_bin'; SHOW MASTER STATUS;"
```

Debe salir `log_bin = ON` y una fila con `File`, `Position`, `Binlog_Do_DB`.

Si el archivo de configuración no se detecta solo:

```bash
sudo MYSQL_CONFIG_FILE_LINUX=/etc/mysql/mariadb.conf.d/50-server.cnf \
  bash scripts/backups/linux/configurar_binlog.sh
```

### Después de activarlo

1. **Actualizar el `.env` del VPS** con la ruta real del binlog:

```env
MYSQL_BINLOG_DIR=/var/lib/mysql
```

En aaPanel suele ser `/www/server/data`. Confirmar con:

```bash
mysql -u root -p -e "SHOW VARIABLES LIKE 'log_bin_basename';"
```

2. **Generar un respaldo completo nuevo** desde Mantenimiento. Ese respaldo guarda el checkpoint (archivo + posición) que usarán los diferenciales.

3. **Permisos**: el módulo web lee los archivos del binlog con `mysqlbinlog`. El usuario de PHP (`www-data`, `apache` o el de aaPanel) normalmente **no puede leer** `/var/lib/mysql` (permisos 700). Dos opciones:

   - **Recomendada:** programar el respaldo diferencial por cron como `root` (igual que el respaldo completo de las 02:01).
   - Alternativa: dar lectura al usuario de PHP sobre la carpeta del binlog. Es menos seguro; no se recomienda en producción.

Si el diferencial se ejecuta desde la web y falla por permisos, el mensaje será “No se pudo generar el respaldo diferencial…”. No es un fallo del respaldo completo.

---

## 3. Botón “Descargar” en la lista de respaldos

Se agregó un botón **Descargar** junto a **Restaurar** en la pestaña **VPS** del modal de respaldos.

Flujo:

1. Mantenimiento → “Restaurar la copia de seguridad”.
2. Se abre la lista de respaldos del VPS.
3. En la fila deseada, pulsar **Descargar**.
4. El sistema pide la contraseña (la misma verificación de siempre).
5. Al validar, el ZIP se descarga a la carpeta de Descargas del PC.

Seguridad:

- Solo Superadmin (permiso `consultar` sobre Mantenimiento).
- Exige contraseña (`validarPBD`) y token CSRF, igual que generar o restaurar.
- Acepta dos formatos, ambos validados contra el directorio de respaldos:
  - `*.zip` (respaldo creado desde la web) → se descarga tal cual.
  - `cemjr_bd_*.sql.gz` (respaldo del cron) → se empaqueta al vuelo en un ZIP con `cemjr_bd_*.sql.gz`, `cemjr_segurity_*.sql.gz` y sus `.sha256`.
- El nombre se valida con expresión regular y la ruta se confirma dentro de `BACKUP_DIR_COS`; no se puede pedir un archivo arbitrario.
- La descarga queda registrada en bitácora.

No se agregó el botón a **Nube** ni a **Importados**:

- **Nube**: el archivo está en `rclone`; primero hay que traerlo y luego descargarlo. Se puede agregar después si se necesita.
- **Importados**: ya están en el PC del usuario.

---

## 4. Verificación rápida

```bash
# En el VPS: binlog activo
mysql -u root -p -e "SHOW VARIABLES LIKE 'log_bin'; SHOW MASTER STATUS;"

# En el VPS: archivos de binlog
ls -lh /var/lib/mysql/mysql-bin.*

# Desde el navegador: descargar un respaldo de la pestaña VPS
```

El respaldo descargado debe abrir como ZIP y contener `full_bd_*.sql.gz` (o el `.sql` correspondiente) y el archivo de seguridad.
