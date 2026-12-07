# Informe de comprensión (Stage 6)

**Documentos revisados**
- `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`
- `docs/correciones_auditoria.md`

**Parámetros:** Mode=REVIEW · FeatureRange 1..End · DetailedRange N/A · GoldfishContext vacío.

---

## Documento 1 — `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`

**What this proposes**
Propone una lista priorizada (P0–P3) de hallazgos de auditoría del sistema CEMJR que, según el encabezado, siguen abiertos, parciales o pendientes de verificación. Cada fila trae módulo, estado, carencia, corrección concreta, criterio de cierre y una casilla "Hecho", y se fija la regla de que un ítem solo se cierra con código aplicado, prueba ejecutada y evidencia. Añade tres bloques finales: ítems ya cerrados que no deben repetirse, decisiones de riesgo aceptado y restos legacy.

**How the existing system works, per this document**
CEMJR es una aplicación web (con API móvil y un componente externo llamado AI-T4/MIDI) sobre MariaDB en un VPS. Ya incorpora migraciones SQL numeradas, facturación con tasa de cambio oficial, citas con reserva de horario, control médico, inventario/hospitalización, respaldos por cron más rclone y TLS entre PHP y MariaDB. Muchas correcciones están hechas en código o en local pero pendientes de prueba integrada o de despliegue en el VPS; el documento las identifica con códigos por área (SEC, DEF, CM, INV, API, VPS, DB, H, AI, OBS) y estados en mayúscula.

---

## Documento 2 — `docs/correciones_auditoria.md`

**What this proposes**
Propone un registro de las correcciones de auditoría ya implementadas, agrupadas por hallazgo (SEC, DEF-C, CM, VPS, DB). Para cada una describe el problema original, la corrección aplicada, los archivos tocados, las migraciones necesarias, comandos de despliegue y la evidencia de pruebas. Funciona a la vez como bitácora de cierre y como guía de aplicación en el VPS.

**How the existing system works, per this document**
La aplicación es PHP con MariaDB, con router y sesiones web por token, módulo de citas con estados, control médico, facturación, inventario y hospitalización, más una API móvil. Los respaldos se hacen con `mysqldump`, gzip, SHA-256 y rclone hacia un remoto llamado `midi-crypt`, y el esquema se versiona con migraciones SQL. El VPS usa MariaDB con TLS obligatorio, aaPanel como panel y un usuario de sistema `www` para la web distinto del `root` del cron.

---

# Hallazgos

### 1
- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, encabezado línea 7 y tabla completa (líneas 15–105) frente a §"Ya cerrados / no volver a incluirlos" (líneas 109–166).
- **Término o pasaje problemático:** "esta lista incluye solo lo que **sigue abierto, parcial o pendiente de verificación**", conviviendo con decenas de filas con Estado "Cerrado" y casilla `[x]`, que además reaparecen en la sección de ítems que "no hay que volver a incluir".
- **Por qué impide entender:** el lector no puede construir el conjunto de trabajo real. Un mismo ítem (SEC-01, SEC-05, DEF-C01, DEF-C04, CM-01, DB-03…) figura como cerrado dentro de la tabla de "pendientes" y otra vez como cerrado en la lista de exclusión. La tabla se llama de pendientes pero contiene mayoritariamente cerrados.
- **Corrección sugerida:** dejar en la tabla solo Abierto/Parcial/Verificar; mover los cerrados a una única sección o anexo histórico y borrar la duplicación. Si se conserva el histórico, renombrar el documento y el encabezado para que no prometa una lista de pendientes.

### 2
- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, líneas 4 y 51–58 (`H-03`, `H-04`, `H-05`, `H-10`, `AI-PAC`, `AI-ROL`), 91–95 y 105.
- **Término o pasaje problemático:** "AI-T4 / MIDI", "chatbotfastapi", "FastAPI", "AI-T4 es otro repo".
- **Por qué impide entender:** "AI-T4" nunca se define (¿módulo, servicio, repositorio, producto?) y su frontera con CEMJR solo se aclara de pasada en las filas 44, 58 y 118. Hasta llegar ahí, el lector cree que todo pertenece al mismo sistema y no entiende por qué hay evidencias "en AI-T4" que no se aplican en CEMJR.
- **Corrección sugerida:** definir en el encabezado qué es AI-T4, qué es MIDI, en qué repositorio vive y cómo se comunica con CEMJR (firma HMAC, endpoints PHP); marcar las filas `AI-*` como "otro repo" desde la primera aparición.

### 3
- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, líneas 22 (fila 8), 53 (fila 39), 58 y 118; `correciones_auditoria.md`, líneas 358, 363, 389 y 460.
- **Término o pasaje problemático:** "junto al backup MIDI", "`storage/midi.db`", "`midi-crypt:midi/db`", "el cron de MIDI".
- **Por qué impide entender:** "MIDI" designa a la vez el componente inteligente, un cron de respaldo, una base SQLite y un remoto rclone (`midi-crypt`). Un lector nuevo no distingue si son el mismo sistema, cuatro sistemas o cuatro nombres del mismo artefacto.
- **Corrección sugerida:** glosario breve que separe explícitamente: componente AI-T4/MIDI, respaldo MIDI, base `storage/midi.db` y remoto rclone `midi-crypt`.

