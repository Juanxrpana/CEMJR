# Stage 7 — Estilo (informe individual)

**Documentos:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md` y `docs/correciones_auditoria.md`.
**Alcance:** documento completo (DetailedRange no aplica). Contexto: documentación operativa para equipo pequeño.

---

## 1. El "Criterio" del documento contradice su propio contenido

- **Severidad:** Blocker
- **Archivo y sección:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, encabezado, línea 7 (y tabla completa, líneas 13–105).
- **Texto problemático:** "esta lista incluye solo lo que **sigue abierto, parcial o pendiente de verificación**" — la tabla contiene decenas de filas `Cerrado`, `Cerrado (código)`, `Cerrado (local)` y `Riesgo aceptado`, casi todas marcadas `[x]`.
- **Por qué es ambiguo o engañoso:** el lector que abre el documento para saber qué queda pendiente recibe una lista donde la mayoría ya está cerrada. Además, la sección "Ya cerrados / no volver a incluirlos" (líneas 109–166) repite ítems que siguen en la tabla (SEC-01, INV-03, API-DEF, etc.). Hay dos fuentes de verdad contradictorias sobre el mismo ítem.
- **Redacción o regla concreta:** decidir una sola estructura. Si el documento es de pendientes, la tabla solo admite estados `Abierto`, `Parcial` o `Verificar`, y los cerrados se eliminan de la tabla y quedan solo en el anexo. Si es un tablero completo, cambiar el criterio a "incluye todos los ítems de la auditoría con su estado" y eliminar la duplicación con "Ya cerrados".

## 2. La regla de cierre se incumple en la misma tabla

- **Severidad:** Blocker
- **Archivo y sección:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 9 y filas 4, 13, 21–24, 26–28, 37–38, 45–46, 59–60.
- **Texto problemático:** "**Cómo se cierra un ítem:** código aplicado + prueba ejecutada + evidencia... **Sin evidencia no se marca cerrado**." Frente a filas como SEC-04: "Falta prueba HTTP funcional en VPS" `[x]`; DEF-C02: "Falta ejecutar migración y prueba en VPS" `[x]`; CM-19: "pendiente de ejecución con BD" `[x]`; DEF-C11: "Falta ejecutar PHPUnit por dependencias no disponibles" `[x]`; DEF-P01: "prueba de dirección de 70.000 caracteres pendiente" (además obsoleta: DEF-P02 fijó el máximo en 150).
- **Por qué es ambiguo o engañoso:** la regla declara que sin evidencia no hay cierre, pero el estado `[x]` se usa igual para "cerrado verificado" y para "código escrito, prueba pendiente". Los calificativos `(código)`, `(local)` y `(BD)` no están definidos en ninguna parte. Un lector no puede saber si el ítem está terminado o solo programado.
- **Redacción o regla concreta:** definir el vocabulario una vez: `Cerrado` = regla de línea 9 cumplida; `Código listo` = cambio aplicado y prueba pendiente, con casilla `[ ]`; `Riesgo aceptado` = no cerrado, con decisión y fecha. Prohibir `[x]` en cualquier fila que contenga "falta", "pendiente" o "sin ejecutar".

## 3. DEF-C02: estado contradictorio sobre el VPS entre los dos documentos

- **Severidad:** Blocker
- **Archivo y sección:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` línea 27 (fila 13) vs `correciones_auditoria.md` líneas 123 y 160.
- **Texto problemático:** Doc 1: "índice `uq_cita_slot_activo` **existe en VPS**; falta prueba funcional" y, en la misma celda, "**Falta ejecutar migración** y prueba en VPS". Doc 2: "En el VPS **falta confirmar** el índice `uq_cita_slot_activo` de la migración 011" y "En el VPS, revisar el resultado de `011`".
- **Por qué es ambiguo o engañoso:** un documento afirma que el índice ya existe en producción; el otro dice que la migración aún no se confirma. La misma celda se contradice a sí misma (existe / falta ejecutar). Es un dato de producción, no una preferencia de estilo.
- **Redacción o regla concreta:** elegir el hecho verificado y escribirlo una sola vez: "Migración 011 aplicada en VPS el AAAA-MM-DD; `SHOW INDEX` confirma `uq_cita_slot_activo`; prueba funcional pendiente". Si no hay `SHOW INDEX`, escribir "no confirmado en VPS" y marcar `[ ]` en ambos documentos.

