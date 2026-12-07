# Correcciones pendientes de auditoría

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Fecha:** 2026-12-06  
**Base:** commit `e023b3ef`  
**Alcance:** solo ítems abiertos, en código con verificación pendiente, o diferidos. Los ítems cerrados no se listan: el historial está en git y el detalle técnico en `docs/correciones_auditoria.md`.

**Cómo se cierra un ítem:** comando ejecutado + entorno + fecha + resultado. Sin esa evidencia, el ítem sigue abierto.

**Estados**
- `Abierto`: no hay corrección aplicada.
- `En código`: la corrección está escrita, falta la verificación.

**Disposición**
- `Pendiente`: hay que hacerlo.
- `Diferido`: se decidió no hacerlo en esta entrega; queda con ID y responsable.
- `Aceptado`: no se corrige; va a la sección de riesgos aceptados.

**Mantenimiento:** una sola persona es dueña de este archivo y es la única que cambia `Estado` y `Disposición`. El resto del equipo aporta evidencia. No se crea otro tracker; la asignación se hace con issues.

**Resumen:** 8 P0, 13 P1, 18 P2 y 11 P3 abiertos o en código.

---

## Pendientes

| ID | P | Módulo | Estado | Disposición | Qué falta | Cómo se cierra |
|---|---|---|---|---|---|---|
| **SEC-02** | P0 | Recuperación de contraseña | Abierto | Pendiente | El código de recuperación viaja dentro del JWT; el correo deja de ser segundo factor | Guardar hash, usuario, correo, expiración e intentos en servidor; devolver un identificador opaco; verificar contra servidor y un solo uso. Probar replay, expiración y código incorrecto |
| **SEC-03** | P0 | JWT móvil | Abierto | Pendiente | Un usuario bloqueado o con rol cambiado conserva el JWT hasta 36 h | Revalidar `usuario.estado='ACT'` y rol actual en cada petición; invalidar token al bloquear o cambiar rol. Probar bloqueo y cambio de rol |
| **API-1.4 / SEC-08** | P0 | API móvil / login | Abierto | Pendiente | Rate limit evade con `X-Forwarded-For`; contador no atómico; no hay bloqueo por cuenta | Usar `REMOTE_ADDR` o proxy allowlisted; contador atómico en BD; columnas de intentos y bloqueo por usuario. Probar 65 concurrentes y N fallos por cuenta |
| **SEC-04** | P0 | Usuarios / roles | En código | Pendiente | Falta prueba HTTP funcional en VPS | Ejecutar en VPS el caso Administrador→Superadmin y Superadmin→Superadmin; adjuntar 403/200 |
| **VPS-BACKUP** | P0 | VPS / continuidad | Abierto | Pendiente | El responsable reporta que las restauraciones funcionaron, pero no hay log adjunto con fecha, archivo y resultado; los ZIP viejos no tienen `.sha256` | Registrar la restauración real con fecha, archivo y resultado (o repetirla en `bd_restore_test` si no hay log). Generar los `.sha256` que falten y confirmar `sha256sum -c` |
| **DEF-C02** | P0 | Citas | En código | Pendiente | No hay `SHOW INDEX` del VPS; el documento dice a la vez que el índice existe y que falta ejecutar la migración | Ejecutar `SHOW INDEX FROM bd.cita WHERE Key_name='uq_cita_slot_activo'` en el VPS y dejar una sola frase de estado. Sin esa salida, sigue abierto |
| **DB-DEPLOY** | P0 | BD / migraciones | Abierto | Pendiente | La migración `016_patologia_por_control.sql` no está en `schema_migrations`, ni en `database/bd.sql`, ni en el test de esquema; las notas de despliegue solo mencionan la 009 | Aplicar 016 en el VPS, registrarla en `schema_migrations`, añadirla al dump y al test, y verificar la secuencia `009 → 016` con `SELECT * FROM schema_migrations` |
| **VPS-1.4** | P0 | VPS / permisos | Abierto | Pendiente | `cemjr_app` conserva `CREATE`, `ALTER`, `DROP`, rutinas, eventos y triggers; la restauración web usa esas credenciales y `www` puede escribir en el remoto de respaldos | Revocar DDL, `ALTER ROUTINE`, `EVENT` y `TRIGGER`; dejar DML más `EXECUTE` solo sobre `insert_insumo` e `insert_entrada`; sacar la restauración de la web y hacerla por CLI. Cerrar con `SHOW GRANTS` sin DDL y una restauración por CLI documentada |