### 4
- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, líneas 17, 20, 27, 32; `correciones_auditoria.md`, líneas 115–116, 128, 143–145.
- **Término o pasaje problemático:** `ACT`, `DES`, `BLOQUED`, `Expirado`, `Pendiente`, `Reservado`, `Realizadas`, y "franja"/"slot".
- **Por qué impide entender:** los criterios de aceptación ("solo `Pendiente`", "franja `DES`/`Expirado`", filtrar `estado='ACT'") dependen de un vocabulario de estados que no se define en ninguno de los dos documentos. Tampoco se aclara si "franja" y "slot" son sinónimos.
- **Corrección sugerida:** tabla de estados con significado y transiciones permitidas, y una línea que declare "franja = slot horario".

### 5
- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, columna Estado, filas 1–92 (p. ej. líneas 18, 27, 32, 35).
- **Término o pasaje problemático:** "Cerrado (código)", "Cerrado (local)", "Cerrado (BD)", "Parcial", "Verificar", "Riesgo aceptado".
- **Por qué impide entender:** no hay leyenda. "Cerrado (código)" convive con `[x]` y con notas de "falta prueba en VPS"; el lector no sabe si el ítem está terminado, solo codificado o sin validar. "Cerrado (local)" y "Cerrado" parecen equivalentes sin serlo.
- **Corrección sugerida:** leyenda que defina cada valor y la regla exacta para marcar `[x]`.

### 6
- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, cabecera de tabla línea 13 y filas 1, 4, 5, 8, 9, 10 (líneas 15–24).
- **Término o pasaje problemático:** columna "Qué falta" con contenido como "La tasa de cambio puede fijarse desde el navegador y el servidor la usa como oficial".
- **Por qué impide entender:** en las filas cerradas esa columna describe el defecto original, no lo que falta. Se lee como si el problema siguiera abierto, en contradicción con el Estado "Cerrado".
- **Corrección sugerida:** renombrar la columna a "Problema detectado" o dejarla vacía con "—" en las filas cerradas.

### 7
- **Severidad:** Major
- **Archivo y sección/línea:** `correciones_auditoria.md`, títulos de sección en líneas 11, 74, 121, 164, 230, 352, 566, 645 y 712.
- **Término o pasaje problemático:** "SEC-01", "DEF-C01", "DEF-C04", "CM-01", "VPS-3.3", "DB-SCHEMA".
- **Por qué impide entender:** los IDs son los propios títulos y no hay tabla que los defina ni enlace al documento de auditoría. Un lector nuevo no sabe qué hallazgo cubre cada sección ni qué significan los prefijos SEC/DEF-C/CM/VPS/DB.
- **Corrección sugerida:** glosario inicial de prefijos o enlace explícito a `CORRECCIONES_PENDIENTES_AUDITORIA.md` indicando qué es cada familia de IDs.

### 8
- **Severidad:** Major
- **Archivo y sección/línea:** `correciones_auditoria.md`, líneas 354, 483–491 y 562.
- **Término o pasaje problemático:** "Estado: Cerrado. Cron, nube, checksums `.sql.gz`, descarga y restauraciones verificados" frente a "[ ] Restaurar en `bd_restore_test` el `.sql.gz` real del VPS" y "La segunda prueba restaura un `.sql.gz` real en `bd_restore_test`".
- **Por qué impide entender:** el documento afirma simultáneamente que la restauración está probada y que sigue pendiente. No se puede saber el estado real de VPS-BACKUP.
- **Corrección sugerida:** fijar el estado real, marcar las casillas de forma coherente y eliminar una de las dos afirmaciones sobre la restauración en `bd_restore_test`.

### 9
- **Severidad:** Major
- **Archivo y sección/línea:** `correciones_auditoria.md`, "Notas de despliegue", líneas 705–710.
- **Término o pasaje problemático:** "Aplicar la migración `009_tasa_cambio_oficial.sql`" como única migración del despliegue.
- **Por qué impide entender:** las demás secciones del mismo documento exigen las migraciones 010–015. Quien siga solo "Notas de despliegue" deja el esquema incompleto (índice de cita, vistas, decimales, `schema_migrations`).
- **Corrección sugerida:** enumerar todas las migraciones pendientes en ese bloque o remitir a `schema_migrations` como fuente de verdad.

### 10
- **Severidad:** Major
- **Archivo y sección/línea:** `correciones_auditoria.md`, líneas 568, 594–595 y 613.
- **Término o pasaje problemático:** "las cuatro columnas en `DECIMAL(12,2)`", "las 4 columnas de hospitalización".
- **Por qué impide entender:** este documento nunca nombra las cuatro columnas; solo aparecen en el otro documento, y el acrónimo `MoEx` (`total_MoEx`, `precio_horas_MoEx`) no se define en ninguno. No se puede verificar qué se migró.
- **Corrección sugerida:** nombrar las cuatro columnas (`total`, `total_MoEx`, `precio_horas`, `precio_horas_MoEx`) y definir `MoEx`.

### 11
- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 27 (fila 13); `correciones_auditoria.md`, línea 123.
- **Término o pasaje problemático:** "índice `uq_cita_slot_activo` existe en VPS" junto a "Falta ejecutar migración y prueba en VPS", frente a "En el VPS falta confirmar el índice".
- **Por qué impide entender:** hay tres estados distintos para el mismo índice (existe / falta ejecutar la migración / falta confirmarlo). El lector no puede saber si está aplicado.
- **Corrección sugerida:** unificar el estado y separar dos columnas o dos notas: "aplicado en VPS" y "prueba funcional ejecutada".

### 12
- **Severidad:** Nit
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md`, líneas 57, 80–82, 93–95 y 105.
- **Término o pasaje problemático:** "`docs/01`", "`docs/05`", "`docs/08`", "`docs/14`", "`SEGURIDAD_PROMPT`", "el EGM dice que sí"; salto de numeración 67 → 69.
- **Por qué impide entender:** las rutas `docs/NN` no identifican un archivo real y "EGM" no se define; además el hueco en la numeración hace sospechar un ítem perdido.
- **Corrección sugerida:** usar rutas y nombres completos, definir "EGM", y corregir la numeración o marcar el 68 como retirado.
