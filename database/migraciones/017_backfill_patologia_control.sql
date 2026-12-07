-- ===========================================================================
-- 017_backfill_patologia_control.sql
-- ===========================================================================
-- Objetivo:
--   Corregir el backfill de la 016 en bases que ya la aplicaron.
--
--   La 016 comparaba `c.fecha_control = DATE(pdp.fecha_registro)`. Como
--   `fecha_control` es DATETIME, solo coincidia con controles a las 00:00:00
--   y dejaba la mayoria de las patologias historicas con `id_control = NULL`.
--
--   Esta migracion vuelve a intentar la asociacion comparando por DATE().
--   Solo toca filas con `id_control IS NULL`; es idempotente.
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/017_backfill_patologia_control.sql
--
-- Nota:
--   Si hay varios controles del mismo paciente el mismo dia, se asigna al de
--   mayor id_control (el mas reciente). Es la misma regla que usaba la 016.
--   Las patologias sin ningun control ese dia quedan en NULL a proposito.
-- ===========================================================================

UPDATE `patologiadepaciente` pdp
SET pdp.`id_control` = (
    SELECT c.`id_control`
    FROM `control` c
    WHERE c.`id_paciente` = pdp.`id_paciente`
      AND DATE(c.`fecha_control`) = DATE(pdp.`fecha_registro`)
    ORDER BY c.`id_control` DESC
    LIMIT 1
)
WHERE pdp.`id_control` IS NULL;

INSERT IGNORE INTO `schema_migrations` (`migracion`, `nota`)
VALUES ('017_backfill_patologia_control.sql', 'Backfill de patologías históricas por control');

-- Verificación sugerida:
-- SELECT COUNT(*) AS total,
--        SUM(id_control IS NULL) AS sin_control
-- FROM patologiadepaciente;
