-- ===========================================================================
-- 008_hospitalizacion_control.sql
-- ===========================================================================
-- Objetivo:
--   Asociar cada hospitalización con el control clínico que se creó al
--   admitirla, sin depender de "el último control del paciente".
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/008_hospitalizacion_control.sql
--
-- Es idempotente: si la columna, el índice o la FK ya existen, los omite.
-- ===========================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `tmp_add_hospitalizacion_control`$$

CREATE PROCEDURE `tmp_add_hospitalizacion_control`()
BEGIN
    -- 1. Columna
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'hospitalizacion'
          AND COLUMN_NAME = 'control_id_control'
    ) THEN
        ALTER TABLE `hospitalizacion`
            ADD COLUMN `control_id_control` INT(11) NULL
            AFTER `personal_id_personal`;
    ELSEIF EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'hospitalizacion'
          AND COLUMN_NAME = 'control_id_control'
          AND IS_NULLABLE = 'NO'
    ) THEN
        ALTER TABLE `hospitalizacion`
            MODIFY COLUMN `control_id_control` INT(11) NULL;
    END IF;

    -- 2. Índice
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'hospitalizacion'
          AND INDEX_NAME = 'fk_hospitalizacion_control'
    ) THEN
        ALTER TABLE `hospitalizacion`
            ADD KEY `fk_hospitalizacion_control` (`control_id_control`);
    END IF;

    -- 3. Foreign key
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = 'hospitalizacion'
          AND CONSTRAINT_NAME = 'fk_hospitalizacion_control'
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ) THEN
        ALTER TABLE `hospitalizacion`
            ADD CONSTRAINT `fk_hospitalizacion_control`
            FOREIGN KEY (`control_id_control`) REFERENCES `control` (`id_control`)
            ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;
END$$

DELIMITER ;

CALL `tmp_add_hospitalizacion_control`();
DROP PROCEDURE `tmp_add_hospitalizacion_control`;

-- Verificación:
-- SHOW CREATE TABLE hospitalizacion;
