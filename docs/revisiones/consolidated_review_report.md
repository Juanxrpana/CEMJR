# Informe consolidado de revisión (Goldfish)

**Documentos revisados**
- `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md` (A) — control/checklist de auditoría.
- `docs/correciones_auditoria.md` (B) — bitácora técnica de lo aplicado.

**Modo:** informe consolidado con todas las rúbricas.
**Alcance:** documento completo de ambos archivos. No hay `## Detailed Implementation Plan`, así que `DetailedRange = N/A` y la etapa 9 (Implementation Readiness) no aplica.
**Base observada:** repositorio en `e023b3ef`.
**Revisores:** zoom-out, catalizador inventivo, comprensión, diseño, estructura, estilo y zoom-out intermedio.
**GoldfishContext:** vacío (ninguno de los documentos contiene enlaces locales).

---

## Veredicto

Los documentos no son todavía una fuente de verdad operativa. La regla de cierre se incumple en la propia tabla, el alcance declarado no coincide con el contenido y hay contradicciones directas entre A y B sobre backups, rutinas legacy y el índice de citas.

La causa común no es de redacción: **el estado se mantiene a mano en un archivo compartido, sin un ejecutor de pruebas y sin dueño**. Mientras eso no cambie, cualquier reescritura vuelve a divergir.

Un dato de contexto: el mismo día, tres autores tocaron los dos documentos y se creó y borró un tercer tracker de 238 líneas (`f2968d41`). Eso explica la mayoría de las divergencias, no la mala intención de un autor.

---

# 🔴 Blockers

## B1. La regla de cierre se incumple en 15 filas y no hay ejecutor que permita cumplirla

- **Evidencia:** A, línea 9 ("código aplicado + prueba ejecutada + evidencia; sin evidencia no se marca cerrado") frente a SEC-04, DEF-C02, CM-19, CM-02, INV-10, H-03, DEF-C09, DEF-C11, CM-06, CM-07, CM-12, CM-17, CM-22, DEF-05, OBS-01 y OBS-02, que dicen "falta prueba", "pendiente de ejecución" o "falta ejecutar PHPUnit".
- **Causa raíz:** `tests/run.sh` solo ejecuta una lista fija de pruebas de facturación; `phpunit.xml` solo recoge `*Test.php` con mayúscula. Las pruebas nuevas (`*_test.php`) no las ejecuta nadie con un comando.
- **Riesgo:** el tablero mide código escrito, no riesgo verificado. Un P0 puede declararse cerrado sin haberse ejecutado contra BD o VPS.
- **Corrección:** `tests/run_all.sh` que recorra `tests/*_test.php` e imprima `ok/FALLO`; re-ejecutar y corregir los 15 estados con la salida real. `[x]` solo con comando, entorno, fecha y resultado.

## B2. El documento dice "solo pendientes", pero 62 de 91 filas están cerradas y se repiten en otra sección

- **Evidencia:** A, línea 7 frente a la tabla (62 `[x]`) y a "Ya cerrados / no volver a incluirlos" (109–166), que repite unos 33 IDs de la propia tabla.
- **Riesgo:** no responde "¿qué queda?". Obliga a leer 91 filas y a cruzar dos secciones; esa duplicación ya produjo divergencias reales.
- **Corrección:** borrar de la tabla las filas cerradas y la sección "Ya cerrados". Git es el archivo histórico. Dejar solo Abierto / Parcial / Verificar.

## B3. VPS-BACKUP está cerrado con la restauración real pendiente

- **Evidencia:** A, fila 8: "Cerrado… todos los tipos de restauración probados" `[x]`. B: casillas sin marcar para backfill de `.sha256`, confirmación en UI y "Restaurar en `bd_restore_test` el `.sql.gz` real del VPS" (490), mientras la línea 562 afirma que esa restauración sí se hizo. El cron aparece como 02:01 en A y `0 2` (02:00) en B.
- **Riesgo:** es el P0 de continuidad. Un backup sin restauración real no está probado.
- **Corrección:** una sola sección VPS-BACKUP, un solo horario y una línea de evidencia con fecha, archivo y resultado de la restauración. Mientras falte, el estado es `Parcial`.

## B4. DEF-06 y DB-05 se contradicen sobre rutinas legacy; el dump las recrea

