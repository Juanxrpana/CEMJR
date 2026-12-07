# Stage 5 — Zoom Out (informe consolidado)

**Documentos objetivo**
- `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`
- `docs/correciones_auditoria.md`

**Alcance:** documento completo (FeatureRange 1..End; DetailedRange N/A). GoldfishContext vacío.
**Base observada:** repositorio en `e023b3ef` (posterior a `0f61f84c`, que es el commit declarado en el documento).
**Revisores:** zoom-out (Skeptical Architect) + catalizador inventivo (TRIZ).

**Veredicto del zoom-out:** los documentos todavía no son una fuente de verdad operativa fiable. Mezclan checklist, bitácora de cambios y runbook; el estado "cerrado" no es verificable en varios P0 y hay contradicciones directas entre ambos archivos.

---

# A. Hallazgos del zoom-out

## 1. CM-05 cerrado sobre una migración que el VPS no tiene registrada

- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 22 / línea 36 (CM-05); `correciones_auditoria.md`, líneas 566–577 y 622–632; `database/migraciones/015_schema_migrations.sql`, líneas 21–35.
- **Hallazgo:** CM-05 figura como "Cerrado" y `[x]` con evidencia basada en la migración `016_patologia_por_control.sql`. Pero el encabezado del documento 1 (línea 6) afirma que el VPS está en migraciones 012–015; `015_schema_migrations.sql` registra solo 002–015; `database/bd.sql` inserta solo 002–015 en `schema_migrations`; y `tests/esquema_reproducible_test.php` solo comprueba 012–015. El documento 2 ni siquiera menciona la 016. Mientras tanto, `ModeloControl.php:238` consulta `pdp.id_control` y `ModeloHospitalizacion.php:1035` inserta en `id_control`.
- **Por qué importa:** si el código se despliega en el VPS sin la 016, la consulta y el guardado de patologías por control fallan con columna desconocida. El ítem está cerrado sobre una migración no aplicada y sin prueba asociada; además, el dump y el registro de migraciones quedan incoherentes.
- **Recomendación concreta:** aplicar `016` en el VPS, insertar su fila en `schema_migrations`, añadirla a `database/bd.sql` y al test de esquema, y adjuntar la salida de `SHOW COLUMNS`/`SHOW INDEX`. Hacer la 016 idempotente o documentar explícitamente que es de ejecución única. No marcar CM-05 hasta tener la prueba en VPS.

## 2. DEF-06 y DB-05 se contradicen sobre las rutinas legacy

- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 62 / línea 76 (DEF-06) y fila 75 / línea 88 (DB-05); `database/bd.sql`, líneas 28 y 220.
- **Hallazgo:** DEF-06 dice "las rutinas legacy se eliminaron en la BD en una ejecución aparte" y está marcado `[x]`. DB-05 dice que `DescontarLotes` y `devolver_insumo_hospitalizacion` "siguen en BD, sin uso en código" y queda `[ ]`. El propio `database/bd.sql` sigue creando ambas rutinas.
- **Por qué importa:** una de las dos afirmaciones es falsa para el mismo entorno. Si las rutinas siguen en la base, DEF-06 está mal cerrado; si se eliminaron de la base pero no del dump, una restauración las reintroduce. No hay `SHOW PROCEDURE STATUS` ni log que respalde la "ejecución aparte".
- **Recomendación concreta:** adjuntar la salida real de `SHOW PROCEDURE STATUS` y del `DROP PROCEDURE` ejecutado. Eliminarlas también de `database/bd.sql` o reabrir DEF-06. Dejar DB-05 como único ítem de seguimiento y cerrarlo con la misma evidencia.

## 3. Quince ítems marcados `[x]` siguen admitiendo prueba pendiente

- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 9 (criterio de cierre) y filas con `[x]` que contienen "Falta…" en la evidencia: SEC-04, DEF-C02, CM-19, CM-02, INV-10, H-03, DEF-C09, DEF-C11, CM-06, CM-07, CM-12, CM-17, CM-22, DEF-05, OBS-01 y OBS-02.
- **Hallazgo:** el documento define que un ítem se cierra con "código aplicado + prueba ejecutada + evidencia". Sin embargo, 15 de las 62 filas con `[x]` dicen literalmente "Falta ejecutar…", "Falta prueba…" o "Pendiente…". Varias son P0/P1, como SEC-04 ("falta prueba HTTP funcional en VPS"), DEF-C02 ("falta ejecutar migración y prueba en VPS") e INV-10 ("falta ejecutar la prueba con BD").
- **Por qué importa:** el estado "cerrado" deja de significar "verificado". Un lector no puede distinguir entre código escrito, código probado y código desplegado. Eso invalida la lista como control de auditoría y permite que regresiones pasen como cerradas.
- **Recomendación concreta:** separar estados: `Abierto`, `Código aplicado`, `Verificado local`, `Verificado VPS`, `Aceptado`. Reservar `[x]` solo para "Verificado". Mover las 15 filas a `[ ]` o a "Código aplicado, pendiente de prueba". Añadir a cada evidencia: comando, fecha, entorno y salida o enlace al log.

## 4. La checklist final de despliegue solo menciona la migración 009

