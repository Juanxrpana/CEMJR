# Stage 5b — Catalizador inventivo (informe individual)

**Alcance:** documento completo (FeatureRange 1..End; DetailedRange N/A). GoldfishContext vacío. Revisión read-only.

Los documentos no son una especificación formal; los hallazgos se limitan a lo que declaran y a las contradicciones entre ambos.

---

### 1. El criterio de cierre se contradice con decenas de ítems marcados `[x]`

- **Severidad:** Blocker
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 9 y filas 18, 37, 38, 42, 61, 62, 64, 75, 77, 78. `docs/correciones_auditoria.md`, línea 7.
- **Contradicción detectada:** La línea 9 fija "código aplicado + prueba ejecutada + evidencia. Sin evidencia no se marca cerrado". Sin embargo, hay filas con `[x]` que en la misma celda dicen "Falta prueba HTTP funcional en VPS" (SEC-04), "pendiente de ejecución con BD" (CM-19, CM-02), "Falta ejecutar la prueba con BD" (INV-10), "Falta prueba de integración con BD" (DEF-05, OBS-02) o "Falta ejecutar con el entorno de pruebas/BD" (OBS-01). `correciones_auditoria.md` abre afirmando que registra correcciones "con la evidencia de prueba", pero varios estados son "Cerrado (código)" sin ejecución.
- **Por qué importa:** El checklist deja de ser una medida de riesgo real y pasa a medir código escrito. Un P0 de concurrencia, sesión o integridad puede darse por cerrado sin haberse ejecutado nunca contra la BD o el VPS. La decisión de desplegar o de declarar la auditoría cerrada se toma sobre evidencia falsa.
- **Recomendación concreta y su trade-off:** Separar dos estados irreconciliables: `código aplicado` y `verificado`. El `[x]` solo se permite con comando ejecutado, entorno, fecha, salida y responsable. Añadir una columna de evidencia verificable (ruta al log o salida del test) y tratar "Cerrado (código)" como abierto a efectos de release.
  - **Trade-off:** el backlog aparente crece y disminuye la métrica de cierre; exige entorno de pruebas con BD y tiempo de ejecución, y puede bloquear despliegues que hoy pasan con código solamente.

### 2. El módulo de restauración corre con la identidad de la aplicación: DDL en producción y credenciales de la nube

- **Severidad:** Blocker
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 24 y líneas 170-171 (VPS-1.4). `docs/correciones_auditoria.md`, líneas 505-517 (validación de archivos), 531-543 (rclone para `www`) y 712-718 (VPS-1.4).
- **Contradicción detectada:** Se afirma que "el usuario de BD que restaura no debe tener `FILE`, `SUPER` ni `CREATE USER`" como defensa adicional, pero a la vez se justifica que `cemjr_app` conserve `CREATE`, `DROP`, `ALTER`, `EVENT` y `TRIGGER` "porque el módulo de respaldo/restauración usa esas credenciales". Es el mismo usuario de la aplicación web, no un usuario de restauración separado. Además, `www` puede leer el `rclone.conf` con acceso a `midi-crypt:midi/db`. La frase "no se ejecuta ningún archivo del ZIP: solo se leen los `.sql` y se importan como texto" es engañosa: importar SQL en MariaDB es ejecutarlo.
- **Por qué importa:** Una inyección SQL o un RCE en PHP hereda `DROP`/`ALTER` sobre la base clínica y credenciales para listar, descargar o borrar los respaldos en la nube. El escaneo de SQL y el SHA-256 no compensan: el checksum está junto al artefacto y el escáner permite `DROP TABLE`/`TRUNCATE`, que es exactamente lo que necesita un dump para restaurar. La separación declarada entre `cemjr_app` y `root` para restauración no existe en la práctica según el propio documento.
- **Recomendación concreta y su trade-off:** Extraer la restauración a un ejecutor separado (CLI o worker con cola) con usuario `cemjr_restore` y DDL limitado a `bd_restore_test`; importar y validar ahí, y promover a `bd` con un paso controlado. Dar a `www` un remoto rclone de solo lectura/lista sobre la ruta de respaldos, sin capacidad de borrado. Dejar `cemjr_app` en DML + `EXECUTE`.
  - **Trade-off:** la restauración deja de ser "un clic" desde la web y pasa a requerir operador o cola, esquema temporal y ventana de promoción; aparecen más credenciales y pasos, y se necesita espacio/IO para la copia de staging.

### 3. SEC-01 declara una sola tasa, pero admite sobrescritura manual y un fallback sin caducidad

