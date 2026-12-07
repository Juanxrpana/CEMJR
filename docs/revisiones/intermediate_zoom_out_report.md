# Stage 8 — Zoom Out intermedio (informe individual)

**Documentos:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md` y `docs/correciones_auditoria.md`.
**Contexto leído:** `zoom_out_report.md`, `comprehension_report.md`, `critic_report.md`.
**Enfoque:** lo que las etapas previas no vieron y la proporcionalidad de las mitigaciones.

Los informes previos describieron los síntomas. La causa común es otra: el estado se mantiene a mano en un archivo compartido, sin un ejecutor de pruebas y sin dueño. Mientras eso no cambie, cualquier reescritura del documento vuelve a divergir en una semana.

---

## 1. La regla de cierre no falla por redacción: falla porque las pruebas nuevas no están conectadas a ningún ejecutor

- **Severidad:** Blocker
- **Hallazgo:** `tests/run.sh` ejecuta una lista fija de pruebas de facturación. No incluye `citas_p0_test.php`, `citas_p1_test.php`, `control_inventario_test.php`, `esquema_reproducible_test.php`, `mantenimiento_*_test.php` ni la mayoría de las pruebas citadas como evidencia. `phpunit.xml` solo recoge archivos con sufijo `Test.php` (mayúscula), así que todos los `*_test.php` nuevos quedan fuera también de PHPUnit.
- **Por qué importa:** el equipo no puede producir "prueba ejecutada" con un comando. Lo máximo que puede producir es "prueba escrita", que es exactamente lo que dicen las 15 filas `[x]` con "falta ejecutar". El problema no es que alguien mienta: es que el tooling no permite cerrar de otra forma.
- **Mitigación proporcionada:** un `tests/run_all.sh` de 15 líneas que recorra `tests/*_test.php`, ejecute cada archivo e imprima `ok/FALLO`; si no hay BD, que los dependientes se salten con un mensaje explícito. Añadir "ejecutar `run_all.sh` antes de desplegar" al README. No hace falta CI ni PHPUnit para esto. Después, re-ejecutar y corregir las 15 filas con el resultado real.

## 2. No hay dueño del estado; tres autores editan la misma tabla y el mismo día se creó y borró un tercer tracker

- **Severidad:** Blocker
- **Hallazgo:** el historial muestra a `Juanxrpana`, `DixonDanielGit` y `Tecrato` tocando los mismos dos documentos el 2026-12-06, con merges. Además, `docs/ESTADO_AUDITORIA_Y_PLAN_EQUIPO.md` (238 líneas, otro vocabulario: "cerrado verificado", "no verificable", otro conteo 56/35) se añadió y se borró en `f2968d41`; `PLAN_EJECUCION_CORRECCIONES.md` también desapareció. El documento actual dice "para que luego el equipo la reparta": no tiene dueño.
- **Por qué importa:** el estado lo escribe quien cierra su ítem, no quien lo verificó. En un merge, cada autor conserva su narrativa y aparecen las contradicciones DEF-06/DB-05, VPS-BACKUP y DEF-C02. No es un problema de estilo: es un dato compartido sin dueño ni transacción.
- **Mitigación proporcionada:** un dueño único del archivo, que sea el único que cambia la columna Estado; los demás solo aportan la evidencia de su ítem. Borrar el histórico del documento: git ya lo guarda. No crear un tercer tracker. Si se quiere repartir trabajo, usar issues del repositorio para los ítems abiertos y dejar el markdown solo para decisiones y despliegue.

## 3. VPS-1.4 está mal caracterizado: no son "grants de más", es la app web con DDL y rutinas/eventos `DEFINER=root`

- **Severidad:** Blocker
- **Hallazgo:** `database/bd.sql` crea `DescontarLotes`, `devolver_cantidad_insumos`, `devolver_insumo_hospitalizacion`, `insert_entrada`, `insert_insumo` y el evento `limpiar_reservas_vencidas` con `DEFINER=root`. La migración `006` da a `cemjr_app` `CREATE`, `ALTER`, `DROP`, `CREATE ROUTINE`, `ALTER ROUTINE`, `EXECUTE`, `EVENT` y `TRIGGER` sobre `bd` y `segurity`, más `RELOAD`, `REPLICATION CLIENT`, `PROCESS` global y `SELECT ON mysql.proc`. La aplicación solo llama a dos rutinas: `insert_insumo` e `insert_entrada`.
- **Por qué importa:** una inyección SQL o un RCE no se queda en leer datos: puede borrar o alterar tablas, modificar rutinas/eventos con definer root y ejecutarlos con más privilegios. Llamarlo "riesgo aceptado" sin nombrar la cadena de escalada minimiza el riesgo. Además, el usuario que restaura es el mismo que atiende la web.
- **Mitigación proporcionada:** revocar de `cemjr_app` `CREATE`, `ALTER`, `DROP`, `CREATE ROUTINE`, `ALTER ROUTINE`, `EVENT` y `TRIGGER`; dejar DML más `EXECUTE` solo sobre `insert_insumo` e `insert_entrada`; eliminar las rutinas legacy; recrear las dos rutinas con `SQL SECURITY INVOKER` o definer `cemjr_app`; quitar `DEFINER=root` del dump. No hace falta un segundo usuario si se saca la restauración de la web (punto 4).

## 4. La restauración web es el dead-end; "usuario `cemjr_restore` + staging + rclone read-only" es sobreingeniería para este equipo

- **Severidad:** Major
- **Hallazgo:** `ModeloMantenimiento` ejecuta `mysql` con las credenciales de la aplicación y quita `DEFINER` con una regex para poder restaurar sin `SUPER`. `www` necesita el `rclone.conf` con escritura sobre `midi-crypt`. Ya existe `scripts/backups/linux/backup_bd_cron.sh`, que corre como root y hace el respaldo real.
- **Por qué importa:** mantener la restauración en la web obliga a dar DDL a la app, expone una subida de 256 MB, validación de ZIP/SQL y un rclone escribible por `www`. Es la causa raíz de VPS-1.4, no un detalle. La propuesta de la etapa anterior añade un usuario, un flujo de promoción y un rclone de solo lectura para conservar una función que el cron ya cubre.
- **Mitigación proporcionada:** quitar "restaurar" de la UI; dejar listar y descargar, y restaurar por CLI/SSH como operador con el `.sql.gz` y `bd_restore_test`. El cron ya hace el backup; la web no necesita DDL ni rclone de escritura. Si el responsable exige restauración web, entonces sí se justifica el usuario separado, pero será más código y más superficie, no menos.

## 5. El resto de remediaciones propuestas añaden estructura que el equipo ya demostró que no mantiene

- **Severidad:** Major
- **Hallazgo:** las etapas anteriores proponen anexo histórico append-only, columnas `Responsable`/`Fecha objetivo`/`Migración-commit`, registro formal de riesgos con revisión, glosario, índice, runbook separado, matriz de restauración, CI con staging y runner de migraciones. En el mismo día el equipo creó y borró un tracker de 238 líneas y el documento pasó de 91 filas a contradicciones.
- **Por qué importa:** cada artefacto nuevo es otra fuente de estado que se desincroniza. Para tres personas y 16 migraciones, el coste de mantener supera el beneficio. El histórico ya está en git; las decisiones, en los commits.
- **Mitigación proporcionada — sobreingeniería a rechazar:**
  - Anexo histórico y sección "Ya cerrados": borrar las filas cerradas; git es el archivo.
  - Columnas de dueño, fecha y commit por fila: no. Una sección de cinco líneas para riesgos aceptados basta.
  - Glosario e índice como documentos: definiciones inline en la primera aparición.
  - Runbook separado: un `DEPLOY.md` de una página con el orden `009 → 016`.
  - CI con staging: `run_all.sh` local antes de desplegar.
  - Runner de migraciones: lista ordenada y `schema_migrations` informativo.
  - Matriz formal de restauración: una línea con fecha, archivo y resultado.
  - Pinning SSL, Redis para rate limit, CSP con nonces y reescritura de historial por secretos: no ahora (punto 8).

## 6. Un solo checkbox intenta codificar cuatro cosas; la propuesta de cinco estados sigue mezclando dos ejes

- **Severidad:** Major
- **Hallazgo:** el `[x]` significa a la vez "corregido", "probado", "aceptado" y "diferido". Los informes previos propusieron `Abierto / En código / Verificado local / Verificado VPS / Aceptado`, pero "Aceptado" no es un estado de corrección: es una decisión. Por eso VPS-1.4 y VPS-4.3 quedan `[x]` sin estar corregidos, y el bug de visibilidad de controles queda sin ID.
- **Por qué importa:** mientras el estado y la disposición compartan columna, el lector no puede distinguir "arreglado" de "decidimos no arreglarlo". Añadir más valores a la misma columna repite el error con más palabras.
- **Mitigación proporcionada:** dos campos cortos, sin checkbox: `Estado` (`Abierto`, `En código`, `Verificado`) y `Disposición` (`Corregido`, `Aceptado`, `Diferido`). Los riesgos aceptados van a una sección de tres líneas con dueño, fecha y consecuencia. El bug diferido recibe ID y aparece en la tabla como `Diferido`. No añadir seis columnas.

## 7. Secuencia mínima para eliminar los blockers sin reescribir todo

- **Severidad:** Major
- **Hallazgo:** los blockers se pueden cerrar con borrados, comandos y una revocación de permisos; no requieren reescribir las 91 filas ni crear documentos nuevos.
- **Por qué importa:** el orden importa. Si se re-prueba antes de arreglar el runner, se repite el cierre por afirmación; si se tocan permisos antes de sacar la restauración web, se rompe la UI.
- **Mitigación proporcionada — en este orden:**
  1. Un dueño del documento; borrar las filas `[x]` y la sección "Ya cerrados". Quedan ~15 filas abiertas.
  2. Sustituir el checkbox por `Estado` + `Disposición`; cualquier fila con "falta" o "pendiente" es `Abierto`.
  3. Crear `tests/run_all.sh`, ejecutarlo y corregir los 15 estados con la salida real.
  4. Aplicar `016` en el VPS, registrarla en `schema_migrations`, añadirla a `bd.sql` y sustituir las notas de despliegue por la secuencia `009 → 016`.
  5. Ejecutar `SHOW INDEX FROM bd.cita WHERE Key_name='uq_cita_slot_activo'` y `SHOW PROCEDURE STATUS`; eliminar las rutinas legacy de la BD y del dump; cerrar DEF-C02 y DB-05 con esa salida.
  6. Restaurar un `.sql.gz` real del VPS en `bd_restore_test`; anotar una línea con fecha y resultado. VPS-BACKUP sigue `Parcial` hasta entonces.
  7. Revocar DDL y `ALTER ROUTINE`/`EVENT`/`TRIGGER` de `cemjr_app`; desactivar la restauración web; rotar las credenciales de TestLink/Selenium.
  8. Re-probar cinco P0/P1 (SEC-02, SEC-03, DEF-P01, API-1.4, DEF-C02) con alguien que no los escribió; solo pass/fail.

  Los pasos 1–2 son una hora; 4–6, un día con acceso al VPS; 7, dos horas; 8, una hora. No hace falta nada más.

## 8. Deuda aceptable frente a deuda que no lo es

- **Severidad:** Major
- **Hallazgo:** el documento mezcla "no lo hicimos" con "decidimos asumirlo". Eso permite que P0 de autenticación y continuidad pasen como deuda.
- **Por qué importa:** deuda explícita significa riesgo acotado, con dueño y fecha. Si el arreglo cuesta menos de una hora y la exposición es autenticación, PII o continuidad, no es deuda: es trabajo pendiente.
- **Mitigación proporcionada — aceptar con dueño y revisión a 3–6 meses:**
  - VPS-4.3 sin alertas: el proveedor no las ofrece; revisión semanal del log.
  - Retención remota: aceptar con umbral de tamaño y fecha de revisión, no "indefinida".
  - Sin SSL pinning: HTTPS más HSTS es suficiente; el pinning añade caídas por renovación.
  - Sin CI: aceptable solo si existe `run_all.sh` y se ejecuta antes de desplegar.
  - Sin medición de TTFB: no hay síntoma; medir solo si aparece lentitud.
  - CSP con nonces: CSP básica y HSTS ahora; nonces después.
  - `schema_migrations` informativo sin runner: 16 archivos y una lista ordenada bastan.
- **No aceptar:**
  - SEC-02 y SEC-03: bypass de autenticación; arreglo pequeño.
  - DEF-P01: fuga de `SQLSTATE`; una línea.
  - API-1.4: implementar `REMOTE_ADDR` más contador atómico en BD; sin Redis.
  - DDL en la app, `DEFINER=root` y restauración web: quitar la capacidad, no aceptarla.
  - `016` sin aplicar, `[x]` sin prueba y H-03 con la firma apagada: son errores de estado, no deuda.
  - API-2.3 / AI-PAC con acceso entre doctores: son datos de pacientes; validar propiedad.
  - Backup sin restauración real: no es un backup.
  - SEC-06: rotar las claves; no reescribir el historial de git, porque la rotación vuelve inerte lo expuesto.
