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

## Notas sobre la 004

- Sustituye `CAMBIAR_ESTA_CLAVE` por una clave fuerte antes de ejecutar el script y guarda esa misma clave en el `.env` local (`DB_USER=cemjr_app`, `DB_PASS=...`).
- No subas la clave real al repositorio. El archivo de migración debe conservar el marcador.
- El trigger `ENFERMO` se dispara `AFTER INSERT` sobre `control`, igual que `SALUDABLE`. Si el diagnóstico contiene `alta médica` (con o sin tilde), `SALUDABLE` deja al paciente como `SALUDABLE` y `ENFERMO` no lo modifica. En cualquier otro diagnóstico no vacío, el paciente pasa a `ENFERMO` (es el inverso exacto del alta médica).

## Notas sobre la 002

- Requiere la nueva versión del modelo (`ModeloFactura.php`), que usa las columnas nuevas.
  Aplica la migración **antes** de desplegar el código.
- La tasa de IVA por defecto es `0.16` y se configura en `.env` con `IVA_TASA`.
  Debe coincidir con lo que usa el hospital; no hay que modificar la migración.
- `detalle_factura.precio_unitario` pasa a `DECIMAL(12,2)`: MySQL convierte los
  valores existentes redondeando a 2 decimales. Revisa el total de las facturas
  históricas si te importa la precisión exacta.