## 4. VPS-BACKUP: "Cerrado" y "todos los tipos probados" frente a casillas sin marcar

- **Severidad:** Blocker
- **Archivo y sección:** Doc 1 línea 22 (fila 8); Doc 2 líneas 354, 488–490 y 562.
- **Texto problemático:** Doc 1: "**Cerrado**... **todos los tipos de restauración probados por el responsable**" `[x]`. Doc 2: "`[ ]` Restaurar en `bd_restore_test` el `.sql.gz` real del VPS", "`[ ]` Generar `.sha256` para los ZIP viejos", y a la vez "La segunda prueba **restaura** un `.sql.gz` real en `bd_restore_test`".
- **Por qué es ambiguo o engañoso:** se declara cerrado con una prueba de restauración aún no ejecutada; y el mismo documento dice que esa prueba existe (línea 562) y que está pendiente (línea 490). "Todos los tipos" no tiene evidencia enumerada más allá de cuatro casos. Además el horario del cron aparece como 02:01 (Doc 1) y como `0 2` = 02:00 (Doc 2, líneas 424/430), y H-05 habla de "a las 02:00".
- **Redacción o regla concreta:** cambiar el estado a `Parcial` mientras quede una casilla sin marcar. Enumerar las restauraciones probadas con fecha y resultado, sin "todos". Fijar un único horario de cron (02:01 o 02:00) y usarlo en ambos documentos y en H-05.

## 5. "El responsable" oculta al decisor y no es verificable

- **Severidad:** Major
- **Archivo y sección:** Doc 1 líneas 24, 50, 171 y 172; Doc 2 líneas 368, 375, 491, 699, 716 y 718.
- **Texto problemático:** "Riesgo aceptado por **el responsable**", "por decisión **del responsable**", "se decidió **no aplicar** el borrado".
- **Por qué es ambiguo o engañoso:** no se define quién es "el responsable" (nombre, cargo o rol). La voz pasiva ("se decidió", "se mantiene") elimina al sujeto que acepta el riesgo. En un riesgo aceptado, la identidad y la fecha son la evidencia; sin ellas la decisión no es auditable.
- **Redacción o regla concreta:** nombrar una vez al inicio ("Responsable de la decisión: <nombre/cargo>") y escribir en cada ítem "Riesgo aceptado por <nombre/cargo> el AAAA-MM-DD". Sustituir "se decidió" por "<nombre> decidió".

## 6. Un documento titulado "aplicadas" mezcla hechos, propuestas e instrucciones

- **Severidad:** Major
- **Archivo y sección:** `correciones_auditoria.md`, línea 7 y secciones de despliegue (líneas 403–433, 493–503, 531–553, 679–701).
- **Texto problemático:** "registra las correcciones... que **ya quedaron implementadas**"; luego: "**Opción recomendada**", "**Si prefieres** encadenarlo", "conviene convertirlo a LF", "**Hay que** dejar una copia legible", "**Revisión semanal recomendada**", "**Si más adelante** se quiere una alerta real".
- **Por qué es ambiguo o engañoso:** el título promete un registro histórico de lo hecho, pero el cuerpo contiene un runbook con opciones, condicionales e imperativos. El lector no distingue qué se aplicó realmente y qué es una sugerencia. Los tiempos verbales mezclan "quedó implementado" con "se podría agregar".
- **Redacción o regla concreta:** separar en dos documentos: (a) registro de cambios, en pasado y solo con hechos verificados; (b) runbook operativo, en imperativo y con pasos obligatorios. Si se mantiene uno solo, cada bloque debe abrir con `Aplicado` o `Recomendado`, nunca ambos.