## P1

| ID | P | Módulo | Estado | Disposición | Qué falta | Cómo se cierra |
|---|---|---|---|---|---|---|
| **DEF-P01** | P1 | Pacientes | En código | Pendiente | `update_paciente()` sigue devolviendo `$e->getMessage()` y el controlador lo publica; la prueba de dirección de 70.000 caracteres no se ejecutó | Mensaje genérico al cliente y detalle en `error_log`; ejecutar la prueba de longitud |
| **SEC-01** | P1 | Facturación / tasa | Abierto | Pendiente | La tasa manual se guarda en la misma tabla y pasa a ser la oficial del día; la factura no guarda `id_tasa` ni origen; el fallback no caduca | Separar tasa oficial de aplicada, persistir `id_tasa` y origen en la factura, y limitar el fallback con confirmación registrada |
| **CM-05** | P1 | Control médico | En código | Pendiente | La migración 016 no está aplicada ni registrada en el VPS | Aplicar 016 y probar consulta e inserción por `id_control` |
| **CM-19** | P1 | Control médico | En código | Pendiente | Falta ejecutar con BD la prueba de inserción parcial | Ejecutar la prueba con dos inserciones y una fallida; verificar reversión |
| **CM-02** | P1 | Control médico | En código | Pendiente | Falta probar entre usuarios con BD que un médico no accede a controles ajenos | Ejecutar el caso con dos médicos y adjuntar 403 |
| **INV-10** | P1 | Inventario / hospitalización | En código | Pendiente | Falta ejecutar con BD la prueba de concurrencia de lotes | Ejecutar `tests/InventarioLotesTest.php` con dos conexiones y stock no negativo |
| **API-2.3** | P1 | API móvil | Abierto | Pendiente | `ControllerApi` valida "personal del centro", no que el paciente sea del doctor. `AI-PAC` es el mismo defecto y no se cuenta dos veces | Validar propiedad por paciente en cada herramienta; probar doctor A contra paciente de B |
| **API-3.2** | P1 | API móvil | Abierto | Pendiente | Perfil y hospitalización devuelven cédula, teléfono, correo, rol y datos clínicos | Devolver solo los campos de cada pantalla; enmascarar datos; separar el detalle clínico con permiso |
| **API-4.3** | P1 | API móvil | Abierto | Pendiente | `mostrarTodasCitasHoy()` y `mostrarHospitalizacionesApk()` no tienen `LIMIT` | Añadir paginación (`page`/`offset`/`LIMIT`) y probar con volumen |
| **H-03** | P1 | AI-T4 | En código | Pendiente | La firma HMAC está implementada y `REQUIERE_FIRMA_IDENTIDAD=true` quedó en el VPS; falta adjuntar la prueba de rechazo sin firma | Probar que una petición a `/orientar` sin firma devuelve 401/403 y adjuntar la salida |
| **H-05/H-09** | P1 | AI-T4 / VPS | Abierto | Pendiente | Backup MIDI a las 02:00 y restauración no probados | Ejecutar el backup, revisar el log y restaurar un snapshot con `PRAGMA integrity_check` y `foreign_key_check` |
| **H-10** | P1 | AI-T4 / VPS | En código | Pendiente | El VPS sigue corriendo `chatbotfastapi` bajo Supervisor y `root` | Migrar a systemd o Supervisor con `User=www`; verificar permisos de `storage/midi.db` |
| **AI-VAL** | P1 | AI-T4 / PHP | Abierto | Pendiente | La cola existe en FastAPI, pero falta decidir la UI en CEMJR y corregir `AI-T4/docs/01-diagrama-general-caso-sistema.md` (CU-10 apunta a `/validaciones` PHP) | Decidir UI o retirar la referencia; actualizar el documento |

