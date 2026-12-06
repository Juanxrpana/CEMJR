-- ===========================================================================
-- 010_cita_reserva_propietario.sql
-- ===========================================================================
-- Objetivo:
--   Registrar qué usuario creó la reserva temporal de una cita. Al confirmar,
--   solo ese usuario (y con el mismo paciente) puede convertirla en Pendiente.
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/010_cita_reserva_propietario.sql
--
-- Es idempotente.
-- ===========================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `tmp_add_cita_reservado_por`$$

CREATE PROCEDURE `tmp_add_cita_reservado_por`()
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'cita'
          AND COLUMN_NAME = 'reservado_por'
    ) THEN
        ALTER TABLE `cita`
            ADD COLUMN `reservado_por` INT(11) NULL
            AFTER `doctor`;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'cita'
          AND INDEX_NAME = 'idx_cita_reservado_por'
    ) THEN
        ALTER TABLE `cita`
            ADD INDEX `idx_cita_reservado_por` (`reservado_por`);
    END IF;
END$$

DELIMITER ;

CALL `tmp_add_cita_reservado_por`();
DROP PROCEDURE IF EXISTS `tmp_add_cita_reservado_por`;