## 7. La columna "Qué falta" contiene el problema, no lo que falta

- **Severidad:** Major
- **Archivo y sección:** Doc 1, tabla, líneas 13–105 (columna "Qué falta", p. ej. filas 1, 4, 5, 8, 9, 11).
- **Texto problemático:** Fila 1, "Qué falta": "La tasa de cambio puede fijarse desde el navegador y el servidor la usa como oficial." Igual patrón en SEC-04, SEC-05, VPS-BACKUP, VPS-3.3, DEF-C01.
- **Por qué es ambiguo o engañoso:** esa frase describe el defecto original, no el trabajo pendiente. En filas ya cerradas, "Qué falta" muestra una vulnerabilidad en presente, lo que sugiere que sigue abierta. El lector no puede usar la columna para planificar.
- **Redacción o regla concreta:** renombrar la columna a "Problema" y añadir una columna "Pendiente" que solo se rellene en filas `Abierto/Parcial/Verificar`; en filas cerradas, dejar "Nada" o "—". No mezclar descripción del defecto con tareas restantes.

## 8. Ruta del directorio de respaldos inconsistente en comandos operativos

- **Severidad:** Major
- **Archivo y sección:** Doc 2, líneas 406, 459 y 496.
- **Texto problemático:** Línea 406: `BACKUP_DIR=/www/.../database/respaldos`; línea 459: "`BACKUP_DIR` (`database/r`)"; línea 496: `cd /www/.../database/r`.
- **Por qué es ambiguo o engañoso:** los comandos de respaldo y restauración apuntan a dos rutas distintas. Un operador que copie el `cd` de la línea 496 puede ejecutar el backfill en un directorio inexistente o vacío. No se aclara si `database/r` es abreviatura, error de tecleo o ruta real.
- **Redacción o regla concreta:** usar una sola ruta literal en todo el documento y en los scripts (`.../database/respaldos`), y verificar con `ls` antes de publicar. Si `database/r` es real, corregir la línea 406; si no, corregir 459 y 496.

## 9. Rango registrado en `schema_migrations` contradictorio

- **Severidad:** Major
- **Archivo y sección:** Doc 2, líneas 568, 599 y 614; Doc 1, línea 90.
- **Texto problemático:** Doc 2: "`schema_migrations` con 14 filas" y "registra **002–015**", pero en la lista de comprobaciones: "`schema_migrations` con **012–015**". Doc 1: "tabla `schema_migrations` con 002–015... `SELECT COUNT(*) = 14`".
- **Por qué es ambiguo o engañoso:** 002–015 son 14 migraciones; 012–015 son 4. La evidencia y la afirmación no coinciden. Quien valide con `SELECT` puede concluir que el registro está incompleto.
- **Redacción o regla concreta:** escribir una sola formulación canónica: "`schema_migrations` contiene 002–015 (14 filas)" y repetirla idéntica en ambos documentos y en la prueba `esquema_reproducible_test.php`.

## 10. Jerga sin definir

- **Severidad:** Nit
- **Archivo y sección:** Doc 1 línea 95 ("el EGM dice que sí"), línea 83 ("TTFB"), línea 91 ("GFS"); Doc 2 línea 369 ("backfillear"), línea 84 ("MITM"), línea 511 ("zip bombs").
- **Texto problemático:** "el EGM dice que sí"; "No hay nueva medición de TTFB"; "checksums/GFS incompletos"; "se pueden backfillear con `sha256sum`"; "Prueba con proxy MITM".
- **Por qué es ambiguo o engañoso:** son siglas y anglicismos que un miembro nuevo no puede resolver sin buscar fuera del documento. "EGM" en particular se usa como fuente de autoridad sin expandirse; "backfillear" no es término estándar.
- **Redacción o regla concreta:** en la primera aparición, expandir: "EGM (Elephant-Goldfish Model)", "TTFB (Time To First Byte)", "GFS (Grandfather-Father-Son)", "MITM (man-in-the-middle)". Sustituir "backfillear" por "generar los `.sha256` que faltan".