## P2

| ID | P | Módulo | Estado | Disposición | Qué falta | Cómo se cierra |
|---|---|---|---|---|---|---|
| **DEF-C09** | P2 | Citas | En código | Pendiente | Falta verificación integrada con BD/VPS de las respuestas JSON | Ejecutar los casos 401/403/404/429 y un fallo de BD |
| **DEF-C11** | P2 | Citas | En código | Pendiente | Falta ejecutar la prueba de `ValidacionNombre` | Ejecutar los casos de apóstrofos, guiones y HTML |
| **CM-06** | P2 | Control médico | En código | Pendiente | Falta verificar con BD dos doctores homónimos | Ejecutar la consulta y comprobar que devuelve dos filas distintas |
| **CM-07** | P2 | Control médico | En código | Pendiente | Falta prueba de rol en navegador para `agregarSintoma` | Probar con rol sin permiso `guardar` y adjuntar 403 |
| **CM-12** | P2 | Control médico | En código | Pendiente | Falta la integración con BD de nombres duplicados y longitud | Ejecutar duplicado, 2 y 26 caracteres |
| **CM-17** | P2 | Control médico | En código | Pendiente | Falta verificación HTTP del `Content-Type` en errores | Ejecutar los endpoints y comprobar `application/json` |
| **CM-22** | P2 | Control médico | En código | Pendiente | Falta verificar los payloads con `personal_id_personal` e `id_patologiaDePaciente` hasheados | Ejecutar los listados con BD y confirmar que no hay IDs en claro |
| **DEF-05** | P2 | Hospitalización | En código | Pendiente | Falta prueba de integración con BD del consumo multi-lote | Ejecutar con stock repartido en dos lotes y verificar dos filas |
| **OBS-01** | P2 | Facturación | En código | Pendiente | Falta ejecutar los casos de `1`/`1.00` y totales con IVA | Ejecutar las pruebas con BD |
| **OBS-02** | P2 | Facturación | En código | Pendiente | Falta probar filtros de vencimiento, estado y lotes no elegibles | Ejecutar la integración con BD |
| **DB-05** | P2 | BD / procedimientos | Abierto | Pendiente | `DescontarLotes`, `devolver_cantidad_insumos` y `devolver_insumo_hospitalizacion` siguen en `bd.sql` con `DEFINER=root` | `SHOW PROCEDURE STATUS`, `DROP PROCEDURE IF EXISTS` en migración idempotente y dump limpio. Recrear `insert_insumo` e `insert_entrada` con `SQL SECURITY INVOKER` |
| **H-06/H-07/H-08** | P2 | AI-T4 / backups | En código | Pendiente | Falta elegir GPG o `BACKUP_ENV=0` en el VPS y verificar el backup | Configurar la opción, ejecutar el backup y comprobar `sha256sum -c` |
| **H-11** | P2 | AI-T4 | Abierto | Pendiente | No hay CI ni smoke test contra PHP/proveedor | Pipeline mínimo con `pytest` y `/orientar` en staging |
| **H-15** | P2 | AI-T4 | Abierto | Pendiente | La matriz de auditoría existe, pero faltan cierres firmados | Cerrar hallazgo→acción→evidencia con fecha y responsable |
| **API-3.3** | P2 | API móvil | Abierto | Pendiente | JSON inconsistente: listas crudas, `{pacientes,stats}` y 401 sin cifrar | Definir `{ok,data,error}` y cifrar también los 401/403 |
| **API-4.1** | P2 | API móvil | Abierto | Pendiente | No hay nueva medición de TTFB | Medir Citas, Hospitalización, Perfil, especialidades y login; adjuntar medianas y picos |
| **API-1.2** | P2 | App móvil | Abierto | Pendiente | No hay SSL Pinning | Implementar pinning en la app y probar con proxy MITM |
| **API-FECHA** | P2 | API móvil | Abierto | Pendiente | No se repitieron `inicio=hoy`, parámetro suelto y rango invertido | Ejecutar los casos y documentar el resultado |

## P3

