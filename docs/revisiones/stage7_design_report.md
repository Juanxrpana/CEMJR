# Stage 7 — Diseño (informe individual)

**Documentos:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md` y `docs/correciones_auditoria.md`.
**Modo:** REVIEW, alcance completo de ambos archivos. Evaluados como instrumento de decisión, no como especificación de producto.

---

## 1. Cierres P0 marcados como cerrados sin despliegue en VPS

- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` líneas 6, 15, 26, 27; `correciones_auditoria.md` líneas 160, 707.
- **Hallazgo:** La cabecera declara "VPS con migraciones 012–015". Eso excluye 009, 010 y 011. Sin embargo SEC-01 (migración 009), DEF-C04 (migración 010) y DEF-C02 (migración 011) están marcados "Cerrado"/`[x]`. La propia bitácora ordena "Aplicar la migración 009 en el VPS" y "En el VPS, revisar el resultado de 011". Se están declarando cerrados fixes que no están desplegados.
- **Por qué importa para decidir:** Son hallazgos P0 de seguridad y facturación. Un cierre falso hace que el equipo deje de mirar un riesgo activo en producción. Además invalida la confianza en toda la columna "Hecho".
- **Corrección concreta:** Añadir columna `Aplicado en` (Local / VPS con fecha y commit) y no permitir `[x]` hasta que exista salida de comando del VPS por migración. Declarar explícitamente el inventario aplicado en VPS (`SELECT * FROM schema_migrations` + `git rev-parse HEAD`) y corregir la cabecera si 009–011 siguen pendientes.

## 2. H-03 cerrado con la firma de identidad desactivada en producción

- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` líneas 51 y 118.
- **Hallazgo:** H-03 figura "Cerrado (código)" con `[x]` y aparece en "Ya cerrados". El mismo texto dice: "Pendiente: desplegar el mismo `IDENTITY_SECRET` en ambos `.env` y activar `REQUIERE_FIRMA_IDENTIDAD=true` para `/orientar`". Es decir, el control no está activo.
- **Por qué importa para decidir:** El ítem cerrado describe justo el mecanismo que evita confiar en `X-Usuario-Rol`. Con el flag apagado, `/orientar` sigue aceptando identidad no firmada. El estado "cerrado" oculta un P1 de seguridad vivo.
- **Corrección concreta:** Separar dos estados: `Código listo` y `Activo en producción`. Bloquear el cierre hasta demostrar `REQUIERE_FIRMA_IDENTIDAD=true` en VPS y una petición sin firma devolviendo 401/403, con log o captura.

## 3. Contradicción directa DEF-06 contra DB-05 sobre rutinas legacy

- **Severidad:** Blocker
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` líneas 76, 88 y 147.
- **Hallazgo:** DEF-06 dice "Cerrado (BD)" y "las rutinas legacy se eliminaron en la BD en una ejecución aparte". DB-05, dos filas después, dice "`DescontarLotes` y `devolver_insumo_hospitalizacion` siguen en BD, sin uso en código" y está abierto `[ ]`. La lista de "Ya cerrados" repite que fueron eliminadas.
- **Por qué importa para decidir:** Dos estados incompatibles para el mismo objeto. No se puede saber si el riesgo de routines huérfanas está cerrado. Si siguen existiendo, cualquiera con acceso puede invocarlas y saltarse la lógica nueva.
- **Corrección concreta:** Una sola fuente de verdad: DB-05 es el dueño del borrado en BD y en `database/bd.sql`. Reabrir DEF-06 o fusionarlo con DB-05. Cerrar solo con salida de `SHOW PROCEDURE STATUS` que no liste las rutinas y `grep` del dump sin definiciones.