- **Evidencia:** DEF-06 "Cerrado (BD): las rutinas legacy se eliminaron" `[x]`; DB-05 "siguen en BD" `[ ]`. `database/bd.sql` sigue creando `DescontarLotes`, `devolver_cantidad_insumos`, `devolver_insumo_hospitalizacion`, `insert_entrada`, `insert_insumo` y el evento `limpiar_reservas_vencidas` con `DEFINER=root`.
- **Riesgo:** si siguen en la base, se pueden invocar; si se borraron de la base pero no del dump, una restauración las reintroduce. Y con `DEFINER=root` se ejecutan con más privilegios que la app.
- **Corrección:** DB-05 como único dueño. `SHOW PROCEDURE STATUS`, `DROP PROCEDURE IF EXISTS` en migración idempotente, dump limpio. Recrear las dos rutinas que sí se usan (`insert_insumo`, `insert_entrada`) con `SQL SECURITY INVOKER`.

## B5. DEF-C02 tiene tres estados distintos para el mismo índice

- **Evidencia:** A, fila 13: "el índice existe en VPS; falta prueba funcional" y, en la misma celda, "falta ejecutar migración". B, línea 123: "falta confirmar el índice". El ítem está `[x]`.
- **Riesgo:** es el control que impide la doble reserva. Si el índice no existe, el P0 sigue vivo en producción.
- **Corrección:** `SHOW INDEX FROM bd.cita WHERE Key_name='uq_cita_slot_activo'` en el VPS y una sola frase de estado. Sin esa salida, `[ ]`.

## B6. El despliegue de esquema está incompleto y contradice la cabecera

- **Evidencia:** A declara el VPS en 012–015, lo que excluye 009, 010 y 011, aunque SEC-01, DEF-C04 y DEF-C02 están cerrados. B, "Notas de despliegue" solo ordena aplicar `009`. Existe `016_patologia_por_control.sql`, pero `015_schema_migrations.sql` registra solo 002–015, `database/bd.sql` inserta solo 002–015 y `tests/esquema_reproducible_test.php` comprueba solo 012–015. CM-05 está cerrado sobre la 016.
- **Riesgo:** desplegar el código actual sin la 016 rompe la consulta de patologías por `id_control`. El dump y el registro de migraciones quedan incoherentes.
- **Corrección:** secuencia única `009 → 016`; añadir 016 a `schema_migrations`, al dump y al test; comparar `database/migraciones/` con `schema_migrations` antes de desplegar.

## B7. La restauración web obliga a DDL en la app y a un rclone escribible

- **Evidencia:** VPS-1.4 justifica que `cemjr_app` conserve `CREATE, DROP, ALTER, EVENT, TRIGGER` "porque el módulo de respaldo/restauración usa esas credenciales". La migración 006 concede además `CREATE ROUTINE`, `ALTER ROUTINE`, `RELOAD`, `REPLICATION CLIENT`, `PROCESS` y `SELECT ON mysql.proc`. `www` puede leer un `rclone.conf` con escritura sobre `midi-crypt`.
- **Riesgo:** una inyección SQL o un RCE hereda DDL sobre la base clínica y capacidad de borrar respaldos. El escaneo de SQL no compensa: permite `DROP TABLE`/`TRUNCATE`, que un dump necesita.
- **Corrección:** quitar la restauración de la web. Dejar listar y descargar; restaurar por CLI/SSH como operador. Revocar de `cemjr_app` DDL, `ALTER ROUTINE`, `EVENT` y `TRIGGER`; dejar DML más `EXECUTE` solo sobre `insert_insumo` e `insert_entrada`.
- **Nota:** la propuesta anterior de usuario `cemjr_restore` + staging + rclone read-only es sobreingeniería para este equipo mientras el cron ya hace el backup. Si se exige restauración web, entonces sí se justifica.

## B8. No hay dueño del estado

- **Evidencia:** tres autores (`Juanxrpana`, `DixonDanielGit`, `Tecrato`) editaron los mismos documentos el 2026-12-06; se creó y borró un tracker de 238 líneas en `f2968d41`; A dice "para que luego el equipo la reparta".
- **Riesgo:** cada autor conserva su narrativa en los merges. Ahí nacen DEF-06/DB-05, VPS-BACKUP y DEF-C02.
- **Corrección:** un dueño único que cambia la columna Estado; los demás solo aportan evidencia. Usar issues para repartir trabajo. No crear otro tracker.

---

# 🟡 Majors

## M1. H-03 está cerrado con la firma desactivada para `/orientar`

- A, fila 51: "Cerrado (código)" y "Pendiente: activar `REQUIERE_FIRMA_IDENTIDAD=true`". Los endpoints privilegiados exigen firma, pero el principal no.
- **Corrección:** cerrar solo con evidencia de 401/403 sin firma en el VPS.

