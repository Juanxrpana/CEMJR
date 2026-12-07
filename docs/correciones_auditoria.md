# Correcciones de auditoría aplicadas

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Fecha:** 2026-12-06  
**Rama:** `trayect-4`

Este documento registra las correcciones de auditoría que ya quedaron implementadas, con los archivos tocados, la migración necesaria y la evidencia de prueba.

---

## SEC-01 — Tasa de cambio impuesta desde el navegador

**Estado:** Cerrado.

### Problema

Cualquier usuario autenticado podía llamar a `/Inicio/valorDolar/<tasa>` y el servidor guardaba esa tasa en sesión como si fuera la oficial del día. Además el navegador la enviaba automáticamente al cargar las páginas. `ModeloFactura` usaba ese valor para calcular y persistir el total.

### Corrección

- Nueva tabla `tasa_cambio` como fuente de verdad: `fecha`, `tasa`, `origen` (`API`/`MANUAL`), `id_usuario`, marcas de tiempo.
- `tasaOficialDelDia()` resuelve la tasa siempre en el servidor:
  1. fila de hoy en `tasa_cambio`;
  2. si no existe, API oficial y se persiste;
  3. si la API falla, última tasa oficial guardada.
- `ModeloFactura` usa únicamente `tasaOficialDelDia()`. Si no hay tasa oficial, rechaza la factura en vez de usar la del navegador.
- `/Inicio/valorDolar` exige Administrador/Superadmin, guarda con origen `MANUAL` y registra el ajuste en bitácora.
- El navegador ya no envía la tasa al cargar la página. El botón “cambiar” solo se muestra a Administrador/Superadmin.
- La tasa aplicada en la factura es la oficial; no queda una segunda tasa silenciosa.

### Archivos

```text
database/migraciones/009_tasa_cambio_oficial.sql
database/bd.sql
database/migraciones/README.md
src/config/tasaCambio.php
src/controllers/ControllerInicio.php
src/modelos/ModeloFactura.php
src/modelos/ModeloRoles.php
src/vistas/vistaFactura/factura.php
src/assets/js/f.js
src/assets/js/generic/coversion.js
tests/TestHelpers.php
tests/FacturaInsertarTest.php
tests/FacturaAnularTest.php
tests/tasa_cambio_test.php
tests/tasa_oficial_seguridad_test.php
```

### Migración

```bash
mysql -u root -p bd < database/migraciones/009_tasa_cambio_oficial.sql
```

Es idempotente.

### Evidencia

```text
tests/tasa_cambio_test.php               55/55
tests/tasa_oficial_seguridad_test.php     8/8
FacturaInsertarTest + FacturaAnularTest   3/3
conversion_factura_test.php              15/15
factura_calculo_test.php                 16/16
factura_validacion_test.php              37/37
```

Se agregó una prueba que intenta facturar con tasa `1.00` cuando la oficial es `40.00` y verifica que la factura se rechaza.

---

## SEC-05 — Sesión web no se invalidaba

**Estado:** Cerrado.

### Problema

- Si el token de la sesión no coincidía con el de la base de datos, el router hacía `header("location: /")` pero **no detenía la ejecución**: el controlador podía ejecutarse igual.
- La comparación era con `!=`, no con `hash_equals`.
- No se filtraba `usuario.estado = 'ACT'`.
- Enviar un usuario a la lista negra o desactivarlo no invalidaba su sesión web.

### Corrección

- `Rutas::gestionarRutas()` ahora:
  - carga `datosSesionWeb()` en cada petición;
  - exige `usuario.estado = 'ACT'`;
  - compara tokens con `hash_equals`;
  - si algo falla, llama a `invalidarSesionWeb()`, que destruye la sesión, borra la cookie y termina con `exit`;
  - refresca `id_rol` y `rol` desde la base en cada petición, para que un cambio de rol aplique de inmediato.
