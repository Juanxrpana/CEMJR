# Plan de ataque — 24 ítems del ITEM.docx

**Proyecto:** CEMJR — Centro de Especialidades Médicas Jehová Rafa  
**Fecha:** 2026-12-07  
**Base:** commit `ee839ce0`  
**Fuente:** `ITEM.docx` — instrumentos de auditoría de base de datos/hosting, conexión web–app móvil, validación de respuestas, Pacientes, Directorio médico, Facturación, Citas, Control Médico e Inventario.  
**Objetivo:** cerrar primero los ítems que la profesora conoce y evaluó, antes que los extras de la auditoría ampliada.

**Criterio de cierre:** comando ejecutado + entorno + fecha + resultado. Sin esa evidencia, el ítem sigue abierto.

**Resumen:** 24 ítems: 21 accionables, 2 verificados (`DEF-C02`, `CM-05`) y 1 riesgo aceptado (`VPS-1.4`).  
**Trabajo:** 15 se verifican (uno incluye una corrección menor), 6 requieren implementación o cambio de configuración, 2 verificados y 1 aceptado.

---

## P0 — 4

| ID | Código en ITEM.docx | Estado | Qué falta | Cómo se cierra |
|---|---|---|---|---|
| **VPS-BACKUP** | DB 2.1–2.4 | Verificar | El responsable reporta que las restauraciones funcionaron, pero no hay log con fecha, archivo y resultado; los ZIP viejos no tienen `.sha256` | Restaurar el último `.sql.gz` del VPS en `bd_restore_test`, verificar tablas/datos y registrar fecha, archivo y resultado. Generar los `.sha256` que falten y confirmar `sha256sum -c` |
| **DEF-C02** | Citas DEF-C02 | Verificado | Índice único confirmado en el VPS. Usa `slot_activo` generado como `doctor\|fecha\|hora` y un `UNIQUE` sobre esa columna; impide la doble reserva | Evidencia: `SHOW CREATE TABLE bd.cita` con `UNIQUE KEY uq_cita_slot_activo (slot_activo)` |
| **VPS-1.4** | DB 1.4 | Riesgo aceptado | `cemjr_app` conserva `CREATE`, `ALTER`, `DROP`, rutinas, eventos y triggers; la restauración web usa esas credenciales y `www` puede escribir en el remoto de respaldos | No se ejecuta: se mantiene como está y se registra como riesgo aceptado con fecha 2026-12-07 y revisión 2027-03-07 |
| **API-1.4 / SEC-08** | Móvil 1.4 | Implementar | Rate limit evadible con `X-Forwarded-For`; contador no atómico; sin bloqueo por cuenta | Usar `REMOTE_ADDR` o proxy allowlisted; contador atómico en BD; bloqueo por usuario. Probar 65 concurrentes y rotación de `X-Forwarded-For` |

---

## P1 — 8

| ID | Código en ITEM.docx | Estado | Qué falta | Cómo se cierra |
|---|---|---|---|---|
| **DEF-P01** | Pacientes DEF-P01 | En código / falta prueba | El catch de `PDOException` ya devuelve mensaje genérico y registra en `error_log`; falta la prueba de 70.000 caracteres y un fallo SQL simulado | Ejecutar la prueba de longitud y confirmar que no se filtra `SQLSTATE` |
| **CM-05** | Control CM-05 | Verificado | Backfill aplicado: 65 patologías, 7 históricas sin control porque no había control ese día. El control 92 tiene 2 patologías asociadas (Talón de aquiles y Gastroenteritis viral) | Evidencia: conteo 65/7 y consulta por `id_control` del control 92 |
| **CM-19** | Control CM-19 | Verificar | Falta prueba con BD de inserción parcial y rollback | Ejecutar con dos inserciones y una fallida; verificar que no queden filas huérfanas |
| **CM-02** | Control CM-02 | Verificar | Falta probar entre usuarios con BD que un médico no accede a controles ajenos | Ejecutar con dos médicos y adjuntar 403 |
| **INV-10** | Inventario INV-10 | Verificar | Falta ejecutar la prueba de concurrencia de lotes con BD | Ejecutar `tests/InventarioLotesTest.php` con dos conexiones y stock no negativo |
| **API-2.3** | Móvil 2.3 | En código / falta prueba | `ControllerApi` ya valida control o cita del doctor con el paciente; Admin/Superadmin ven todo. Falta la prueba HTTP con dos usuarios | Probar doctor A contra paciente de B y adjuntar 403; probar Admin con acceso total. `AI-PAC` es el mismo defecto |
| **API-3.2** | Móvil 3.2 | Implementar | Perfil y hospitalización devuelven cédula, teléfono, correo, rol y datos clínicos | Devolver solo los campos de cada pantalla; enmascarar datos; separar el detalle clínico con permiso |
| **API-4.3** | Móvil 4.3 | En código / falta prueba | `mostrarTodasCitasHoy()` y `mostrarHospitalizacionesApk()` ya aceptan `limite`/`offset` (tope 500, default 200); falta prueba con volumen | Ejecutar con más de 200 registros y verificar tope y offset |

---

## P2 — 12