| ID | P | Módulo | Estado | Disposición | Qué falta | Cómo se cierra |
|---|---|---|---|---|---|---|
| **SEC-06** | P3 | Seguridad / repo | Abierto | Pendiente | Credenciales de TestLink/Selenium versionadas en `tests/caja_negra` | Revocar y rotar las claves, sacar los archivos del repo y añadir escáner de secretos. No reescribir el historial: la rotación vuelve inerte lo expuesto |
| **SEC-07** | P3 | Rutas | Abierto | Pendiente | Rutas exentas y helpers expuestos; `mostrarHorario` y `servicios` sin guarda | Añadir guardas, allowlist de métodos y mover auxiliares fuera del router |
| **SEC-10** | P3 | Usuarios | Abierto | Pendiente | `listaNegraAjax` no aplica guarda de rol | Añadir `usuariosPuedeGestionarBlacklist()` y responder 403 |
| **SEC-11** | P3 | HTTP | Abierto | Pendiente | CORS cerrado; faltan CSP sin `unsafe-inline` y HSTS | Migrar CSP a nonces o hashes y añadir HSTS cuando HTTPS esté verificado |
| **SEC-12** | P3 | Frontend | Abierto | Pendiente | `f.js` usa `innerHTML` con datos de BD | Usar `textContent`, nodos o un helper de escape |
| **SEC-13** | P3 | Login/logout | Abierto | Pendiente | Login y logout sin CSRF | Añadir CSRF al login y logout por POST con token |
| **SEC-14** | P3 | Proceso | Abierto | Pendiente | Fechas de commit inconsistentes, mensajes informales y migración manual | Sincronizar NTP, fijar convención de mensajes, tags/releases y registrar migraciones |
| **RUTAS-WARN** | P3 | Router | Abierto | Pendiente | Warnings por segmentos ausentes y `header` sin `exit` en algunos flujos | Validar `partes[1]`/`partes[2]`, responder 404/400 y añadir `exit` tras cada redirect |
| **FACTURA-TEC** | P3 | Facturación | Abierto | Pendiente | `facturaTokenCsrf()` lee dos veces la misma clave; `INSERT INTO usuario VALUES` sin columnas | Corregir la lectura del token y especificar columnas en el `INSERT`; probar login y registro |
| **AI-DOCS** | P3 | AI-T4 | Abierto | Pendiente | Quedan referencias antiguas en `AI-T4/SEGURIDAD_PROMPT.md` y los drift reports; el conteo de pruebas ya está en 268 | Revisar esos documentos y alinear referencias |
| **CM-23** | P3 | Control médico | Abierto | Diferido | El control se guarda, pero puede quedar oculto por `mostrarControlPacienteU` para Superadmin/Administrador con especialidad | Diferido en esta entrega. Revisar cuando se toque la visibilidad de controles; si se retoma, probar con Superadmin y Administrador con especialidad |

---

## Riesgos aceptados

| ID | Decisión | Consecuencia | Responsable | Fecha | Revisión |
|---|---|---|---|---|---|
| **VPS-4.3** | No se configuran alertas de CPU/RAM: aaPanel 8.0.7 free solo muestra System Monitor y Cloudzy no ofrece gestión de alertas. Se mantiene monitoreo visual y rotación del log de MariaDB | Una caída por consumo no avisa sola; depende de revisión manual | Pendiente de asignar | 2026-12-06 | 2027-03-06 |
| **Retención remota** | Los respaldos `cemjr_*` se conservan sin borrado automático; se ejecutó el dry-run de 90 días y se decidió no aplicarlo | El remoto crece sin límite y amplía la superficie de una brecha | Pendiente de asignar | 2026-12-06 | 2027-03-06 o al superar 10 GB |

---

## Notas de despliegue

- La secuencia de migraciones vigente es `009 → 016`. Antes de desplegar, comparar `database/migraciones/` con `schema_migrations` y no continuar si falta alguna.
- La restauración de bases se hace por CLI/SSH en `bd_restore_test`, no desde la web.
- Si un ítem se cierra, se elimina de esta tabla. El historial queda en git y el detalle en `docs/correciones_auditoria.md`.