- `ModeloUsuarios::datosSesionWeb()` devuelve solo usuarios `ACT` y su token actual.
- Al bloquear, desactivar o reactivar un usuario se limpia `token_session`, por lo que la sesión abierta deja de servir en la siguiente petición.
- También se limpia el token al desactivar/reactivar doctores.

### Archivos

```text
src/config/Rutas.php
src/modelos/ModeloUsuarios.php
src/modelos/ModeloDoctores.php
tests/sesion_web_seguridad_test.php
```

### Evidencia

```text
tests/sesion_web_seguridad_test.php   11/11
```

La prueba verifica:

- un usuario activo devuelve datos de sesión;
- un usuario `BLOQUED` o `DES` no tiene sesión válida;
- enviar a lista negra deja `estado = BLOQUED` y `token_session = NULL`;
- el router usa `hash_equals`, valida el estado y termina con `exit` tras el redirect.

---

## Citas P0 — DEF-C01, DEF-C04 y DEF-C02

**Estado:** cerrado en código y aplicado en local. En el VPS falta confirmar el índice `uq_cita_slot_activo` de la migración 011.

### DEF-C01 — Borrado de citas

- `eliminarCitaPrivada()` ahora lee el estado real antes de actuar.
- Solo se eliminan citas `Pendiente`; una `Realizadas` devuelve error funcional y no cambia.
- El segundo borrado devuelve “La cita ya fue eliminada”.
- Restablecer una cita cancelada la deja en `Pendiente` y no permite hacerlo dos veces.
- El botón de eliminar se oculta en la vista de Realizadas.

### DEF-C04 — Dueño de la reserva

- Migración `010_cita_reserva_propietario.sql`: agrega `cita.reservado_por`.
- `reservar()` guarda el usuario que creó la reserva y solo ese usuario puede liberarla.
- `insertarCita()` exige `reservado_por = usuario actual` y el mismo paciente.
- Otro usuario recibe 409 aunque conozca doctor, fecha y hora.

### DEF-C02 — Franja única

- Migración `011_cita_slot_unico.sql`: agrega `slot_activo` (generada) y el índice único `uq_cita_slot_activo`.
- Los duplicados históricos se respaldan en `cita_dup_backup` y se dejan como `Expirado`.
- El error 1062 se traduce a “Ese horario acaba de ser ocupado. Elija otro.”
- Una franja liberada (`DES` o `Expirado`) se puede volver a ocupar.

### Evidencia

```text
tests/citas_p0_test.php   18/18
```

### Migraciones

```bash
mysql -u root -p bd < database/migraciones/010_cita_reserva_propietario.sql
mysql -u root -p bd < database/migraciones/011_cita_slot_unico.sql
```

Ambas son idempotentes. En el VPS, revisar el resultado de `011`: si había duplicados, quedan documentados en `cita_dup_backup`.

---

## Citas P1 y Control médico — DEF-C05, C06, C07, C08, C10, C03 y CM-01

**Estado:** Cerrado en local.

### DEF-C05 — Endpoints con hash/body inválido

- `mostrarDoctoresCita()`, `mostrarHorario()` y `eliminarCita()` validan segmento, tipo y body.
- Devuelven JSON 409 con mensaje funcional; nunca 500 vacío.
- `eliminarCita()` solo restablece cuando `estado` es exactamente `"1"`.

### DEF-C06 — Realizadas y conteos

- `mostrarCitaHoy()`, `mostrarCitaR()` y `contarTotalCitas()` usan `personal.id_personal = cita.doctor`.
- Se eliminó la dependencia de `personal_has_serviciomedico`.
- Se filtra `paciente.estado = 'ACT'` de forma coherente.
- `recordsTotal` coincide con el conteo directo.

### DEF-C10 — Errores internos APK

- `citasHoyCompletasApk()` y `resumenApk()` registran clase/mensaje en `error_log`.
- El cliente recibe “Error interno del servidor. Intente nuevamente.”

### DEF-C07 — Rango horario invertido

