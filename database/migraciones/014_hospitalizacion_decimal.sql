-- ===========================================================================
-- 014_hospitalizacion_decimal.sql
-- ===========================================================================
-- Objetivo:
--   Dejar los importes de hospitalización en DECIMAL(12,2) también en las
--   instalaciones nuevas. En local y VPS ya estaban migrados, pero el dump
--   seguía con FLOAT.
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/014_hospitalizacion_decimal.sql
--
-- Es idempotente.
-- ===========================================================================

ALTER TABLE `hospitalizacion`
    MODIFY COLUMN `precio_horas` DECIMAL(12,2) DEFAULT NULL,
    MODIFY COLUMN `precio_horas_MoEx` DECIMAL(12,2) DEFAULT NULL,
    MODIFY COLUMN `total` DECIMAL(12,2) DEFAULT NULL,
    MODIFY COLUMN `total_MoEx` DECIMAL(12,2) DEFAULT NULL;
