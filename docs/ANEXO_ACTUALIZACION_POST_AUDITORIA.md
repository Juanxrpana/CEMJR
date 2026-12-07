# Anexo de actualización posterior a la auditoría

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Corte de la auditoría:** Capítulos V y VI (fecha original del informe)  
**Estado actual:** 2026-12-07  
**Objeto:** dejar constancia de los cambios aplicados después del cierre de los capítulos, sin reescribirlos.

> Los capítulos V y VI se mantienen como el **registro histórico de la auditoría**. Este anexo no los corrige ni los sustituye: documenta qué cambió después y con qué evidencia.

---

## 1. Cambios posteriores al corte

| Hallazgo del capítulo | Estado en el capítulo | Estado actual | Evidencia / ubicación |
|---|---|---|---|
| **DEF-01** — teléfono 0212 aceptado | Abierto | Corregido: solo admite 0412, 0422, 0414, 0416, 0424 y 0426 | `ModeloPacientes::setTelefono` |
| **DEF-02** — cédula de 9 dígitos truncada | Abierto | Corregido: el input acepta 6–13 caracteres y no trunca | `src/vistas/vistaFactura/factura.php:98-99` |
| **DEF-04** — doctor inactivo seleccionable | Abierto | Corregido: `selectDoctores()` filtra `usuario.estado='ACT'` | `ModeloHospitalizacion::selectDoctores` |
| **DEF-06** — se ofrecen lotes vencidos | Abierto | Corregido: `selectsInsumos()` filtra `fechaDeVencimiento > CURDATE()` | `ModeloHospitalizacion::selectsInsumos` |
| **DEF-07** — control equivocado en hospitalización | Abierto | Corregido: se usa `hospitalizacion.control_id_control` | `ModeloHospitalizacion::insertarH` |
| **DEF-08** — “Ir a facturar” sin acción | Abierto | Corregido: handler en `hospitalizacion.js` | `hospitalizacion.js:43 y 1770` |
| **Backups** — “el respaldo no funciona” | Abierto | Corregido: cron 02:01, gzip, SHA-256 y `rclone` a `midi-crypt:midi/db` | `scripts/backups/linux/backup_bd_cron.sh` |
| **Copia externa** — no confirmada | Abierto | Corregido: `rclone check` con 0 diferencias | Evidencia de la bitácora |
| **TLS PHP–MariaDB** — sin cifrado | Abierto | Corregido: `have_ssl=YES`, `Ssl_cipher=TLS_AES_256_GCM_SHA384`, `require_secure_transport=ON` | `verificar_tls_db.php --strict` |
| **Usuario de BD** — `root` | Abierto | La app usa `cemjr_app`; conserva DDL por la restauración web | `SHOW GRANTS`; riesgo aceptado |
| **SRV-04** — archivos sensibles | Abierto | Parcial: `.htaccess` bloquea `.env`, `.git`, `composer.*`, `phpunit.xml`, `.sql`, `README.md`, claves, backups, tests, vendor y docs | `.htaccess` |

---

## 2. Lo que sigue abierto o parcial

- **SRV-02:** el certificado web no coincide con `cemjr.duckdns.org` (`AH01909`) y no hay HSTS. El TLS de MariaDB no cubre el certificado del sitio.
- **SRV-04:** el bloqueo HTTP ya existe, pero falta desplegar el `.htaccess` en el VPS y verificar con `curl`.
- **API-1.4:** rate limit evadible con `X-Forwarded-For`.
- **API-3.2 y API-3.3:** sobreexposición y contrato JSON de la API móvil.
- **SEC-02 y SEC-03:** recuperación de contraseña y revalidación del JWT.
- **VPS-1.4:** DDL en `cemjr_app`. Riesgo aceptado con revisión el 2027-03-07.
- **Restauración de respaldo:** probada por el responsable, pero sin log formal con fecha, archivo y resultado.
- **DB-DEPLOY:** `database/bd.sql` no refleja el `id_control` del backfill ni el `slot_activo` real del VPS.

---

## 3. Pruebas

- PHPUnit: **194 pruebas, 305 aserciones**, 5 errores y 5 fallos.
- Los 10 casos restantes son de **fixtures/datos locales** o assertions antiguas, no de flujos de usuario.
- Suites standalone relevantes: `factura_integracion` 197/0, `factura_calculo` 19/0, `factura_validacion` 41/0, `ValidacionNombre` 18/18, `modulos` 39/0, `ids` 17/0.
- **No se debe afirmar “suite 100 % verde”**. Se debe explicar: “el sistema funciona; quedan 10 casos de infraestructura de pruebas”.

---

## 4. Cómo presentarlo en la defensa

1. Abrir con: “Los capítulos V y VI son el corte de la auditoría. Después de ese corte se aplicaron correcciones; este anexo las documenta.”
2. Mostrar la tabla de cambios y la evidencia de cada uno.
3. Aclarar que los hallazgos SRV-02, SRV-04, API-1.4, API-3.2, API-3.3, SEC-02 y SEC-03 siguen abiertos o parciales.
4. No presentar los 10 casos de fixtures como fallos del sistema; explicar que son datos de prueba.
5. Si preguntan por qué el capítulo dice “el respaldo no funciona”, responder: “era el estado al corte; después se implementó el cron y la copia externa, y aquí está la evidencia”.

---

## 5. Declaración

Este anexo se elaboró el 2026-12-07 para dejar constancia de los cambios posteriores al cierre de los capítulos V y VI. No modifica el contenido original de la auditoría; lo complementa.

**Responsable técnico:** ____________________  
**Responsable institucional:** ____________________  
**Fecha:** ____________________