- **Severidad:** Major
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 15. `docs/correciones_auditoria.md`, líneas 19-29 y 59-70.
- **Contradicción detectada:** La corrección concreta del ítem pedía, si se permite tasa manual, guardar "tasa oficial" y "tasa aplicada" por separado. La implementación descrita usa una sola fila por fecha con `origen` (`API`/`MANUAL`): `tasaOficialDelDia()` lee primero la fila de hoy, y `/Inicio/valorDolar` guarda la manual con origen `MANUAL`. Si esa escritura cae sobre la fila de hoy, la tasa manual pasa a ser "la oficial" y las facturas no quedan vinculadas al origen concreto aplicado. Además, si la API falla se usa "la última tasa oficial guardada" sin límite de antigüedad. La afirmación "no queda una segunda tasa silenciosa" oculta que la manual sustituye a la oficial y que el fallback puede ser de hace meses.
- **Por qué importa:** La facturación en bolívares/dólares queda auditable solo a nivel de tabla, no a nivel de factura. Un cambio de tasa a mitad del día produce facturas con tasas distintas sin referencia al `id_tasa` ni al origen. Un fallback viejo puede facturar con un tipo de cambio obsoleto sin alerta. Es el compromiso "disponibilidad frente a exactitud contable" aceptado sin límite.
- **Recomendación concreta y su trade-off:** Hacer `tasa_cambio` append-only con `vigente_desde`/`vigente_hasta`; que la factura guarde `id_tasa` y la tasa aplicada como snapshot inmutable. Limitar el fallback (por ejemplo, 24-48 h) y, fuera de ese límite, bloquear la factura con aviso y exigir confirmación manual registrada.
  - **Trade-off:** más escrituras y joins, una pantalla más para resolver la tasa cuando la API falla, y la facturación se detiene durante cortes prolongados en vez de continuar con un valor viejo.

### 4. VPS-BACKUP se declara cerrado, pero el mismo documento dice que la restauración del `.sql.gz` real sigue pendiente