- `convertirHorarioCita()` devuelve `null` si la salida es menor o igual a la entrada.
- `calcularHoraSalidaSegura()` rechaza una salida explícita inválida en vez de sumar una hora.

### DEF-C08 — Restablecer cita

- Restablecer deja la cita en `Pendiente`, no en `ACT`.
- El segundo intento devuelve error funcional.

### DEF-C03 — Cambio de opinión

- `citas.js` lee `data.data.id_cita`.
- Al reservar otra franja se libera la reserva anterior a `Expirado`.

### CM-01 — Control médico

- Solo el usuario que creó el control puede editarlo.
- Solo el último control del paciente (`MAX(id_control)`) es editable.
- La validación está en `ModeloControl`, no en la UI.

### Evidencia

```text
tests/citas_p1_test.php          28/28
tests/citas_p0_test.php          18/18
tests/control_inventario_test.php 49/49
ControlEditarTest                 1/1
```

### Archivos

```text
src/controllers/ControllerCitas.php
src/modelos/ModeloCita.php
src/modelos/ModeloControl.php
src/assets/js/ajax/citas.js
tests/citas_p0_test.php
tests/citas_p1_test.php
tests/citas_endpoint_probe.php
```

---

## VPS-3.3 — TLS entre PHP y MariaDB

**Estado: Cerrado (2026-12-06).** Certificados, MariaDB, PDO y `REQUIRE SSL` aplicados y verificados en el VPS.

### Evidencia en el VPS

```text
Servidor: 10.11.10-MariaDB-log
have_ssl: YES
Ssl_cipher: TLS_AES_256_GCM_SHA384
require_secure_transport: ON
```

```text
mysql --ssl=0 -u cemjr_app -p -e "SELECT 1"
ERROR 1045 (28000): Access denied for user 'cemjr_app'@'localhost' (using password: YES)
```

- Certificados en `/www/server/mysql/certs` (`ca.pem`, `server-cert.pem`, `server-key.pem`, SAN `DNS:localhost,IP:127.0.0.1`).
- Configuración TLS en `/etc/my.cnf`, dentro de `[mysqld]`.
- `.env`: `DB_HOST=127.0.0.1`, `DB_SSL_CA=/www/server/mysql/certs/ca.pem`, `DB_SSL_VERIFY=true`.
- `cemjr_app` en `localhost`, `127.0.0.1` y `::1` con `REQUIRE SSL`.
- Con TLS activo, la **exportación y restauración de la BD desde Mantenimiento funcionaron** (probado por el responsable, 2026-12-06), lo que valida el ajuste del CLI.

### Corrección derivada: CLI de mantenimiento

Con `REQUIRE SSL`, el cliente `mysql`/`mysqldump` por socket ya no puede autenticarse.
Por eso `ModeloMantenimiento::getAuth()` ahora añade, solo cuando `DB_SSL_CA` existe:

```text
--host="<DB_HOST>" --ssl --ssl-ca="<DB_SSL_CA>"
```

`scripts/backups/linux/backup_bd_cron.sh` hace lo mismo: si `.env` define `DB_SSL_CA`, agrega `--ssl --ssl-ca`. Sin TLS (local) el comportamiento no cambia.

### Qué se agregó antes

- `src/modelos/Db.php` agrega opciones TLS a PDO cuando `DB_SSL_CA` está definido:
  - `MYSQL_ATTR_SSL_CA`
  - `MYSQL_ATTR_SSL_CERT` / `MYSQL_ATTR_SSL_KEY` si se configuran
  - `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT` según `DB_SSL_VERIFY`
- Si `DB_SSL_CA` está vacío, la conexión local sigue funcionando igual que antes.
- `database/verificar_tls_db.php` muestra versión, `have_ssl`, `Ssl_cipher` y `require_secure_transport`. Con `--strict` falla si no hay TLS o si no se exige conexión segura.

### Variables en `.env` del VPS

