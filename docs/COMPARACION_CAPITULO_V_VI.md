# Comparación del sistema con Capítulo V y Capítulo VI

**Documentos revisados**
- `C:\Users\Juaner\Downloads\Capitulo V.docx`
- `C:\Users\Juaner\Downloads\Capitulo VI.docx`

**Sistema comparado:** CEMJR, rama `trayect-4`, commits recientes; VPS con MariaDB 10.11.10, TLS y respaldos.
**Fecha:** 2026-12-07.

**Veredicto:** los capítulos describen correctamente la arquitectura y la metodología, pero varios resultados y defectos ya están desactualizados. Hay tres áreas donde el documento dice “no funciona” y el sistema ya lo resolvió (respaldos, TLS de MariaDB, defectos DEF-01/02/04/06/07/08). También hay dos hallazgos del Capítulo V que **siguen vigentes** (SRV-02 y SRV-04, parcialmente).

---

## 1. Lo que coincide

| Afirmación del documento | Sistema actual |
|---|---|
| PHP + MariaDB con esquemas `bd` y `segurity` | Correcto |
| RBAC, login web/móvil, sesiones y CSRF | Correcto |
| Módulos: pacientes, citas, control, hospitalización, facturación, inventario, reportes | Correcto |
| Contraseñas con `password_hash`/bcrypt y consultas preparadas | Correcto |
| Índices `UNIQUE`, PK/FK y migraciones | Correcto; hay migraciones 002–017 |
| Metodología de caja blanca y caja negra | Correcto |
| Pruebas de carga con ApacheBench, portabilidad, Selenium | Herramientas usadas en la auditoría |
| Hallazgos de seguridad de la API móvil (rate limit, sobrexposición, JSON) | Siguen en la lista de pendientes |

---

## 2. Lo que quedó desactualizado o se contradice

| Documento dice | Sistema actual | Evidencia |
|---|---|---|
| **141 pruebas y 161 aserciones** en PHPUnit, en verde | **194 pruebas y 305 aserciones**; 5 errores y 5 fallos, en su mayoría de fixtures/datos locales | `phpunit` del 2026-12-07 |
| **El respaldo no funciona** (Cap. VI, A6) porque `generateBackup` exige `SHOW MASTER STATUS` y `--flush-logs` | El cron de las 02:01 respalda `bd` y `segurity` con `mysqldump`, gzip, SHA-256 y `rclone` a `midi-crypt:midi/db`; el responsable probó restauración | `scripts/backups/linux/backup_bd_cron.sh`, `docs/correciones_auditoria.md` |
| **No se confirmó respaldo automático ni copia fuera del servidor** | Cron en aaPanel y copia remota configurados; `rclone check` con 0 diferencias | Evidencia reportada en la bitácora |
| **No se ejecutó una restauración completa** | El responsable reporta que la restauración funcionó; falta el log formal con fecha/archivo/resultado | Pendiente de evidencia, no de implementación |
| **La conexión PHP–MariaDB no usa TLS** | TLS activo: `have_ssl=YES`, `Ssl_cipher=TLS_AES_256_GCM_SHA384`, `require_secure_transport=ON` | `verificar_tls_db.php --strict`, VPS |
| **La aplicación usa `root` para la base de datos** | La app usa `cemjr_app`; conserva DDL porque la restauración web lo necesita. Riesgo aceptado | `SHOW GRANTS`, `docs/correciones_auditoria.md` |
| **DEF-01: el teléfono 0212 se acepta** | `setTelefono` solo admite `0412/0422/0414/0416/0424/0426`; 0212 se rechaza | `ModeloPacientes::setTelefono` |
| **DEF-02: la cédula trunca 9 dígitos** | El input de facturación tiene `maxlength=13`, `minlength=6`; ya no trunca a 8 | `src/vistas/vistaFactura/factura.php:98-99` |
| **DEF-04: doctores inactivos aparecen** | `selectDoctores()` filtra `u.estado='ACT'` | `ModeloHospitalizacion::selectDoctores()` |
| **DEF-06: se ofrecen lotes vencidos** | `selectsInsumos()` filtra `fechaDeVencimiento > CURDATE()` y `cantidad_disponible > 0` | `ModeloHospitalizacion::selectsInsumos()` |
| **DEF-07: se usa el último control del paciente** | `insertarH()` guarda y usa `hospitalizacion.control_id_control` | `ModeloHospitalizacion::insertarH()` |
| **DEF-08: “Ir a facturar” no envía nada** | `hospitalizacion.js` tiene el handler de `#formEnvioFacturaHospitalizacion` y llama a `/Factura/facturarHospitalizacion/` | `hospitalizacion.js:43 y 1770` |
| **Backlog de inventario/proveedores con hallazgos altos** | INV-03, INV-04, INV-05, INV-07, INV-08, INV-10 e INV-11 están corregidos y con pruebas | Checklist y pruebas |
| **Migración manual, sin registro** | `schema_migrations` existe y registra 002–017 | `database/migraciones/015`, `016`, `017` |

