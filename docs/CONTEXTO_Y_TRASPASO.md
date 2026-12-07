# Contexto y traspaso — CEMJR

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Rama:** `trayect-4`  
**Último commit:** `82fe265e` — “correcciones subidas documentacion”  
**Fecha:** 2026-12-07  
**Objetivo de este documento:** dejar el contexto, las decisiones y el punto exacto donde se retoma, sin depender de la conversación.

---

## 1. Documentos canónicos

| Documento | Para qué sirve |
|---|---|
| `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md` | **Fuente de verdad del estado.** Solo ítems pendientes, con prioridad, disposición y criterio de cierre |
| `docs/PLAN_ATAQUE_ITEM_DOCX.md` | Los 24 ítems del `ITEM.docx`, con código del instrumento, estado y orden de ataque |
| `docs/correciones_auditoria.md` | Bitácora técnica: qué se aplicó, comandos, migraciones y evidencia |
| `docs/revisiones/consolidated_review_report.md` | Revisión Goldfish de la documentación de auditoría |

**Regla:** un ítem no se cierra sin comando ejecutado + entorno + fecha + resultado. Si no hay evidencia, sigue abierto.

**Estado del árbol:** al escribir esto hay cambios sin commitear en `CORRECCIONES_PENDIENTES_AUDITORIA.md` y `PLAN_ATAQUE_ITEM_DOCX.md` (cierre de CM-05 y actualización de DB-DEPLOY). Revisar y commitear antes de seguir.

---

## 2. Estado actual de la auditoría

```text
Pendientes: 47
  P0: 6
  P1: 12
  P2: 18
  P3: 11

Riesgos aceptados: 3
  VPS-1.4  (permisos DDL de cemjr_app y restauración web)
  VPS-4.3  (sin alertas de CPU/RAM)
  Retención remota (sin borrado automático)
```

### Del `ITEM.docx`

```text
Ítems originales: 24
Verificados:      2  (DEF-C02, CM-05)
Aceptado:         1  (VPS-1.4, DB 1.4)
Pendientes:      21
  P0: 2  (API-1.4, VPS-BACKUP)
  P1: 7  (DEF-P01, CM-19, CM-02, INV-10, API-2.3, API-3.2, API-4.3)
  P2: 12 (DEF-C09, DEF-C11, CM-06, CM-07, CM-12, CM-17, CM-22,
          OBS-01, API-3.3, API-4.1, API-1.2, API-FECHA)
```

Los otros 26 pendientes son extra: `SEC-*`, `H-*`, `AI-*`, `DB-05`, `DEF-05`, `OBS-02`, `DB-DEPLOY`, `FACTURA-TEC`, `RUTAS-WARN`, `CM-23` (diferido).

---

## 3. Qué se hizo y quedó verificado

### VPS e infraestructura
- **VPS-3.3 TLS:** certificados en `/www/server/mysql/certs`, TLS en `/etc/my.cnf`, `require_secure_transport=ON`, `REQUIRE SSL` para `cemjr_app`, `mysql --ssl=0` rechazado. Exportación y restauración probadas con TLS.
- **VPS-BACKUP:** cron 02:01, `.sql.gz` + SHA-256, `rclone copy --checksum`, `rclone check` 0 diferencias. **Falta el log formal de restauración** para cerrar el ítem.
- **VPS-4.1:** log de MariaDB `/www/server/data/vps-b2456737.err` con `logrotate` diario, 14 copias y `copytruncate`.
- **VPS-1.4:** ratificado como riesgo aceptado. `cemjr_app` conserva DDL; la restauración web se mantiene.
- **VPS-4.3:** riesgo aceptado; aaPanel free y Cloudzy no ofrecen alertas.

### Base de datos
- Migraciones 012–017 aplicadas o registradas.
- `UNIQUE(usuario)`, vistas `SQL SECURITY INVOKER`, hospitalización `DECIMAL(12,2)` y `schema_migrations`.
- **DEF-C02 verificado:** el VPS tiene un índice único sobre `slot_activo`, generado como `doctor|fecha|hora` para citas activas. Evita la doble reserva.
- **CM-05 verificado:** 016 aplicada y registrada; 017 ejecutada. Backfill: 65 patologías, 7 históricas sin control (no había control ese día). Control 92 con 2 patologías asociadas.
- **Deuda:** `database/bd.sql` no incluye los `id_control` del backfill y el diseño de `slot_activo` del dump/011 no coincide con el VPS. Eso es `DB-DEPLOY`.

### Aplicación
- Registro de administrador: se corrigió el mensaje falso de “ID del usuario”, se valida la cédula antes de crear el usuario y se borra el usuario si falla la ficha `personal`.
- Control Médico:
  - “Mis pacientes” filtra por controles activos o citas del doctor de la sesión.
  - Botones “Mis pacientes”/“Todos” visibles para todos.
  - Admin y Superadmin ven todos los controles, tengan o no especialidad (CM-23 corregido en código).
  - Doctor sigue viendo solo sus controles en el historial.
- Chat hacia AI-T4 con firma HMAC; `REQUIERE_FIRMA_IDENTIDAD=true` en el VPS.

---

## 4. Decisiones que no se deben revertir sin discutir

1. **VPS-1.4 queda aceptado**, no cerrado. No revocar DDL ni sacar la restauración web sin una decisión nueva.
2. **Admin/Superadmin ven todo** en Control Médico; el doctor solo lo suyo. El botón “Mis pacientes” es un filtro, no un cambio de permisos.
3. **Las 7 patologías históricas sin control se quedan en NULL.** No asignarlas a un control inventado.
4. **No marcar ítems como cerrados sin evidencia.** El checklist es la fuente de verdad.
5. **No crear otro tracker.** El estado vive en `CORRECCIONES_PENDIENTES_AUDITORIA.md`.