```env
DB_HOST=127.0.0.1
DB_SSL_CA=/www/server/mysql/certs/ca.pem
DB_SSL_VERIFY=true
# Opcional si el servidor exige certificado de cliente:
# DB_SSL_CERT=/www/server/mysql/certs/client-cert.pem
# DB_SSL_KEY=/www/server/mysql/certs/client-key.pem
```

`DB_HOST=localhost` no sirve para este caso: usa socket y no hay TLS.

### Certificados usados en el VPS

```bash
sudo mkdir -p /www/server/mysql/certs
cd /www/server/mysql/certs

sudo openssl genrsa -out ca-key.pem 4096
sudo openssl req -new -x509 -nodes -days 3650 -key ca-key.pem -out ca.pem \
  -subj "/CN=CEMJR-CA"

sudo openssl genrsa -out server-key.pem 4096
sudo openssl req -new -key server-key.pem -out server-req.pem \
  -subj "/CN=localhost"

sudo tee server.ext >/dev/null <<'EOF'
subjectAltName=DNS:localhost,IP:127.0.0.1
EOF

sudo openssl x509 -req -in server-req.pem -days 3650 \
  -CA ca.pem -CAkey ca-key.pem -set_serial 01 -out server-cert.pem \
  -extfile server.ext

sudo chown -R mysql:mysql /www/server/mysql/certs
sudo chmod 600 /www/server/mysql/certs/*key.pem
sudo chmod 644 /www/server/mysql/certs/ca.pem /www/server/mysql/certs/server-cert.pem
```

### Configuración de MariaDB

En este VPS el bloque va directo en `/etc/my.cnf`, dentro de `[mysqld]`:

```ini
[mysqld]
ssl-ca=/www/server/mysql/certs/ca.pem
ssl-cert=/www/server/mysql/certs/server-cert.pem
ssl-key=/www/server/mysql/certs/server-key.pem
require_secure_transport=ON
```

Reiniciar:

```bash
sudo systemctl restart mysqld
```

Exigir SSL al usuario de la aplicación:

```sql
ALTER USER 'cemjr_app'@'localhost' REQUIRE SSL;
ALTER USER 'cemjr_app'@'127.0.0.1' REQUIRE SSL;
ALTER USER 'cemjr_app'@'::1' REQUIRE SSL;
FLUSH PRIVILEGES;
```

### Verificación

```bash
php database/verificar_tls_db.php --strict
mysql --ssl=0 -u cemjr_app -p -e "SELECT 1"
```

La primera debe mostrar `Ssl_cipher` y `require_secure_transport: ON`; la segunda debe fallar con `ERROR 1045`.

---

## VPS-BACKUP — Copia externa y descarga al PC

**Estado:** Cerrado. Cron, nube, checksums `.sql.gz`, descarga y restauraciones verificados en el VPS.

### Qué quedó funcionando

- Cron de aaPanel a las 02:01, junto al backup MIDI.
- `scripts/backups/linux/backup_bd_cron.sh`:
  - `mysqldump --single-transaction`,
  - gzip,
  - SHA-256,
  - `rclone copy --checksum` a `midi-crypt:midi/db`,
  - `rclone check` con `--one-way`.
- `generateBackup()` sube el ZIP por rclone y genera `.sha256`.
- Los respaldos importados generan `.sha256`.
- Mantenimiento lista **VPS / Nube / Importados**, permite subir `.zip`/`.sql.gz` y restaurar directo desde la nube.
- Restauraciones probadas por el responsable: VPS ZIP, VPS `.sql.gz`, nube e importados.
- ZIP viejos: se pueden backfillear con `sha256sum`; no es requisito para restaurar.

### Retención — decisión 2026-12-06

- **Local:** 30 días (`RETENTION_DAYS=30` en el script).
- **Remota:** sin borrado automático. Se conservan todos los `cemjr_*`.
- Se ejecutó el `--dry-run` de 90 días y se decidió **no aplicar** el borrado. La retención remota queda indefinida por decisión del responsable.

