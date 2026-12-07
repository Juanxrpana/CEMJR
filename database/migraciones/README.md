# Migraciones de base de datos

Cada migración es un archivo `.sql` numerado de forma secuencial y se aplica **una sola vez**.

## Cómo aplicarlas

```bash
/opt/lampp/bin/mysql -u root -p bd < database/migraciones/002_factura_integridad.sql
```

Ajusta el usuario y la base (`bd` es la base principal del sistema).

## Cómo revertir

Revertir una migración en producción con datos ya generados puede dejar facturas
inconsistentes. Haz un respaldo antes:

```bash
/opt/lampp/bin/mysql -u root -p bd < database/bd.sql
```

## Migraciones

| # | Archivo | Qué hace |
|---|---------|----------|
| 002 | `002_factura_integridad.sql` | Agrega `personal_id_personal`, `iva_aplicado` y `tasa_iva` a `detalle_factura`; cambia los importes de `FLOAT` a `DECIMAL(12,2)`; y reescribe `DescontarLotes` para que falle cuando el stock no alcanza en vez de dejar la factura guardada sin descontar. |
| 003 | `003_factura_tipo_cambio.sql` | Agrega el soporte de tipo de cambio para facturación. |
| 004 | `004_usuario_app_y_trigger_enfermo.sql` | Crea el usuario de aplicación `cemjr_app` (no root) con permisos sobre `bd` y `segurity`, y crea el trigger `ENFERMO`, inverso al trigger `SALUDABLE`: marca al paciente como `ENFERMO` cuando la visita no registra un alta médica ni indica que está sano. |
| 005 | `005_permisos_respaldo_cemjr_app.sql` | Otorga a `cemjr_app` `SELECT` sobre `mysql.proc` para que `mysqldump --routines` pueda incluir procedimientos y funciones almacenadas en los respaldos. |
| 006 | `006_usuario_y_permisos_respaldo.sql` | Consolida la creación de `cemjr_app` y todos sus permisos, incluidos los globales de respaldo y `SELECT ON mysql.proc`. Es idempotente y sirve para instalaciones nuevas o para asegurar el usuario antes de habilitar los respaldos. |
| 007 | `007_patologia_unica_y_trigger_enfermo.sql` | Evita patologías duplicadas por paciente/día con `fecha_dia` + `uq_patologia_paciente_dia`; conserva una copia de los duplicados y recrea el trigger `ENFERMO` en una sola sentencia. |
| 008 | `008_hospitalizacion_control.sql` | Agrega `hospitalizacion.control_id_control` con FK a `control` para asociar cada hospitalización con su control clínico. Es idempotente: omite columna, índice o FK si ya existen. Las filas antiguas quedan `NULL` y usan el fallback del modelo. |
| 009 | `009_tasa_cambio_oficial.sql` | Crea `tasa_cambio`, la fuente de verdad de la tasa oficial del día (Bs por USD). La escribe el servidor desde la API o un supervisor; el navegador ya no puede imponerla. Es idempotente. |
| 010 | `010_cita_reserva_propietario.sql` | Agrega `cita.reservado_por` para registrar qué usuario creó la reserva temporal. Al confirmar, solo ese usuario puede convertirla en cita Pendiente. Es idempotente. |
| 011 | `011_cita_slot_unico.sql` | Agrega la columna generada `slot_activo` y el índice único `uq_cita_slot_activo` (doctor, fecha, hora) para que dos peticiones simultáneas no ocupen la misma franja. Respalda duplicados en `cita_dup_backup` y los deja como `Expirado`. Es idempotente. |
| 012 | `012_usuario_unique.sql` | Agrega `UNIQUE(usuario)` en `segurity.usuario`. Si encuentra usuarios duplicados, aborta con un mensaje claro y no borra cuentas. Es idempotente. |
| 013 | `013_vistas_security_invoker.sql` | Recrea las vistas de `bd` con `SQL SECURITY INVOKER`, sin `DEFINER=root`, para que una instalación nueva funcione con el usuario de la aplicación. Es idempotente. |
| 014 | `014_hospitalizacion_decimal.sql` | Cambia `hospitalizacion.total`, `total_MoEx`, `precio_horas` y `precio_horas_MoEx` a `DECIMAL(12,2)`. Es idempotente. |
| 015 | `015_schema_migrations.sql` | Crea la tabla `schema_migrations` y registra las migraciones 002–015. Es un registro informativo; no sustituye un runner. |
| 016 | `016_patologia_por_control.sql` | Agrega `patologiadepaciente.id_control`, vincula las patologías existentes con el control del mismo paciente y fecha, reemplaza el índice único por día y crea el índice único por control/patología. |
| 017 | `017_backfill_patologia_control.sql` | Corrige el backfill de la 016 en bases que ya la aplicaron: compara `DATE(fecha_control)` con `DATE(fecha_registro)` y solo rellena filas con `id_control IS NULL`. Es idempotente. |