---

## 5. Deudas y pendientes técnicos inmediatos

| Tema | Estado / qué falta |
|---|---|
| **DB-DEPLOY** | Regenerar `bd.sql` desde el VPS, actualizar el test de esquema y alinear la 011/dump al `slot_activo` real (`varchar` + único). Verificar `009 → 017` |
| **VPS-BACKUP** | Restaurar un `.sql.gz` real en `bd_restore_test` y registrar fecha, archivo y resultado |
| **Credenciales** | Rotar `DB_PASS`, `PASSWORD_RESP` y `MAIL_PASS`; se pegaron en el chat en una sesión anterior |
| **Certificado SSL** | El log muestra `AH01909`: el certificado no coincide con `cemjr.duckdns.org`. Reemitir en aaPanel |
| **AI-T4 H-10** | El VPS sigue con `chatbotfastapi` bajo Supervisor y `root` |
| **AI-T4 H-03** | Falta la prueba de rechazo sin firma en `/orientar` |

---

## 6. Avance de la sesión del 2026-12-07 (madrugada)

Se trabajó solo en local; **no se tocó el VPS ni se hizo push**.

### Código implementado
- **DEF-P01:** `ModeloPacientes::update_paciente()` separa `PDOException` y devuelve mensaje genérico; el detalle va a `error_log`. Los errores de negocio (cédula duplicada, id inexistente) conservan su mensaje.
- **API-4.3:** `mostrarTodasCitasHoy()` y `mostrarHospitalizacionesApk()` aceptan `limite`/`offset`; tope 500 y valor por defecto 200.
- **API-2.3:** `ModeloApi::esAdministrador()` y `pacienteDelDoctor()`; `ControllerApi` restringe controles/patologías a pacientes con control o cita del doctor. Admin/Superadmin mantienen acceso total.

### Pruebas ejecutadas
- `tests/PacienteEditarTest.php`: 1/1.
- `tests/CitaConsultarTest.php` + `tests/HospitalizacionConsultarTest.php`: 4/4.
- `tests/ValidacionNombreTest.php`: 18/18.
- `tests/factura_integracion_test.php`: 197 pruebas, 3 fallos preexistentes.
- Prueba manual de API-2.3: doctor 42/paciente 25 → permitido; doctor 45/paciente 25 → denegado; admin → permitido.

### No se hizo
- **API-1.4:** requiere migración para contador atómico y bloqueo por cuenta; no se implementó.
- Las 11 pruebas con BD del lote nocturno, salvo las listadas arriba.
- Nada de VPS.

---

## 7. Dónde iba y qué sigue

No se inició el lote nocturno. El plan era avanzar sin tocar VPS ni producción:

### Código (local, sin desplegar)
1. `DEF-P01` — mensaje genérico en `update_paciente`.
2. `API-4.3` — paginación en citas y hospitalizaciones APK.
3. `API-2.3` — validar paciente del doctor en `ControllerApi`.
4. `API-1.4` — rate limit con `REMOTE_ADDR`, contador atómico y bloqueo por cuenta + migración.

### Pruebas locales con BD
`CM-19`, `CM-02`, `INV-10`, `DEF-C09`, `DEF-C11`, `CM-06`, `CM-07`, `CM-12`, `CM-17`, `CM-22`, `OBS-01`, `API-FECHA`.

### No hacer sin el usuario
- `VPS-BACKUP` (root/VPS).
- `API-3.2` (decidir campos por pantalla; app móvil).
- `API-3.3` (contrato JSON y cifrado; coordinar app).
- `API-4.1` (medición en producción).
- `API-1.2` (repo de la app móvil).

### Orden recomendado
1. `VPS-BACKUP` (evidencia).
2. `API-1.4`.
3. `DEF-P01`, `API-2.3`, `API-4.3`, `API-3.3` (este último con coordinación).
4. Las 11 pruebas con BD.
5. `API-1.2`, `API-4.1`, `API-FECHA`.

---

## 8. Archivos y comandos útiles

### Archivos clave
```text
src/controllers/ControllerControl.php
src/modelos/ModeloControl.php
src/modelos/ModeloPacientes.php
src/vistas/vistaControl/vistaControl.php
src/assets/js/ajax/control.js
src/controllers/ControllerUsuarios.php
src/modelos/ModeloUsuarios.php
src/modelos/ModeloDoctores.php
database/migraciones/016_patologia_por_control.sql
database/migraciones/017_backfill_patologia_control.sql
```

### Pruebas
```bash
php tests/InventarioLotesTest.php
php tests/factura_calculo_test.php
php tests/factura_validacion_test.php
php tests/auditoria_c09_cm13_test.php
php tests/ValidacionNombreTest.php
```

Las pruebas `*Test.php` pueden requerir PHPUnit; en local no está instalado. Las `*_test.php` son standalone.

### Git
```bash
git status
git add ...
git commit -m "..."
git push
```

---

## 9. Lo que necesito del usuario, de una vez

1. **Permiso** para modificar el repo local y dejar commits, sin push y sin tocar el VPS.
2. **Confirmar la regla de API-2.3:** el médico solo ve pacientes que tenga asignados; Administrador/Superadmin ven todo.
3. **Confirmar que no hay otro agente** editando el repo al mismo tiempo.
4. **Entorno de pruebas:** ¿hay MySQL local con datos para las pruebas, o solo el VPS? ¿Se puede usar una base temporal?
5. **PHPUnit:** ¿instalarlo en local o limitarse a las pruebas standalone?
6. **Rama:** confirmar que se trabaja en `trayect-4`.
7. **Credenciales:** ¿rotarlas ahora o dejarlas para después de la entrega?

Con esas respuestas se puede retomar sin ambigüedad.
