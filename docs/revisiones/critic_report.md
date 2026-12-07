# Critic Review (Stage 7) — informe consolidado

**Documentos revisados**
- `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md` (A)
- `docs/correciones_auditoria.md` (B)

**Alcance:** documento completo (FeatureRange 1..End; DetailedRange N/A). GoldfishContext vacío.
**Revisores:** diseño (`design_critic`), estructura (`structural`), estilo (`style`).
**Base observada:** repositorio en `e023b3ef`.

**Veredicto:** los documentos no sirven todavía como fuente de verdad operativa. La regla de cierre se incumple en la propia tabla, el alcance declarado no coincide con el contenido, y hay contradicciones de estado entre A y B sobre backups, rutinas legacy y el índice de citas. Los tres revisores llegan a los mismos blockers por caminos distintos.

---

# Blockers

## B1. La regla de cierre se incumple en 15 filas marcadas `[x]`

- **Fuentes:** zoom-out #3, diseño #6, estilo #2, estructural #2.
- **Evidencia:** A, línea 9 ("código aplicado + prueba ejecutada + evidencia; sin evidencia no se marca cerrado") frente a filas SEC-04, DEF-C02, CM-19, CM-02, INV-10, H-03, DEF-C09, DEF-C11, CM-06, CM-07, CM-12, CM-17, CM-22, DEF-05, OBS-01 y OBS-02, que dicen "falta prueba", "pendiente de ejecución" o "falta ejecutar PHPUnit".
- **Riesgo:** el tablero mide código escrito, no riesgo verificado. Un P0 de concurrencia o sesión puede declararse cerrado sin haberse ejecutado nunca contra BD o VPS.
- **Corrección:** vocabulario cerrado y una sola columna de estado: `Abierto`, `En código`, `Verificado local`, `Verificado VPS`, `Riesgo aceptado`. `[x]` solo para verificado o aceptado. Prohibir `[x]` si la celda contiene "falta", "pendiente" o "sin ejecutar". Cada evidencia debe incluir comando, entorno, fecha, salida y responsable.

## B2. El documento dice "solo pendientes", pero 62 de 91 filas están cerradas y se repiten en otra sección

- **Fuentes:** comprensión #1, diseño #7, estilo #1, estructural #1 y #4.
- **Evidencia:** A, línea 7 frente a la tabla (62 `[x]`) y a "Ya cerrados / no volver a incluirlos" (líneas 109–166), que repite unos 33 IDs de la propia tabla (SEC-01, SEC-05, DEF-C01, DEF-C02, DEF-C04, CM-01, VPS-3.2, DB-03, DB-06, DB-SCHEMA…).
- **Riesgo:** el documento no responde "¿qué queda?". Obliga a leer 91 filas y a cruzar dos secciones, y esa duplicación ya produjo divergencias reales.
- **Corrección:** A queda como índice de pendientes (solo Abierto / Parcial / Verificar). Lo cerrado pasa a un anexo histórico append-only, indexado por ID. Eliminar "Ya cerrados" o convertirlo en enlace al anexo.

## B3. VPS-BACKUP está cerrado con la restauración real pendiente

- **Fuentes:** zoom-out #5, diseño #9, estilo #4, estructural #2.
- **Evidencia:** A, fila 8: "Cerrado… todos los tipos de restauración probados" `[x]`. B: casillas sin marcar para backfill de `.sha256`, confirmación en UI y "Restaurar en `bd_restore_test` el `.sql.gz` real del VPS" (línea 490), mientras la línea 562 afirma que esa restauración sí se hizo. El cron aparece como 02:01 en A y como `0 2` (02:00) en B.
- **Riesgo:** es el P0 de continuidad. Declararlo cerrado sin una restauración real registrada es exactamente lo que una auditoría no puede aceptar.
- **Corrección:** una sola sección VPS-BACKUP y una matriz tipo/archivo/fecha/operador/resultado/log. Mientras quede una casilla abierta, el estado es `Parcial`. Fijar un único horario de cron.

## B4. DEF-06 y DB-05 se contradicen sobre las rutinas legacy

- **Fuentes:** zoom-out #2, diseño #3, inventivo #9.
- **Evidencia:** A, DEF-06 "Cerrado (BD): las rutinas legacy se eliminaron" `[x]`; DB-05 "siguen en BD, sin uso en código" `[ ]`. `database/bd.sql` líneas 28 y 220 siguen creando `DescontarLotes` y `devolver_insumo_hospitalizacion`.
- **Riesgo:** si siguen en la base, cualquiera con acceso puede invocarlas; si se eliminaron de la base pero no del dump, una restauración las reintroduce.
- **Corrección:** DB-05 como único dueño. Cerrar solo con `SHOW PROCEDURE STATUS` sin las rutinas, `DROP PROCEDURE IF EXISTS` en migración idempotente y `bd.sql` limpio.

## B5. DEF-C02 tiene tres estados distintos para el mismo índice