## 4. Riesgos aceptados sin dueño identificable y con justificación contradictoria

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` líneas 24, 50, 170–171; `correciones_auditoria.md` líneas 511–515 y 712–718.
- **Hallazgo:** "Riesgo aceptado por el responsable" no nombra persona, rol, fecha de revisión ni control compensatorio verificable. En VPS-1.4 la justificación es que `cemjr_app` conserva `CREATE, DROP, ALTER, EVENT, TRIGGER` "porque el módulo de respaldo/restauración usa esas credenciales"; a la vez se dice que `root` queda para restauración y que el usuario que restaura no debe tener privilegios peligrosos. No queda claro qué identidad restaura ni por qué el DDL es imprescindible.
- **Por qué importa para decidir:** Un riesgo aceptado sin dueño no es aceptación, es omisión. La justificación no se sostiene: si `cemjr_app` tiene DDL, el escaneo de SQL de la subida deja de ser defensa suficiente (puede bloquear `DROP DATABASE` y no `DROP TABLE`).
- **Corrección concreta:** Registrar aceptación con rol responsable, fecha, alcance, motivo, control compensatorio y fecha de revisión. Resolver la contradicción: definir un usuario de restauración separado sin DDL, o documentar exactamente por qué no es viable y qué control sustituye al escaneo.

## 5. SEC-01: "tasa oficial" y "tasa aplicada" son la misma fila; el override manual se autopromociona

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` línea 15; `correciones_auditoria.md` líneas 21–29.
- **Hallazgo:** La corrección pedía guardar "tasa oficial" y "tasa aplicada" por separado si se permite tasa manual. La implementación guarda la manual en la misma tabla `tasa_cambio` con `origen=MANUAL`, y `tasaOficialDelDia()` resuelve "fila de hoy en `tasa_cambio`". Por tanto una tasa manual pasa a ser la oficial del día. La afirmación "la tasa aplicada es la oficial; no queda una segunda tasa silenciosa" es circular. Tampoco se registra en la factura qué tasa, origen y usuario se usaron.
- **Por qué importa para decidir:** No se puede auditar una factura histórica ni demostrar qué tasa se aplicó y con qué autorización. El control nace ya sin trazabilidad por documento.
- **Corrección concreta:** Separar `tasa_oficial` (inmutable, origen API) de `tasa_aplicada`; persistir en la factura `id_tasa`, `tasa`, `origen` e `id_usuario`. Impedir que una fila `MANUAL` sustituya la oficial sin aprobación explícita y registro de motivo.

## 6. "Cerrado (código)" + `[x]` incumple la propia regla de cierre del documento

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` línea 9 y filas 18, 27, 32, 35, 37–42, 56–60, 63–68, 75, 77–78.
- **Hallazgo:** La regla dice "código aplicado + prueba ejecutada + evidencia. Sin evidencia no se marca cerrado". Muchas filas marcan `[x]` con "Cerrado (código)" y a la vez "falta prueba HTTP funcional en VPS", "falta ejecutar la prueba con BD", "falta prueba de integración", "falta ejecutar PHPUnit por dependencias no disponibles". La evidencia es en varios casos existencia de un archivo de test, no su ejecución.
- **Por qué importa para decidir:** El tablero no distingue "arreglado" de "verificado". Un lector nuevo no puede calcular el trabajo real restante y el `[x]` deja de ser señal fiable.
- **Corrección concreta:** Definir estados cerrados: `Abierto`, `En código`, `Verificado local`, `Verificado VPS`, `Riesgo aceptado`. `[x]` solo para los dos "Verificado" y "Riesgo aceptado". Añadir enlace o salida de la prueba ejecutada, no solo el nombre del archivo.

## 7. El documento afirma contener solo lo abierto, pero está dominado por cerrados y duplica la lista de cierre

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` líneas 7 y 109–166.
- **Hallazgo:** El criterio declara "esta lista incluye solo lo que sigue abierto, parcial o pendiente de verificación". La tabla incluye decenas de filas "Cerrado", y luego una sección "Ya cerrados / no volver a incluirlos" repite esos mismos IDs. Es a la vez lista de trabajo y archivo histórico.
- **Por qué importa para decidir:** El instrumento no responde "qué queda". Mezcla prioridad con estado, y el equipo tiene que leer 92 filas para extraer 10 abiertas. El ruido favorece saltarse P0.
- **Corrección concreta:** Dejar la tabla solo con ítems no cerrados. Mover los cerrados a un anexo histórico con fecha de cierre y evidencia. Eliminar la lista "Ya cerrados" o sustituirla por un enlace al anexo.