## Notas sobre 016 y 017

- La 016 original comparaba `c.fecha_control = DATE(pdp.fecha_registro)`. Como `fecha_control` es `DATETIME`, solo asociaba controles a las `00:00:00` y dejaba la mayoría de las patologías históricas en `NULL`.
- La 016 quedó corregida el 2026-12-07 para usar `DATE(c.fecha_control) = DATE(pdp.fecha_registro)`. Aplica a instalaciones nuevas.
- La 017 es para bases que ya aplicaron la 016 con el bug: vuelve a intentar el backfill solo en filas con `id_control IS NULL`. Es idempotente.
- Si hay varios controles del mismo paciente el mismo día, ambas asignan al de mayor `id_control`. Las patologías sin control ese día quedan en `NULL`.

## Notas sobre 012–015

- La 012 aborta si hay usuarios duplicados; no elimina cuentas. El dump `segurity.sql` quitó dos usuarios duplicados históricos (`Usuario123` y `WDaniel123`) para poder aplicar el índice único.
- La 013 usa las definiciones reales de las vistas y solo cambia `SQL SECURITY` a `INVOKER`.
- La 014 es idempotente: `MODIFY COLUMN` a `DECIMAL(12,2)`.
- La 015 crea `schema_migrations` y registra 002–015. Es informativa: si aplicas una migración nueva, agrega su fila manualmente.

## Notas sobre la 006

- Es el archivo recomendado si necesitas crear el usuario y dejar listos los permisos de respaldo en una sola ejecución.
- Reemplaza `CAMBIAR_ESTA_CLAVE` por la clave real y actualiza `DB_PASS` en `.env`.
- Si ya aplicaste 004 y 005, ejecutar 006 no rompe nada: los `CREATE USER IF NOT EXISTS` y los `GRANT` son idempotentes.
- Incluye `SELECT ON mysql.proc` para que el respaldo incluya procedimientos y funciones en MariaDB 10.x. En MySQL 8 usa `GRANT SHOW_ROUTINE ON *.* ...`.
- No concede `SUPER`, `GRANT OPTION` ni `FILE`.

## Notas sobre la 005

- Es necesaria para que el respaldo completo incluya rutinas. Sin ella, el respaldo sigue funcionando pero muestra el aviso de que no pudo incluirlas.
- Solo concede lectura sobre definiciones de rutinas (`mysql.proc`); no da acceso a usuarios, contraseñas ni al resto de `mysql.*`.
- Es para MariaDB 10.x. En MySQL 8 usar `GRANT SHOW_ROUTINE ON *.* TO 'cemjr_app'@'host';`.
- Debe aplicarse con un usuario administrador de MySQL/MariaDB, no con `cemjr_app`.

## Notas sobre la 004

- Sustituye `CAMBIAR_ESTA_CLAVE` por una clave fuerte antes de ejecutar el script y guarda esa misma clave en el `.env` local (`DB_USER=cemjr_app`, `DB_PASS=...`).
- No subas la clave real al repositorio. El archivo de migración debe conservar el marcador.
- El trigger `ENFERMO` se dispara `AFTER INSERT` sobre `control`, igual que `SALUDABLE`. Si el diagnóstico contiene `alta médica` (con o sin tilde), `SALUDABLE` deja al paciente como `SALUDABLE` y `ENFERMO` no lo modifica. En cualquier otro diagnóstico no vacío, el paciente pasa a `ENFERMO` (es el inverso exacto del alta médica).

## Notas sobre la 007

- Antes de crear el índice único, copia los duplicados a `patologiadepaciente_dup_backup` y conserva el registro más antiguo de cada combinación paciente/patología/día.
- `fecha_dia` es una columna generada desde `fecha_registro`; así el índice único funciona aunque `fecha_registro` sea `DATETIME`.
- El trigger `ENFERMO` se recrea con una sola sentencia para evitar problemas de `DELIMITER` en phpMyAdmin.
- Aplicar en staging/VPS con respaldo previo de `patologiadepaciente`.

## Notas sobre la 008

- Agrega `hospitalizacion.control_id_control`; las hospitalizaciones antiguas quedan con `NULL` y el modelo usa el último control como fallback.
- No borra controles ni hospitalizaciones.

## Notas sobre la 002

- Requiere la nueva versión del modelo (`ModeloFactura.php`), que usa las columnas nuevas.
  Aplica la migración **antes** de desplegar el código.
- La tasa de IVA por defecto es `0.16` y se configura en `.env` con `IVA_TASA`.
  Debe coincidir con lo que usa el hospital; no hay que modificar la migración.
- `detalle_factura.precio_unitario` pasa a `DECIMAL(12,2)`: MySQL convierte los
  valores existentes redondeando a 2 decimales. Revisa el total de las facturas
  históricas si te importa la precisión exacta.