- **Severidad:** Blocker
- **Archivo y sección/línea:** `correciones_auditoria.md`, líneas 705–710 ("Notas de despliegue") y 622–632 ("Aplicar en VPS"); `CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 6.
- **Hallazgo:** las notas finales de despliegue dicen únicamente "Aplicar la migración `009_tasa_cambio_oficial.sql`". El bloque de esquema aplica 012–015 y omite 016. El documento 1 declara el VPS en 012–015. No hay una lista única y ordenada de migraciones requeridas por el código actual.
- **Por qué importa:** un despliegue que siga la checklist final puede dejar la base por detrás del código: faltan 010, 011, 016 y potencialmente 012–015 en una instalación nueva. El resultado es un fallo en tiempo de ejecución, no un aviso de despliegue.
- **Recomendación concreta:** sustituir las notas por una sola secuencia `002 → 016` o por una precondición verificable: comparar los archivos de `database/migraciones/` con `schema_migrations` y abortar el despliegue si hay diferencias. Enlazar esa comprobación desde ambos documentos.

## 5. VPS-BACKUP está cerrado con "todas las restauraciones probadas", pero el documento 2 deja una pendiente

- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 8 / línea 22 (VPS-BACKUP); `correciones_auditoria.md`, líneas 481–491 y 555–562.
- **Hallazgo:** el documento 1 afirma que se probaron "todos los tipos de restauración" (VPS ZIP, VPS `.sql.gz`, nube e importados). El documento 2 mantiene sin marcar: "Generar `.sha256` para los ZIP viejos", "Confirmar en la UI…" y "Restaurar en `bd_restore_test` el `.sql.gz` real del VPS" (línea 490). Pocas líneas después, la línea 562 afirma que la prueba "restaura un `.sql.gz` real en `bd_restore_test`". No queda claro si es el del VPS o uno local.
- **Por qué importa:** el respaldo es un P0 de continuidad. Declararlo cerrado con una restauración real pendiente es exactamente el tipo de evidencia que no se puede aceptar en una auditoría. Además, la contradicción interna del documento 2 impide saber qué se probó.
- **Recomendación concreta:** hacer una matriz de restauración con columnas: tipo, archivo/fecha, operador, resultado, log. Adjuntar la salida de `sha256sum -c`, `rclone check` y la restauración real del `.sql.gz` del VPS. Mientras la línea 490 siga sin marcar, VPS-BACKUP debe quedar como "Parcial", no `[x]`.

## 6. DEF-C02 dice a la vez que el índice existe y que no se ejecutó en VPS

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 13 / línea 27 (DEF-C02); `correciones_auditoria.md`, línea 123.
- **Hallazgo:** la columna "Qué falta" dice "índice `uq_cita_slot_activo` existe en VPS; falta prueba funcional". La evidencia de la misma fila dice "Falta ejecutar migración y prueba en VPS". El documento 2 dice "En el VPS falta confirmar el índice". Tres afirmaciones sobre el mismo estado de producción que no coinciden.
- **Por qué importa:** es el control que impide doble reserva de una franja. Si el índice no existe, el P0 sigue abierto; si existe, solo falta la prueba. La documentación no permite decidir cuál de las dos cosas es verdad.
- **Recomendación concreta:** ejecutar `SHOW INDEX FROM bd.cita WHERE Key_name = 'uq_cita_slot_activo'` en el VPS y adjuntar la salida. Dejar una sola frase de estado: "índice presente, prueba funcional pendiente" o "migración 011 pendiente". Eliminar la ambigüedad antes de mantener el `[x]`.

## 7. La lista se define como "solo pendientes", pero contiene 62 cerrados y los repite en otra sección

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 7 y líneas 109–166 ("Ya cerrados / no volver a incluirlos").
- **Hallazgo:** la línea 7 dice que la lista incluye "solo lo que sigue abierto, parcial o pendiente de verificación". De 91 filas, 62 están `[x]`. Además, la sección "Ya cerrados" repite IDs que siguen en la tabla: SEC-01, SEC-04, SEC-05, DEF-C01/C02/C03/C04/C05/C06/C07/C08/C10, CM-01, VPS-3.2, DB-03, DB-06, DB-SCHEMA, etc.
- **Por qué importa:** el documento no responde a la pregunta operativa "¿qué queda por hacer?". Obliga a leer 91 filas y a cruzar dos secciones. Esa duplicación ya produjo divergencias (DEF-06/DB-05, VPS-BACKUP, estado del VPS), y seguirá produciéndolas.
- **Recomendación concreta:** dejar una tabla de ítems abiertos, ordenada por prioridad, y mover todo lo cerrado a un registro aparte, append-only, indexado por ID. La sección "Ya cerrados" debe ser solo un índice de IDs, no una segunda narrativa de evidencia.

## 8. La base declarada (`0f61f84c`) no es el código que contiene la documentación

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 6.
- **Hallazgo:** el encabezado dice "código local al commit `0f61f84c`". El repositorio está en `e023b3ef`, seis commits por delante, y los propios documentos se modificaron después de `0f61f84c` (por ejemplo, en `eec39173`). Las evidencias con fechas 2026-12-06 y referencias de línea no están ancladas a un commit reproducible.
- **Por qué importa:** una auditoría no puede verificar una afirmación si no sabe sobre qué versión del código se hizo. Las referencias de línea ya derivan: el documento 1 cita `ControllerChat.php:72`, pero `peticion_id` está en la línea 98.
- **Recomendación concreta:** registrar en cada bloque de evidencia el resultado de `git rev-parse HEAD`, la fecha y el entorno. O generar la documentación desde un tag/release y declarar ese tag como base. Reemplazar referencias de línea por nombre de función o archivo + función cuando sea posible.

## 9. VPS-1.4 mezcla "riesgo aceptado" con "cerrado" y no concreta el usuario que restaura

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 10 / línea 24 y línea 170; `correciones_auditoria.md`, líneas 712–718.
- **Hallazgo:** VPS-1.4 figura como "Riesgo aceptado" pero con `[x]`, en una lista cuyo criterio es "sin evidencia no se marca cerrado". El documento 2 justifica que `cemjr_app` conserva `CREATE`, `DROP`, `ALTER`, `EVENT` y `TRIGGER` porque el módulo de respaldo/restauración usa esas credenciales. El documento 1 dice que `root` queda reservado para restauración. No queda explícito qué cuenta usa cada ruta de restauración ni cuál es el riesgo residual.
- **Por qué importa:** aceptar el riesgo no es lo mismo que corregirlo. Un usuario web con DDL puede borrar o alterar tablas si hay una inyección SQL o un fallo de autorización; la validación del ZIP no compensa ese privilegio. Además, "responsable" no identifica a una persona ni una fecha de revisión.
- **Recomendación concreta:** marcar VPS-1.4 como `Aceptado`, no `[x]`. Registrar quién acepta, fecha, riesgo residual y controles compensatorios. Si se mantiene el usuario único, documentar por qué el módulo de restauración necesita DDL y si puede separarse en una cuenta usada solo por CLI/administración.

## 10. El documento 2 tiene dos secciones VPS-BACKUP con horarios distintos y un placeholder

- **Severidad:** Major
- **Archivo y sección/línea:** `correciones_auditoria.md`, líneas 352–385 y 387–450.
- **Hallazgo:** hay dos secciones tituladas VPS-BACKUP. La primera dice que el cron real corre a las 02:01; la segunda propone "0 2 * * *" (02:00), ofrece dos alternativas y usa `/ruta/al/backup_midi.sh` como placeholder. El documento 1 dice que el cron real es 02:01.
- **Por qué importa:** una bitácora de lo aplicado no puede contener propuestas, alternativas y placeholders sin distinguirlos. El lector no sabe cuál es la línea de cron vigente, cuál es el log correcto ni si el backup de MIDI está encadenado o separado.
- **Recomendación concreta:** conservar una sola sección con la línea real de `crontab -l`, la ruta real del script MIDI y el log. Mover las alternativas a un anexo de "opciones descartadas" o eliminarlas.

## 11. "Fuera de alcance" esconde un bug funcional y una nota obsoleta

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, líneas 168–175.
- **Hallazgo:** "Visibilidad de controles para Superadmin/Administrador con especialidad: el control se guarda, pero puede quedar oculto por `mostrarControlPacienteU`. Se pospone." Es un defecto funcional, no una decisión de alcance, y no tiene ID, dueño ni fecha. Además, la línea 174 dice "`schema_migrations`: si no se implementa…", pero DB-SCHEMA (fila 77) ya está cerrado e implementado.
- **Por qué importa:** un bug parked fuera de la lista se pierde. La nota de `schema_migrations` contradice el estado real y sugiere que el registro no existe cuando sí existe.
- **Recomendación concreta:** dar al bug un ID (por ejemplo `CM-23`), incluirlo en la tabla con estado "Diferido", dueño y fecha, o crear una sección formal de "Diferidos con aceptación". Eliminar la nota obsoleta de `schema_migrations`.

## 12. La numeración y las referencias de línea no son estables

- **Severidad:** Nit
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, tabla (salto de la fila 68) y fila 82 / línea 95; `src/controllers/ControllerChat.php`, línea 98.
- **Hallazgo:** la tabla salta del ítem 67 al 69, aunque el documento habla de 91 ítems. La evidencia de AI-CTX cita `ControllerChat.php:72`, pero `peticion_id` está en la línea 98.
- **Por qué importa:** los números de fila y de línea se usan como referencia de auditoría; si no son estables, las citas dejan de ser verificables. El salto 68 hace ambiguo "el ítem 68".
- **Recomendación concreta:** no usar el número de fila como identificador; usar solo el ID (`SEC-01`, `CM-05`, etc.). Si se conservan referencias de línea, regenerarlas al cerrar cada ítem o sustituirlas por `archivo:function`.

**Resumen de prioridad del zoom-out:** resolver primero CM-05/016, DEF-06/DB-05, el criterio de cierre y la checklist de despliegue. Sin eso, los documentos no deben usarse como fuente de verdad para decidir qué está corregido ni qué se puede desplegar.

---

# B. Hallazgos del catalizador inventivo (resumen)

El informe completo, con los trade-offs operativos de cada recomendación, está en `docs/revisiones/stage5b_inventive_report.md`.

| # | Severidad | Contradicción | Recomendación |
|---|---|---|---|
| 1 | Blocker | El criterio de cierre exige evidencia, pero decenas de `[x]` dicen "falta prueba" | Separar `código aplicado` de `verificado`; `[x]` solo con comando, entorno, fecha, salida y responsable |
| 2 | Blocker | La restauración usa el usuario DDL de la aplicación y `www` accede al remoto de respaldos | Ejecutor separado con `cemjr_restore`, promover desde `bd_restore_test`; rclone de solo lectura para `www` |
| 3 | Major | SEC-01 declara una sola tasa, pero la manual sustituye a la oficial y el fallback no caduca | `tasa_cambio` append-only, `id_tasa` en la factura, fallback con límite y confirmación |
| 4 | Major | VPS-BACKUP cerrado con la restauración del `.sql.gz` real aún sin marcar | Matriz de restauración y prueba semanal automatizada en instancia aislada |
| 5 | Major | DEF-C02: índice en VPS, migración pendiente y confirmación pendiente a la vez | `SHOW INDEX` real y un solo estado |
| 6 | Major | H-03 cerrado con la firma desactivada por defecto en `/orientar` | Fallar cerrado; firma obligatoria, `kid` y rotación |
| 7 | Major | Retención remota indefinida y "riesgos aceptados" sin dueño ni fecha | Política con edad máxima, dueño, revisión y prune auditado |
| 8 | Major | Se reduce el payload clínico pero se acumula IP/User-Agent sin retención | Retención de bitácora y minimización de IP |
| 9 | Major | DEF-06 dice rutinas eliminadas; DB-05 dice que siguen y `bd.sql` las recrea | `DROP PROCEDURE` en migración idempotente y limpiar el dump |
| 10 | Nit/Major | Dos secciones VPS-BACKUP con 02:00 y 02:01; `schema_migrations` implementado y "si no se implementa" | Un solo runbook con el cron real y sin estados duplicados |