## M2. Riesgos aceptados sin dueño, fecha ni control compensatorio

- VPS-1.4, VPS-4.3 y retención de backups dicen "por el responsable", sin nombre, rol ni revisión.
- **Corrección:** sección de cinco líneas: `ID | Decisión | Fecha | Responsable | Consecuencia | Revisión`. Sin esos campos no está aceptado: está omitido.

## M3. Sin responsable ni fecha por ítem (recomendación matizada)

- Los revisores de diseño y estilo piden columnas de dueño y fecha. El zoom-out intermedio lo considera sobreingeniería para tres personas.
- **Resolución:** no añadir seis columnas. Un dueño único del documento, issues para asignar ítems abiertos y una sección corta de riesgos aceptados con fecha y responsable. La trazabilidad fina vive en git y en los issues, no en la tabla.

## M4. SEC-01 no conserva trazabilidad por factura

- La tasa manual se guarda en la misma tabla con `origen=MANUAL` y `tasaOficialDelDia()` toma "la fila de hoy". La factura no guarda `id_tasa`, origen ni usuario; el fallback no caduca.
- **Corrección:** separar tasa oficial de aplicada, persistir snapshot en la factura y limitar el fallback con confirmación registrada.

## M5. B mezcla registro histórico con runbook y tiene dos secciones VPS-BACKUP

- B se titula "aplicadas" pero incluye "Opción recomendada", "Si prefieres" y placeholders. Hay dos `## VPS-BACKUP` con horarios distintos.
- **Corrección:** una sola sección con la línea real de cron; mover alternativas a un anexo de descartes o eliminarlas. No separar en dos documentos si no se van a mantener: marcar cada bloque como `Aplicado` o `Recomendado`.

## M6. Faltan definiciones y las referencias no son resolubles

- Prefijos y estados sin glosario; "EGM", "TTFB", "GFS", "MITM", "backfillear" sin expandir; `docs/01`, `docs/05`, `docs/08` sin ruta ni título; "AI-T4" y "MIDI" usados para cuatro cosas distintas.
- **Corrección:** definiciones inline en la primera aparición y rutas completas. No crear un glosario aparte.

## M7. Evidencias "VPS confirmó" sin salida, fecha ni ejecutor

- A, líneas 49, 89 y 90, sin comando ni salida.
- **Corrección:** comando, salida literal, host, fecha y ejecutor.

## M8. "Fuera de alcance" y "Riesgo aceptado" se solapan con la tabla

- VPS-1.4 y VPS-4.3 están `[x]` y otra vez "fuera de alcance"; API-1.4 está abierto y fuera de alcance; `schema_migrations` está cerrado y "si no se implementa". El bug de visibilidad de controles no tiene ID.
- **Corrección:** una sección de riesgos aceptados; "Fuera de alcance" solo para lo nunca auditado; dar ID al bug y marcarlo `Diferido`.

## M9. La base declarada no corresponde al código

- A declara `0f61f84c`; el repositorio está en `e023b3ef`. `ControllerChat.php:72` ya no contiene `peticion_id` (está en la 98).
- **Corrección:** anclar a `git rev-parse HEAD` o a un tag y preferir `archivo:function` sobre números de línea.

## M10. Inconsistencias operativas concretas

- `database/respaldos` frente a `database/r` (el `.env` real usa `database/r`).
- `schema_migrations`: "002–015 (14 filas)" frente a "012–015".
- `API-2.3` y `AI-PAC` son el mismo defecto; `H-08` aparece cerrado y parcial a la vez.

---

# 🟢 Nits

- Numeración con salto 67→69 y columna `#` inestable.
- Nombre `correciones_auditoria.md` con error ortográfico.
- Notas históricas dentro de filas operativas.
- La columna "Qué falta" contiene el defecto original, no la tarea pendiente.
- Jerga sin definir.

---

# Remediaciones rechazadas por sobreingeniería

- Anexo histórico append-only y sección "Ya cerrados": git ya guarda el histórico.
- Columnas de dueño, fecha y commit por fila.
- Glosario e índice como documentos nuevos.
- Runbook separado: basta un `DEPLOY.md` de una página.
- CI con staging: `run_all.sh` local antes de desplegar.
- Runner de migraciones: lista ordenada y `schema_migrations` informativo.
- Matriz formal de restauración: una línea con fecha, archivo y resultado.
- Usuario `cemjr_restore` + staging + rclone read-only mientras exista restauración web: se resuelve quitando la restauración web.
- SSL pinning, Redis para rate limit, CSP con nonces y reescritura de historial de git: no ahora.