### Evidencia

- Ejecución real del cron (`Respaldo de BD completado correctamente`).
- `sha256sum -c` OK.
- `rclone check` con `0 differences`.
- Descarga al PC confirmada.
- `tests/mantenimiento_listado_test.php`, `mantenimiento_restore_sqlgz_test.php` y `mantenimiento_validacion_test.php` aprobados.

---

## VPS-BACKUP — BD junto al cron de MIDI

El backup MIDI ya usa `midi-crypt:midi/db`. Para alinear el respaldo de MariaDB se agregó:

```text
scripts/backups/linux/backup_bd_cron.sh
```

Sigue el mismo esquema:

1. `mysqldump --single-transaction` para una copia consistente.
2. Comprueba que el volcado no esté vacío y tenga `CREATE TABLE`.
3. `gzip -9`.
4. `sha256sum` de cada `.gz` y su archivo `.sha256`.
5. `rclone copy ... --checksum` y `rclone check` contra `midi-crypt:midi/db`.

### Variables recomendadas en `.env`

```env
BACKUP_DIR=/www/wwwroot/Sistema-del--CEM--JEHOVA-RAFA/database/respaldos
RCLONE_REMOTE=midi-crypt
RCLONE_BD_PATH=midi/db
RETENTION_DAYS=30
```

El script limpia el `\r` del `.env` al cargarlo, pero conviene convertirlo a LF una vez:

```bash
cp .env ".env.bak.$(date +%Y%m%d_%H%M%S)"
sed -i 's/\r$//' .env
```

### Cron

Si el MIDI corre a las 02:00, agrega el respaldo de BD a la misma hora. Opción recomendada: una línea separada para que un fallo de MIDI no impida el respaldo de la base.

```cron
0 2 * * * /www/wwwroot/Sistema-del--CEM--JEHOVA-RAFA/scripts/backups/linux/backup_bd_cron.sh >> /var/log/cemjr_backup_bd.log 2>&1
```

Si prefieres encadenarlo al mismo comando MIDI:

```cron
0 2 * * * /ruta/al/backup_midi.sh ; /www/wwwroot/Sistema-del--CEM--JEHOVA-RAFA/scripts/backups/linux/backup_bd_cron.sh >> /var/log/cemjr_backup_bd.log 2>&1
```

El `;` hace que la BD se respalde aunque el MIDI falle.

### Verificación manual

```bash
cd /www/wwwroot/Sistema-del--CEM--JEHOVA-RAFA
chmod +x scripts/backups/linux/backup_bd_cron.sh
./scripts/backups/linux/backup_bd_cron.sh
```

Luego:

```bash
rclone lsf midi-crypt:midi/db --files-only | tail -n 20
rclone check /ruta/local/de/respaldos midi-crypt:midi/db \
  --include "cemjr_*" --one-way
```

---

## Mantenimiento — gestor de respaldos por origen

El módulo de Mantenimiento ahora separa los respaldos en tres orígenes:

| Origen | Dónde está | Acciones |
|---|---|---|
| **VPS** | `BACKUP_DIR` (`database/r`) | Restaurar ZIP o set `.sql.gz` |
| **Nube** | `midi-crypt:midi/db` vía rclone | Restaurar directo (descarga temporal y verifica SHA-256) |
| **Importados** | `BACKUP_DIR/importados` | Subir desde el PC y restaurar |

### Reglas

- Solo un **Superadmin** puede listar, subir o restaurar. Se valida en servidor con `ModeloRoles::esSuperadmin()` y la contraseña de mantenimiento.
- La nube no se expone por URL: el servidor lista con `rclone lsjson` y descarga con `rclone copyto`.
- Se aceptan `.zip` y `.sql.gz`; ambos se verifican con su `.sha256` antes de restaurar cuando el checksum existe.
- Tamaño máximo de importación: **256 MB** (`BACKUP_UPLOAD_MAX_MB` en `.env`).
- En PHP debe existir al menos:

```ini
upload_max_filesize = 256M
post_max_size = 260M
max_execution_time = 300
```

### SHA-256

**Importante:** el SHA-256 no estaba en el texto original del ítem **VPS-BACKUP** de la auditoría. Ese ítem pedía log, ZIP válido, restauración y retención. El SHA-256 se añadió al alinear el respaldo de MariaDB con el pipeline de MIDI.

Estado actual:

- [x] `backup_bd_cron.sh` genera `.sha256` para cada `.sql.gz`.
- [x] La restauración `.sql.gz` verifica el SHA-256 antes de descomprimir.
- [x] `generateBackup()` ahora genera `.sha256` para los ZIP nuevos.
- [x] Los respaldos importados desde el PC generan `.sha256` (ZIP y `.sql.gz`).
- [x] La restauración ZIP verifica el `.sha256` cuando existe.
- [ ] Generar `.sha256` para los ZIP viejos que ya están en el VPS.
- [ ] Confirmar en la UI que todos los ZIP muestran `SHA-256` después del backfill.
- [ ] Restaurar en `bd_restore_test` el `.sql.gz` real del VPS.
- [x] Retención remota definida: local 30 días; nube sin borrado automático por decisión del responsable (2026-12-06).

Backfill de ZIP viejos:

```bash
cd /www/wwwroot/Sistema-del--CEM--JEHOVA-RAFA/database/r

for f in *.zip; do
  [ -f "$f.sha256" ] || sha256sum "$f" > "$f.sha256"
done

sha256sum -c *.zip.sha256
```

### Validación de archivos subidos

Antes de guardar o restaurar un respaldo se valida su estructura y su SQL:

- **Solo Superadmin** puede subir o restaurar.
- **ZIP:** solo se permiten entradas `.sql`; se rechazan rutas con `..`, rutas absolutas, carpetas, enlaces simbólicos, archivos cifrados, `.php`, `.exe`, `.js`, etc.
- **ZIP:** se limita el número de entradas, el tamaño descomprimido y la relación de compresión para evitar zip bombs.
- **ZIP:** debe contener un SQL principal (`bd...sql`) y uno de seguridad (`bdseguri...sql`).
- **`.sql.gz`:** se valida la firma gzip y se escanea el SQL descomprimido.
- **SQL:** se rechazan instrucciones peligrosas como `INTO OUTFILE`, `LOAD_FILE`, `LOAD DATA`, `CREATE/ALTER/DROP DATABASE`, `USE mysql/sys`, `CREATE/ALTER/DROP USER`, `GRANT`, `REVOKE`, `SET GLOBAL`, `INSTALL SONAME`, `SHUTDOWN`, `sys_exec` y `sys_eval`.
- **Defensa adicional:** el usuario de BD que restaura no debe tener `FILE`, `SUPER` ni `CREATE USER`; así un SQL malicioso no puede escribir archivos del sistema ni crear usuarios aunque evada el escaneo.

No se ejecuta ningún archivo del ZIP: solo se leen los `.sql` y se importan como texto.

Opcionalmente se puede pasar el archivo por ClamAV si está instalado:

```bash
clamscan --no-summary --infected archivo.zip
```

Pruebas:

```text
tests/mantenimiento_validacion_test.php  5/5
```

### rclone para el usuario `www`

El cron corre como `root`, pero la web corre como `www`. Si `midi-crypt` solo está en `/root/.config/rclone/rclone.conf`, la pestaña **Nube** sale vacía. Hay que dejar una copia legible por `www`:

```bash
sudo mkdir -p /home/www/.config/rclone
sudo cp /root/.config/rclone/rclone.conf /home/www/.config/rclone/rclone.conf
sudo cp /root/.config/rclone/rclone.conf /home/www/.rclone.conf
sudo chown -R www:www /home/www/.config/rclone /home/www/.rclone.conf
sudo chmod 700 /home/www/.config/rclone
sudo chmod 600 /home/www/.config/rclone/rclone.conf /home/www/.rclone.conf

sudo -u www rclone lsf midi-crypt:midi/db --files-only | tail -n 10
```