| ID | Código en ITEM.docx | Estado | Qué falta | Cómo se cierra |
|---|---|---|---|---|
| **DEF-C09** | Citas DEF-C09 | Verificar | Falta verificación integrada con BD/VPS de las respuestas JSON | Ejecutar 401/403/404/429 y un fallo de BD |
| **DEF-C11** | Citas DEF-C11 | Verificar | Falta ejecutar la prueba de `ValidacionNombre` | Probar apóstrofos, guiones, partículas y rechazo de HTML |
| **CM-06** | Control CM-06 | Verificar | Falta verificar con BD dos doctores homónimos | Ejecutar la consulta y comprobar dos filas distintas |
| **CM-07** | Control CM-07 | Verificar | Falta prueba de rol sin permiso `guardar` en `agregarSintoma` | Probar con rol sin permiso y adjuntar 403 |
| **CM-12** | Control CM-12 | Verificar | Falta la integración con BD de nombres duplicados y longitud | Probar duplicado, 2 y 26 caracteres |
| **CM-17** | Control CM-17 | Verificar | Falta verificación HTTP del `Content-Type` en errores | Comprobar `application/json` en éxito y en 403 |
| **CM-22** | Control CM-22 | Verificar | Falta verificar payloads con IDs hasheados | Confirmar que `personal_id_personal` e `id_patologiaDePaciente` no salen en claro |
| **OBS-01** | Facturación | Verificar | Falta ejecutar los casos `1`/`1.00` y totales con IVA | Ejecutar las pruebas con BD |
| **API-3.3** | Móvil 3.3 | Implementar | JSON inconsistente: listas crudas, `{pacientes,stats}` y 401 sin cifrar | Definir `{ok,data,error}` y cifrar también 401/403 |
| **API-4.1** | Móvil 4.1 | Verificar | No hay nueva medición de TTFB | Medir Citas, Hospitalización, Perfil, especialidades y login; adjuntar medianas y picos |
| **API-1.2** | Móvil 1.2 | Implementar | No hay SSL Pinning | Implementar pinning en la app y probar con proxy MITM |
| **API-FECHA** | Validación API 2.1 | Verificar | No se repitieron `inicio=hoy`, parámetro suelto y rango invertido | Ejecutar los casos y documentar el resultado |

---

## Orden de ataque

### Lote 1 — Evidencia de VPS (medio día)
1. `VPS-BACKUP` → restaurar y registrar.

> `CM-05` quedó verificado: 016 aplicada, 017 ejecutada y control 92 con patologías. `DB-DEPLOY` sigue pendiente por el dump, el test de esquema y la alineación de `slot_activo`.

### Lote 2 — VPS-1.4 (riesgo aceptado, sin acción)
`VPS-1.4` se mantiene como está: no se revoca DDL ni se saca la restauración web. Queda registrado en riesgos aceptados con revisión el 2027-03-07.

### Lote 3 — Código de seguridad y API (1–2 días)
5. `API-1.4` → rate limit.
6. `DEF-P01` → mensaje genérico en `update_paciente`.
7. `API-2.3` → paciente del doctor.
8. `API-3.2` → recortar campos.
9. `API-4.3` → paginación.
10. `API-3.3` → contrato JSON.

### Lote 4 — Pruebas con BD (1 día)
11. `CM-19`, `CM-02`, `INV-10`.
12. `CM-06`, `CM-07`, `CM-12`, `CM-17`, `CM-22`.
13. `DEF-C09`, `DEF-C11`, `OBS-01`.

> Este lote no cambia código; solo ejecuta y adjunta evidencia. Es el más rápido de cerrar.

### Lote 5 — App y medición (medio día)
14. `API-1.2` → SSL Pinning (repo de la app).
15. `API-4.1` → TTFB.
16. `API-FECHA` → casos de fecha.

---

## Huecos del ITEM.docx fuera de los 24

La profesora también evaluó estos puntos y no tienen ítem en el checklist:

| Código | Hallazgo | Impacto | Acción |
|---|---|---|---|
| Móvil 2.2 | Clave privada RSA `encrypt_private.key` embebida en la APK | Alto | Usar claves efímeras, rotar la actual; puede ser del repo de la app |
| DB 4.2 | No se registran intentos fallidos de login a la base de datos | Medio | Habilitar auditoría/log de intentos fallidos |
| Móvil 1.3 | CORS permisivo (`Access-Control-Allow-Origin: *`) | Medio | El checklist dice que CORS ya se cerró (SEC-11); adjuntar evidencia |
| Facturación DEF-10 | Estructura de errores inconsistente (JSON, HTML, 302, 500 vacío) | Media | Confirmar si se cerró o incluirlo |
| DB 2.4 | Retención de respaldos | Medio | Está dentro de VPS-BACKUP y de los riesgos aceptados; la profesora lo evalúa como ítem propio |

---

## Fuera de este plan

Los otros 26 ítems (SEC-02, SEC-03, SEC-04, SEC-01, DB-DEPLOY, DB-05, H-03, H-05/H-09, H-10, AI-VAL, H-06/H-07/H-08, H-11, H-15, DEF-05, OBS-02 y los P3) siguen en `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`. No son parte de la evaluación directa de la profesora, pero varios son P0 técnicos.