---

# Deuda aceptable y deuda que no lo es

**Aceptar con dueño y revisión a 3–6 meses**
- VPS-4.3 sin alertas: el proveedor no las ofrece; revisión semanal del log.
- Retención remota con umbral de tamaño y fecha de revisión, no "indefinida".
- Sin SSL pinning: HTTPS más HSTS es suficiente.
- Sin CI, solo si `run_all.sh` se ejecuta antes de desplegar.
- Sin medición de TTFB mientras no haya síntoma.
- CSP básica y HSTS ahora; nonces después.
- `schema_migrations` informativo sin runner.

**No aceptar**
- SEC-02 y SEC-03: bypass de autenticación.
- DEF-P01: fuga de `SQLSTATE`; una línea.
- API-1.4: `REMOTE_ADDR` y contador atómico en BD; sin Redis.
- DDL en la app, `DEFINER=root` y restauración web.
- `016` sin aplicar, `[x]` sin prueba y H-03 con la firma apagada.
- API-2.3 / AI-PAC: acceso entre doctores a datos de pacientes.
- Backup sin restauración real.
- SEC-06: rotar las claves; no reescribir el historial.

---

# Secuencia mínima

1. Un dueño del documento; borrar filas `[x]` y "Ya cerrados". Quedan ~15 filas.
2. Sustituir el checkbox por `Estado` + `Disposición`; cualquier fila con "falta" o "pendiente" es `Abierto`.
3. Crear `tests/run_all.sh`, ejecutarlo y corregir los 15 estados con la salida real.
4. Aplicar `016` en el VPS, registrarla en `schema_migrations`, añadirla a `bd.sql` y dejar la secuencia `009 → 016`.
5. `SHOW INDEX` y `SHOW PROCEDURE STATUS`; eliminar rutinas legacy de BD y dump; cerrar DEF-C02 y DB-05.
6. Restaurar un `.sql.gz` real del VPS en `bd_restore_test` y anotar fecha y resultado. VPS-BACKUP sigue `Parcial` hasta entonces.
7. Revocar DDL de `cemjr_app`; desactivar restauración web; rotar credenciales de TestLink/Selenium.
8. Re-probar cinco P0/P1 (SEC-02, SEC-03, DEF-P01, API-1.4, DEF-C02) con alguien que no los escribió.

**Esfuerzo estimado:** pasos 1–2, una hora; 4–6, un día con VPS; 7, dos horas; 8, una hora.

---

# Trazabilidad por etapa

| Etapa | Informe | Aportes principales |
|---|---|---|
| 5 | `zoom_out_report.md` | CM-05/016, DEF-06/DB-05, criterio de cierre, checklist de despliegue, VPS-BACKUP, base declarada |
| 5 | `stage5b_inventive_report.md` | Restauración con DDL, SEC-01, riesgos sin dueño, bitácora sin retención, doble VPS-BACKUP |
| 6 | `comprehension_report.md` | Alcance engañoso, AI-T4/MIDI sin definir, estados sin glosario, contradicciones de VPS-BACKUP y DEF-C02 |
| 7 | `critic_report.md` | Consolidación de blockers y matriz de las tres rúbricas |
| 7 | `stage7_design_report.md` | Cierres sin despliegue, H-03 apagado, falta de dueño/fecha, evidencia sin salida |
| 7 | `stage7_structural_report.md` | Doble fuente de verdad, columnas, duplicación, navegación, plantillas |
| 7 | `stage7_style_report.md` | Ambigüedad, voz pasiva, tiempos verbales, rutas y rangos inconsistentes |
| 8 | `intermediate_zoom_out_report.md` | Causa raíz (tooling y dueño), grants DDL reales, restauración web como dead-end, sobreingeniería, secuencia mínima |

---

# Límites de esta revisión

- Es una revisión documental. Las afirmaciones fuertes se verificaron contra el repositorio (grants de la 006, rutinas `DEFINER=root`, `tests/run.sh`, `phpunit.xml`, autores y commits), pero no se ejecutó el sistema ni el VPS.
- Los documentos cambiaron durante la revisión por otros autores. Las referencias de línea corresponden a `e023b3ef`; si el archivo se sigue editando, pueden desplazarse.
- La etapa 9 no se ejecutó: no existe plan de implementación detallado en ninguno de los dos documentos.