## 8. No hay dueño, fecha objetivo ni resumen de estado; el documento no permite asignar ni priorizar

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` líneas 13–105 (columnas de la tabla) y decisiones en 24, 50, 170–174.
- **Hallazgo:** Las columnas son `#`, `Prioridad`, `ID`, `Módulo`, `Estado`, `Qué falta`, `Corrección`, `Cómo se cierra`, `Hecho`. No hay responsable, fecha objetivo, versión/migración asociada ni enlace a evidencia. "El equipo la reparta" delega la asignación al lector. No hay conteo por prioridad ni por estado. En "Fuera de alcance por decisión" hay ítems sin dueño ni fecha de revisión.
- **Por qué importa para decidir:** La pregunta "¿quién es dueño y para cuándo?" no tiene respuesta. Sin ella no hay seguimiento, escalado ni rendición de cuentas.
- **Corrección concreta:** Agregar `Responsable` (rol nominal), `Fecha objetivo`, `Migración/commit`, `Evidencia (URL o ruta)` y una cabecera con conteos: P0 abiertos, P1 abiertos, riesgos aceptados. Definir una cadencia de revisión.

## 9. VPS-BACKUP: cerrado con checklist incompleto y especificación de cron contradictoria

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` línea 22; `correciones_auditoria.md` líneas 358, 424, 483–490, 562.
- **Hallazgo:** La tabla lo marca "Cerrado" `[x]` y minimiza el SHA-256 faltante como "opcional". La bitácora tiene tres casillas sin marcar: backfill de ZIP viejos, confirmación en UI y "Restaurar en `bd_restore_test` el `.sql.gz` real del VPS". A la vez, la línea 562 afirma que la prueba "restaura un `.sql.gz` real en `bd_restore_test`". Además el cron aparece a las 02:01 en un apartado y a las `0 2 * * *` en otro.
- **Por qué importa para decidir:** No se sabe si la restauración real está probada ni cuál es el horario efectivo. Un cierre con checklist abierto es exactamente el tipo de evidencia que una auditoría cuestiona.
- **Corrección concreta:** Unificar en un solo apartado VPS-BACKUP. Cerrar solo cuando las tres casillas estén marcadas con evidencia. Fijar una única línea de cron y documentar el archivo real de aaPanel donde está instalada.

## 10. Afirmaciones "VPS confirmó" sin salida verificable y secciones de despliegue que contradicen el estado

- **Severidad:** Major
- **Archivo y sección/línea:** `CORRECCIONES_PENDIENTES_AUDITORIA.md` líneas 49, 89, 90; `correciones_auditoria.md` líneas 568, 606–620 y 622–641.
- **Hallazgo:** "VPS confirmó `SHOW INDEX` con `Non_unique=0`", "VPS confirmó `SELECT COUNT(*) = 14`" y "VPS confirmó las 4 columnas `decimal(12,2)`" no adjuntan salida, fecha de ejecución ni ejecutor. El apartado "Esquema reproducible" dice "aplicado en el VPS", pero inmediatamente incluye "Aplicar en VPS" con los comandos de 012–015. La evidencia local remite a conteos de test sin salida.
- **Por qué importa para decidir:** Son las afirmaciones que sostienen el cierre de cuatro ítems de esquema. Sin salida reproducible no se distinguen de una suposición. La sección de despliegue mezclada impide saber si el estado es "aplicado" o "por aplicar".
- **Corrección concreta:** Adjuntar por cada confirmación: comando, salida literal, fecha, host y ejecutor. Separar "Runbook de aplicación" (instrucciones) de "Registro de aplicación" (qué se aplicó y cuándo). Eliminar del registro las instrucciones ya ejecutadas.

---

**Observación transversal no incluida como hallazgo separado:** los IDs duplicados `API-2.3` y `AI-PAC` describen el mismo defecto (validar que el paciente pertenece al doctor), y `H-08` figura cerrado en la lista de "Ya cerrados" y "Parcial" en la tabla. Deben fusionarse antes de usar el documento para medir avance.