- **Fuentes:** zoom-out #6, diseño #1, estilo #3.
- **Evidencia:** A, fila 13: "el índice existe en VPS; falta prueba funcional" y, en la misma celda, "falta ejecutar migración". B, línea 123: "falta confirmar el índice". El ítem está `[x]`.
- **Riesgo:** es el control que impide la doble reserva. Si no existe el índice, el P0 sigue vivo en producción.
- **Corrección:** adjuntar `SHOW INDEX FROM bd.cita WHERE Key_name='uq_cita_slot_activo'` del VPS y dejar una sola frase de estado. Sin esa salida, `[ ]`.

## B6. El despliegue de esquema está incompleto y contradice la cabecera

- **Fuentes:** zoom-out #1 y #4, diseño #1.
- **Evidencia:** A declara el VPS en migraciones 012–015, lo que excluye 009, 010 y 011, aunque SEC-01, DEF-C04 y DEF-C02 están cerrados. B, "Notas de despliegue" solo ordena aplicar `009`. Existe `016_patologia_por_control.sql`, pero `015_schema_migrations.sql` registra solo 002–015, `database/bd.sql` inserta solo 002–015 y `tests/esquema_reproducible_test.php` comprueba solo 012–015. CM-05 está cerrado sobre la 016.
- **Riesgo:** desplegar el código actual sin la 016 rompe la consulta de patologías por `id_control`. El dump y el registro de migraciones quedan incoherentes.
- **Corrección:** secuencia única `002 → 016`; añadir 016 a `schema_migrations`, al dump y al test; verificar con una comparación entre `database/migraciones/` y `schema_migrations` antes de desplegar.

## B7. La restauración usa el usuario DDL de la aplicación y `www` accede al remoto de respaldos

- **Fuente:** inventivo #2.
- **Evidencia:** A, VPS-1.4 justifica que `cemjr_app` conserve `CREATE, DROP, ALTER, EVENT, TRIGGER` "porque el módulo de respaldo/restauración usa esas credenciales"; B afirma que `root` queda para restauración y que el usuario que restaura no debe tener `FILE`/`SUPER`. Además `www` puede leer el `rclone.conf` con acceso a `midi-crypt:midi/db`.
- **Riesgo:** una inyección SQL o un RCE hereda DDL sobre la base clínica y capacidad de borrar respaldos. El escaneo de SQL no compensa: permite `DROP TABLE`/`TRUNCATE`, que un dump necesita.
- **Corrección:** usuario `cemjr_restore` separado, restauración en `bd_restore_test` con promoción controlada, y rclone de solo lectura para `www`. `cemjr_app` queda en DML + `EXECUTE`.

---

# Majors

## M1. H-03 está cerrado con la firma desactivada para `/orientar`

- **Fuentes:** diseño #2, inventivo #6.
- **Evidencia:** A, fila 51: "Cerrado (código)" y "Pendiente: activar `REQUIERE_FIRMA_IDENTIDAD=true`". Los endpoints privilegiados ya exigen firma, pero el endpoint principal sigue aceptando headers sin firmar.
- **Corrección:** separar "código listo" de "activo en producción"; cerrar solo con evidencia de 401/403 sin firma en el VPS.

## M2. Riesgos aceptados sin dueño, fecha ni control compensatorio

- **Fuentes:** diseño #4, estilo #5, zoom-out #9, inventivo #7.
- **Evidencia:** "Riesgo aceptado por el responsable" en VPS-1.4, VPS-4.3 y retención de backups. No hay nombre, rol, fecha de revisión ni control alternativo.
- **Corrección:** sección "Riesgos aceptados" con `ID | Decisión | Fecha | Responsable | Consecuencia | Revisión`. Sin esos campos, el ítem no está aceptado: está omitido.

## M3. No hay responsable ni fecha objetivo por ítem

- **Fuente:** diseño #8.
- **Evidencia:** las columnas de A no incluyen dueño, fecha, migración/commit ni enlace a evidencia.
- **Corrección:** añadir `Responsable`, `Fecha objetivo`, `Migración/commit`, `Evidencia` y conteos por prioridad en la cabecera.

## M4. SEC-01 no conserva trazabilidad por factura

- **Fuentes:** diseño #5, inventivo #3.
- **Evidencia:** la tasa manual se guarda en la misma tabla con `origen=MANUAL` y `tasaOficialDelDia()` toma "la fila de hoy". La factura no guarda `id_tasa`, origen ni usuario. El fallback usa "la última tasa guardada" sin caducidad.
- **Corrección:** separar tasa oficial de aplicada, persistir snapshot en la factura y limitar el fallback con confirmación registrada.

## M5. B mezcla registro histórico con runbook y contiene dos VPS-BACKUP

- **Fuentes:** estilo #6, estructural #3 y #10, zoom-out #10.
- **Evidencia:** B se titula "correcciones aplicadas" pero incluye "Opción recomendada", "Si prefieres", placeholders como `/ruta/al/backup_midi.sh` y dos secciones `## VPS-BACKUP` con horarios distintos.
- **Corrección:** separar registro (pasado, hechos) de runbook (imperativo, pasos). Fusionar las dos secciones y dejar la línea real de cron.