Y en `.env`:

```env
RCLONE_REMOTE=midi-crypt
RCLONE_BD_PATH=midi/db
```

Sin la barra inicial en `midi/db`.

### Pruebas locales

```text
tests/mantenimiento_listado_test.php        4/4
tests/mantenimiento_restore_sqlgz_test.php  3/3
```

La segunda prueba restaura un `.sql.gz` real en `bd_restore_test`, verifica datos y elimina la base temporal.

---

## Esquema reproducible — VPS-3.2, DB-03, DB-06 y DB-SCHEMA

**Estado: cerrado en local y aplicado en el VPS (2026-12-06).** El VPS confirmó `UNIQUE(usuario)`, vistas `SQL SECURITY INVOKER`, las 4 columnas `DECIMAL(12,2)` y `schema_migrations` con 14 filas.

### Migraciones nuevas

```text
012_usuario_unique.sql
013_vistas_security_invoker.sql
014_hospitalizacion_decimal.sql
015_schema_migrations.sql
```

### VPS-3.2 — usuario único

- `012_usuario_unique.sql` comprueba duplicados y crea `UNIQUE(usuario)`.
- Si hay duplicados, aborta con un mensaje claro; no borra cuentas.
- `database/segurity.sql` ya incluye `ADD UNIQUE KEY usuario (usuario)`.
- Se eliminaron del dump dos usuarios duplicados históricos (`Usuario123` y `WDaniel123`) para que el dump pueda importarse con el índice único.

### DB-03 — vistas invoker

- `013_vistas_security_invoker.sql` recrea las 8 vistas de `bd` con `SQL SECURITY INVOKER`.
- Usa las definiciones reales de la base local, sin reescribir la lógica.
- `database/bd.sql` ya no deja vistas con `DEFINER=root` + `SECURITY DEFINER`.

### DB-06 — hospitalización decimal

- `014_hospitalizacion_decimal.sql` deja las cuatro columnas en `DECIMAL(12,2)`.
- `database/bd.sql` ya usa `DECIMAL(12,2)`.

### DB-SCHEMA — registro de migraciones

- `015_schema_migrations.sql` crea `schema_migrations` y registra 002–015.
- Es un registro informativo; no sustituye un runner de migraciones.
- `database/bd.sql` incluye la tabla y las filas.

### Evidencia local

```text
tests/esquema_reproducible_test.php  24/24
```

Comprueba:

- `UNIQUE(usuario)` y rechazo de duplicado con 1062.
- Las 8 vistas con `SQL SECURITY INVOKER`.
- Las 4 columnas de hospitalización en `DECIMAL(12,2)`.
- `schema_migrations` con 012–015.
- Coherencia de `bd.sql` y `segurity.sql`.

Además se importaron los dumps en bases temporales:

- `database/bd.sql` → `bd_schema_test`: importación OK, 8 vistas `INVOKER`, `total` decimal, 14 migraciones.
- `database/segurity.sql` → `segurity_schema_test`: importación OK y `UNIQUE(usuario)` presente.

### Aplicar en VPS

```bash
cd /www/wwwroot/Sistema-del--CEM--JEHOVA-RAFA
git pull

mysql -u root -p bd < database/migraciones/012_usuario_unique.sql
mysql -u root -p bd < database/migraciones/013_vistas_security_invoker.sql
mysql -u root -p bd < database/migraciones/014_hospitalizacion_decimal.sql
mysql -u root -p bd < database/migraciones/015_schema_migrations.sql
```

Verificar:

```sql
SHOW INDEX FROM segurity.usuario;
SHOW CREATE VIEW bd.view_factura;
SHOW COLUMNS FROM bd.hospitalizacion;
SELECT * FROM bd.schema_migrations ORDER BY migracion;
```