- **Severidad:** Major
- **Archivo y sección/línea:** `docs/correciones_auditoria.md`, líneas 354-383, 477-491 y 555-562. `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 22.
- **Contradicción detectada:** La línea 368 afirma "Restauraciones probadas por el responsable: VPS ZIP, VPS `.sql.gz`, nube e importados". La línea 490 deja sin marcar "[ ] Restaurar en `bd_restore_test` el `.sql.gz` real del VPS", y la línea 562 dice que la prueba local sí restaura "un `.sql.gz` real en `bd_restore_test`". Tres estados distintos para el mismo control. A la vez, la fila 22 del checklist admite que los ZIP viejos pueden quedar sin SHA-256 y que eso "es opcional y no bloquea la restauración".
- **Por qué importa:** La continuidad del negocio se apoya en una restauración que el documento no puede afirmar de forma consistente. Si el respaldo real de la nube no se ha restaurado en un entorno aislado, no se sabe si el dump es íntegro, si las vistas `INVOKER` se recrean o si faltan datos. Un checksum opcional en artefactos restaurables convierte la integridad en una promesa, no en un control.
- **Recomendación concreta y su trade-off:** Un solo registro de restauración con matriz artefacto/fecha/operador/resultado. Automatizar una restauración semanal del último `.sql.gz` de la nube en una instancia aislada, con consultas de verificación y comparación de conteos. El SHA-256 debe ser obligatorio para restaurar y almacenarse fuera del mismo directorio del artefacto.
  - **Trade-off:** la prueba de restauración consume CPU, IO y espacio; requiere una instancia o esquema aislado y alarga el pipeline. Si se hace obligatorio el checksum, los ZIP viejos quedan bloqueados hasta el backfill.

### 5. DEF-C02 afirma a la vez que el índice existe en el VPS y que falta ejecutar la migración allí

- **Severidad:** Major
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 27. `docs/correciones_auditoria.md`, líneas 123 y 140-145.
- **Contradicción detectada:** La columna "Qué falta" dice "índice `uq_cita_slot_activo` existe en VPS; falta prueba funcional", mientras la evidencia de la misma fila dice "Falta ejecutar migración y prueba en VPS". `correciones_auditoria.md` añade "En el VPS falta confirmar el índice". El ítem está marcado `[x]` como "Cerrado (local)". No hay una única verdad sobre si la invariante de franja única está activa en producción.
- **Por qué importa:** Es un P0 de doble reserva. Si el índice no está aplicado en el VPS, la carrera entre dos usuarios sigue existiendo en producción aunque el código local traduzca 1062. Si está aplicado manualmente pero la migración 011 no se ejecutó, el esquema reproducible (`database/bd.sql`) y el VPS divergen, y una restauración puede perder el índice.
- **Recomendación concreta y su trade-off:** Tratar el ítem como abierto hasta adjuntar `SHOW INDEX FROM bd.cita` del VPS con el índice y su expresión. Si existe, registrar la migración como aplicada y verificar idempotencia; si no, aplicarla con preflight de duplicados y ventana de mantenimiento. Añadir una comprobación de despliegue que falle si el índice no existe.
  - **Trade-off:** el despliegue se bloquea hasta resolver la ambigüedad; la limpieza de duplicados puede expirar reservas legítimas (quedan en `cita_dup_backup`, pero el paciente pierde el cupo) y requiere coordinación fuera de horario.

### 6. H-03 se marca cerrado con la firma de identidad desactivada por defecto

- **Severidad:** Major
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 51. `docs/correciones_auditoria.md` no contiene sección H-03 ni evidencia de despliegue.
- **Contradicción detectada:** La evidencia dice que `/validaciones`, `/auditoria` y `/dominios/aprendidos` exigen firma obligatoria, pero deja pendiente "desplegar el mismo `IDENTITY_SECRET` en ambos `.env` y activar `REQUIERE_FIRMA_IDENTIDAD=true` para `/orientar`". Es decir, el endpoint principal de orientación sigue aceptando headers sin firma hasta que alguien cambie una variable. El ítem está `[x]`. Además, el secreto es simétrico, estático y compartido por dos servicios, con ventana de 300 s y sin `kid`, rotación ni nonce visible.
- **Por qué importa:** Un control de seguridad "cerrado" que depende de una bandera apagada no protege producción. Cualquier cliente que alcance FastAPI puede seguir falsificando `X-Usuario-Rol` en `/orientar`. Un secreto filtrado en cualquiera de los dos `.env` permite firmar identidades durante 300 s, y la rotación exige coordinar ambos servicios sin downtime.
- **Recomendación concreta y su trade-off:** Fallar cerrado: si `IDENTITY_SECRET` no está o `REQUIERE_FIRMA_IDENTIDAD` no está en `true`, rechazar la petición en lugar de aceptar headers. Exigir firma también en `/orientar` y añadir `kid` + ventana de rotación con dos secretos válidos y caché de nonces para evitar replay.
  - **Trade-off:** el despliegue de AI-T4 y CEMJR debe ser coordinado; una mala configuración tumba el chat en vez de degradarlo. La rotación y la caché de nonces añaden estado, latencia y un nuevo modo de fallo.

### 7. Retención remota indefinida declarada "Cerrado" sin dueño nominal ni fecha de revisión

- **Severidad:** Major
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 22 y líneas 170-172. `docs/correciones_auditoria.md`, líneas 371-375 y 491.
- **Contradicción detectada:** El ítem VPS-BACKUP se marca cerrado, pero la retención remota queda "sin borrado automático" y "por decisión del responsable". Se ejecutó un dry-run de 90 días y se decidió no aplicarlo. No hay dueño nominal, fecha de revisión ni control compensatorio. Lo mismo ocurre con VPS-1.4 y VPS-4.3: "riesgo aceptado por el responsable", sin nombre, sin caducidad y, en el caso de VPS-4.3, sin alternativa (solo "si más adelante se quiere").
- **Por qué importa:** Copias clínicas acumuladas indefinidamente amplían la superficie de brecha, el coste de almacenamiento y el alcance de una restauración. Un "riesgo aceptado" sin fecha de revisión se convierte en deuda permanente: nadie vuelve a evaluarlo y el checklist lo presenta como cerrado. Si el responsable cambia, la aceptación queda huérfana.
- **Recomendación concreta y su trade-off:** Definir política de retención con edad máxima (por ejemplo, 90 diarios + 12 mensuales), dueño nominal, fecha de revisión y criterio de borrado. Automatizar el prune remoto con dry-run, log de auditoría y verificación de que queda al menos una copia restaurable. Revisar la aceptación de VPS-1.4/4.3 con control compensatorio y caducidad.
  - **Trade-off:** se pierde historial de recuperación y la probabilidad de restaurar un estado antiguo disminuye; un prune mal configurado puede borrar la copia necesaria, y la revisión periódica consume tiempo operativo.

### 8. Se reduce la exposición de datos en la API mientras se amplía el registro persistente de IP/User-Agent sin retención

- **Severidad:** Major
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, filas 44 (API-3.2), 48 (API-5.1) y 86 (VPS-4.1). `docs/correciones_auditoria.md`, líneas 645-683.
- **Contradicción detectada:** API-3.2 pide devolver solo campos por pantalla y enmascarar datos. API-5.1 se cierra registrando usuario, IP, User-Agent y endpoint "en cada llamada móvil" dentro de `segurity.bitacora.actividad`. No se define retención, purga, acceso ni seudonimización para esa bitácora. VPS-4.1 solo rota el log de errores de MariaDB (14 días), no la bitácora.
- **Por qué importa:** La auditoría y la privacidad tiran en direcciones opuestas: se protege el payload clínico pero se acumula un rastro de comportamiento, IP y dispositivo de pacientes/usuarios sin límite. Ese dato es sensible, útil para correlación y accesible a administradores. Sin retención, la tabla crece y una brecha expone historial de acceso, no solo datos clínicos.
- **Recomendación concreta y su trade-off:** Definir retención de bitácora (por ejemplo, 90-180 días) con purga programada; truncar o hashear la IP si no se necesita completa; separar la bitácora en un almacén con rol de solo lectura para auditoría y acceso restringido; documentar quién consulta y con qué motivo.
  - **Trade-off:** menos historial dificulta investigaciones forenses y correlación de abuso; la seudonimización complica detectar patrones por IP; un almacén separado añade operación y un nuevo sistema que respaldar.

### 9. DEF-06 dice que las rutinas legacy se eliminaron; DB-05 dice que siguen en la BD

- **Severidad:** Major
- **Archivo y sección/línea:** `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, fila 76 (DEF-06) y fila 88 (DB-05). `docs/correciones_auditoria.md` no tiene sección DB-05.
- **Contradicción detectada:** DEF-06 se marca `[x]` y afirma "las rutinas legacy se eliminaron en la BD en una ejecución aparte", dejando la limpieza de `database/bd.sql` a DB-05. DB-05 sigue en "Verificar" y dice que `DescontarLotes` y `devolver_insumo_hospitalizacion` "siguen en BD, sin uso en código". Las dos afirmaciones no pueden ser ciertas a la vez. Si las definiciones siguen en `bd.sql`, cualquier restauración del esquema reproducible las reintroduce.
- **Por qué importa:** El esquema reproducible es la fuente para staging y recuperación. Una rutina legacy que se elimina "en una ejecución aparte" pero permanece en el dump no está eliminada: vuelve en la siguiente restauración. Además, una rutina con lógica antigua de descuento puede ser llamada por un proceso externo no documentado y descontar stock dos veces.
- **Recomendación concreta y su trade-off:** Una sola fuente: eliminar las rutinas de `database/bd.sql` y añadir una migración idempotente que haga `DROP PROCEDURE IF EXISTS`; verificar `SHOW PROCEDURE STATUS` y buscar referencias en código, cron y ETL antes de borrar. Documentar la deprecación con fecha y dueño.
  - **Trade-off:** el `DROP` es irreversible sin el backup; si algún proceso externo las usa, fallará en producción. Hay que regenerar el dump y coordinar la ventana de despliegue.