---

## 3. Lo que sigue vigente

| Documento dice | Estado actual |
|---|---|
| **SRV-02: sin HSTS, certificado que no coincide, HTTP sin redirección efectiva** | Parcialmente vigente. MariaDB tiene TLS, pero el certificado web emite `AH01909` (“no incluye un ID que coincida con el nombre”) y no hay HSTS. CSP existe, pero con `unsafe-inline` |
| **SRV-04: archivos sensibles descargables** | Parcialmente vigente. `.htaccess` bloquea `.env`, `.git`, `composer.*`, `phpunit.xml`, `.sql` y `database/`. **No bloquea `README.md`, `src/config/keys/` ni los ZIP de `src/config/backups/`** |
| **Rate limit evadible con `X-Forwarded-For`** | Vigente: API-1.4 sigue abierto |
| **Sobreexposición de datos en la API móvil** | Vigente: API-3.2 sigue abierto |
| **JSON inconsistente y 401 sin cifrar** | Vigente: API-3.3 sigue abierto |
| **JWT móvil sin revalidación de estado/rol** | Vigente: SEC-03 sigue abierto |
| **Recuperación de contraseña con código en el JWT** | Vigente: SEC-02 sigue abierto |
| **WebSocket `ws://localhost:8080`** | Sigue siendo una configuración local; no se verificó en producción |
| **Retención de respaldos y responsable** | Retención local 30 días y remota indefinida por decisión; responsable pendiente de asignar |

---

## 4. Capítulo VI: mantenimiento y respaldos

- **A6 “El respaldo no funciona”**: desactualizado. El cron y el módulo de mantenimiento funcionan; el problema original era el respaldo diferencial o la restauración web, no el respaldo completo.
- **“No hay restauración verificada”**: sigue faltando el **registro formal**. El responsable dice que restauró; el checklist pide fecha, archivo y resultado.
- **“No se confirmó copia fuera del servidor”**: desactualizado. `rclone` copia a `midi-crypt:midi/db` y `rclone check` dio 0 diferencias.
- **“Backlog de inventario y proveedores”**: varios ítems ya están cerrados; quedan `DB-05` y algunos de API/AI-T4.
- **“Información por confirmar”**: sigue pendiente el responsable nominal, la retención remota definitiva, las ventanas de mantenimiento y la fecha de la última restauración.
- **“Paridad local/producción”**: el VPS usa MariaDB 10.11.10; el documento registra 10.4.32 en local. Hay que actualizar la tabla de versiones.

---

## 5. Ubicaciones exactas para actualizar el documento

- `src/modelos/ModeloPacientes.php` → `setTelefono` (DEF-01) y `update_paciente` (DEF-P01).
- `src/vistas/vistaFactura/factura.php:98-99` → `maxlength=13` (DEF-02).
- `src/modelos/ModeloHospitalizacion.php` → `selectDoctores`, `selectsInsumos`, `insertarH`, `control_id_control` (DEF-04, 05, 06, 07).
- `src/assets/js/hospitalizacion/hospitalizacion.js:43, 1770` → handler de facturación (DEF-08).
- `src/modelos/ModeloApi.php` + `src/controllers/ControllerApi.php` → `esAdministrador`, `pacienteDelDoctor`, `validarAccesoPacienteApi` (API-2.3).
- `scripts/backups/linux/backup_bd_cron.sh` + `docs/correciones_auditoria.md` → respaldos, TLS, VPS.
- `.htaccess` → bloqueo de `.env`, `.git`, `composer.*`, `phpunit.xml`, `.sql`, `database/`; falta `README.md`, `src/config/keys/`, `src/config/backups/`.

---

## 6. Qué recomiendo corregir en los capítulos

1. **Actualizar el conteo de pruebas** a 194/305 y explicar que hay 10 casos de fixtures/entorno, no fallos funcionales.
2. **Cambiar “el respaldo no funciona”** por “el respaldo completo funciona; la restauración está pendiente de registro formal”.
3. **Actualizar TLS**: MariaDB ya usa TLS; el pendiente es el certificado web y HSTS.
4. **Marcar DEF-01, DEF-02, DEF-04, DEF-06, DEF-07 y DEF-08 como corregidos** con las ubicaciones de arriba.
5. **Mantener SRV-02 y SRV-04** como parcialmente abiertos: certificado/HSTS y archivos sensibles.
6. **Actualizar el backlog** de inventario/proveedores: varios ya están cerrados.
7. **Añadir la deuda de `DB-DEPLOY`**: `bd.sql` no refleja el `id_control` del backfill ni el `slot_activo` real del VPS.