## M6. Falta glosario, convenciones e índice; las referencias no son resolubles

- **Fuentes:** comprensión #2–#7 y #12, estructural #6, estilo #10.
- **Evidencia:** prefijos SEC/DEF/CM/INV/VPS/DB/H/AI sin definir; estados `ACT`/`DES`/`BLOQUED` sin glosario; "EGM", "TTFB", "GFS", "MITM", "backfillear" sin expandir; referencias `docs/01`, `docs/05`, `docs/08` sin ruta ni título; "AI-T4" y "MIDI" usados para cuatro cosas distintas (componente, cron, SQLite, remoto rclone).
- **Corrección:** bloque inicial con objetivo, audiencia, convenciones, glosario e índice; rutas completas; separar AI-T4, backup MIDI, `storage/midi.db` y `midi-crypt`.

## M7. Evidencias "VPS confirmó" sin salida, fecha ni ejecutor

- **Fuente:** diseño #10.
- **Evidencia:** A, líneas 49, 89 y 90 ("VPS confirmó `SHOW INDEX`", "`SELECT COUNT(*) = 14`", "columnas `decimal(12,2)`") sin comando ni salida.
- **Corrección:** adjuntar comando, salida literal, host, fecha y ejecutor; separar runbook de registro de aplicación.

## M8. "Fuera de alcance" y "Riesgo aceptado" se usan como sinónimos y se solapan con la tabla

- **Fuentes:** estructural #9, zoom-out #11.
- **Evidencia:** VPS-1.4 y VPS-4.3 están `[x]` en la tabla y otra vez en "Fuera de alcance"; API-1.4 está Abierto y "fuera de alcance"; `schema_migrations` está Cerrado y "si no se implementa". La visibilidad de controles es un bug funcional sin ID.
- **Corrección:** una sección "Riesgos aceptados"; "Fuera de alcance" solo para lo nunca auditado; dar ID al bug de visibilidad.

## M9. La base declarada no corresponde al código que se revisa

- **Fuente:** zoom-out #8.
- **Evidencia:** A declara `0f61f84c`, pero el repositorio está en `e023b3ef` y los documentos cambiaron después. `ControllerChat.php:72` ya no contiene `peticion_id` (está en la línea 98).
- **Corrección:** anclar la evidencia a `git rev-parse HEAD` o a un tag; preferir `archivo:function` sobre números de línea.

## M10. Inconsistencias operativas concretas

- Ruta de backups: `database/respaldos` en B línea 406 frente a `database/r` en B líneas 459 y 496 (estilo #8). El `.env` real usa `database/r`.
- `schema_migrations`: "002–015 (14 filas)" frente a "012–015" en la misma sección (estilo #9).
- `API-2.3` y `AI-PAC` describen el mismo defecto y no están fusionados; `H-08` aparece cerrado y parcial a la vez (diseño, observación transversal).

---

# Nits

- Numeración con salto 67→69 y total 91 pese a llegar a 92; columna `#` inestable (estructural #10, zoom-out #12).
- Nombre `correciones_auditoria.md` con error ortográfico (estructural #10).
- Notas históricas dentro de filas operativas ("la fila estaba desactualizada", "el SHA-256 no estaba en el ítem original") (estructural #10).
- Columna "Qué falta" contiene el defecto original, no la tarea pendiente (comprensión #6, estilo #7).
- Jerga sin definir (estilo #10).

---

# Matriz de trazabilidad

| Hallazgo consolidado | Zoom-out | Inventivo | Comprensión | Diseño | Estructura | Estilo |
|---|---|---|---|---|---|---|
| B1 regla de cierre | #3 | #1 | — | #6 | #2 | #2 |
| B2 alcance y duplicación | #7 | — | #1 | #7 | #1, #4 | #1 |
| B3 VPS-BACKUP | #5 | #4 | #8 | #9 | #2 | #4 |
| B4 DEF-06/DB-05 | #2 | #9 | — | #3 | — | — |
| B5 DEF-C02 | #6 | #5 | #11 | #1 | — | #3 |
| B6 esquema/016/009-011 | #1, #4 | — | #9 | #1 | — | #9 |
| B7 restauración con DDL | — | #2 | — | #4 | — | — |
| M1 H-03 flag | — | #6 | — | #2 | — | — |
| M2 riesgos sin dueño | #9 | #7 | — | #4 | #9 | #5 |
| M3 sin dueño/fecha | — | — | — | #8 | — | — |
| M4 SEC-01 | — | #3 | — | #5 | — | — |
| M5 registro vs runbook | #10 | #10 | #8 | — | #3, #10 | #6 |
| M6 glosario/referencias | — | — | #2–#7 | — | #6 | #10 |
| M7 evidencia VPS | — | — | — | #10 | — | — |
| M8 fuera de alcance | #11 | — | — | — | #9 | — |
| M9 base/commit | #8 | — | — | — | — | — |
| M10 inconsistencias | — | — | #8, #11 | — | — | #8, #9 |