### 10. Dos documentos y dos secciones VPS-BACKUP con horarios y estados distintos

- **Severidad:** Nit (escala a Major si este documento se usa como runbook de guardia)
- **Archivo y sección/línea:** `docs/correciones_auditoria.md`, líneas 352-451 (dos secciones VPS-BACKUP), 358 ("02:01"), 421-424 (`0 2` / "02:00"); líneas 599 y 614 ("002–015" frente a "012–015"). `docs/CORRECCIONES_PENDIENTES_AUDITORIA.md`, línea 22 ("02:01") y línea 174 ("si no se implementa" `schema_migrations`, cuando la línea 90 dice que ya se implementó).
- **Contradicción detectada:** El mismo respaldo aparece con cron a las 02:01 y a las 02:00, en dos secciones duplicadas. `schema_migrations` se describe como implementado en la fila 90 y como "si no se implementa" en la línea 174. La prueba de esquema dice que verifica `schema_migrations` con "012–015" mientras el texto afirma "002–015". Además, el checklist y la bitácora duplican el estado de los mismos ítems sin un enlace de autoridad.
- **Por qué importa:** Un runbook con dos horarios puede ejecutar dos respaldos solapados o ninguno si alguien copia la línea equivocada. Una nota "si no se implementa" cuando ya está implementado induce a crear un registro manual paralelo. La doble fuente de verdad hace que el estado "cerrado" dependa de qué documento se lea.
- **Recomendación concreta y su trade-off:** Un solo runbook operativo con el cron real, y mover la bitácora a un histórico sin estado duplicado. Corregir las referencias obsoletas y añadir una comprobación de documentación (enlaces, rangos de migración, hora del cron) en CI o en el checklist de release.
  - **Trade-off:** consolidar exige tiempo y coordinación entre quienes editan ambos documentos; un único runbook se convierte en cuello de botella y en punto de conflictos de merge, y el lint documental añade mantenimiento.