---

## VPS-4.1 y VPS-4.3 — Logs y alertas

### VPS-4.1 — Log de MariaDB

Ruta confirmada en el VPS:

```text
/www/server/data/vps-b2456737.err
```

Rotación aplicada con `logrotate` (daily, 14 rotaciones, `copytruncate`). **Estado: Cerrado.**

```bash
sudo tee /etc/logrotate.d/cemjr-mariadb >/dev/null <<'EOF'
/www/server/data/vps-b2456737.err {
    daily
    rotate 14
    missingok
    notifempty
    compress
    delaycompress
    copytruncate
}
EOF

sudo logrotate -d /etc/logrotate.d/cemjr-mariadb
sudo logrotate -f /etc/logrotate.d/cemjr-mariadb
ls -lh /www/server/data/vps-b2456737.err*
```

`copytruncate` evita reiniciar MariaDB: copia el archivo y luego lo trunca.

**Evidencia (2026-12-06):** `logrotate -d` leyó `/etc/logrotate.d/cemjr-mariadb`; el log fue rotado a las 17:00 y existe `vps-b2456737.err.1` de 11K. La revisión semanal queda documentada abajo.

Revisión semanal recomendada:

```bash
grep -iE 'error|warning|denied|crash' /www/server/data/vps-b2456737.err | tail -n 50
```

Antes de crear la rotación, verificar que aaPanel no la esté gestionando ya:

```bash
grep -R "vps-b2456737.err" /etc/logrotate.d /www/server/panel 2>/dev/null
```

### VPS-4.3 — Alertas CPU/RAM

**Estado: riesgo aceptado.**

- **aaPanel 8.0.7 Free:** la pantalla **System Monitor** solo grafica CPU, memoria y load average; no ofrece configuración de alertas ni umbrales.
- **Cloudzy:** el panel del proveedor disponible en el VPS no muestra gestión de alertas.
- Se mantiene el monitoreo visual desde aaPanel y el log de errores de MariaDB con rotación.

Decisión (2026-12-06): no se implementan alertas automáticas porque el proveedor no las ofrece y no se instala un agente externo. Queda como riesgo aceptado por el responsable.

Si más adelante se quiere una alerta real, ya existe `src/config/Mailer.php` y se podría agregar un cron que revise CPU/RAM/disco y envíe correo por SMTP.

---

## Notas de despliegue

1. Aplicar la migración `009_tasa_cambio_oficial.sql` en el VPS.
2. Hacer `git pull`.
3. Recargar con `Ctrl + F5` para evitar JS/CSS viejos.
4. Verificar en el log que no aparezca `Sesión web invalidada` de forma masiva al desplegar. Si aparece, revisar que `token_session` de los usuarios activos no esté vacío.

## VPS-1.4 — Permisos de `cemjr_app`

**Estado:** riesgo aceptado (ratificado el 2026-12-07).

El 2026-12-06 se decidió mantener un solo usuario de base de datos. `cemjr_app` conserva `CREATE`, `DROP`, `ALTER`, `EVENT` y `TRIGGER` porque el módulo de respaldo/restauración usa esas credenciales. `root` queda reservado para restauración manual. No se separa `cemjr_backup` y la restauración se mantiene desde la web.

Consecuencia: el hallazgo no se cierra técnicamente. Una inyección SQL o un RCE en PHP puede borrar o alterar tablas, rutinas y eventos con `DEFINER=root`, y `www` puede manipular los respaldos remotos. Responsable: pendiente de asignar. Revisión: 2027-03-07.

---

## Fallos preexistentes no relacionados

`tests/factura_integracion_test.php` tiene 3 fallos que ya existían antes de estas correcciones (pagos/cliente/botón Siguiente). Se comprobó con `git stash` y no tienen relación con SEC-01 ni SEC-05.
