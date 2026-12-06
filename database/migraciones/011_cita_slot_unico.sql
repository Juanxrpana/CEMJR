-- ===========================================================================
-- 011_cita_slot_unico.sql
-- ===========================================================================
-- Objetivo:
--   Evitar que dos citas activas ocupen la misma franja (doctor + fecha + hora).
--   El índice único es la última defensa ante dos peticiones simultáneas: una
--   gana y la otra recibe el error 1062, que el modelo traduce a un mensaje
--   funcional.
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/011_cita_slot_unico.sql
--
-- Es idempotente. Si hay duplicados históricos, guarda una copia en
-- `cita_dup_backup` y deja los repetidos como `Expirado` antes de crear el
-- índice.
-- ===========================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `tmp_cita_slot_unico`$$

CREATE PROCEDURE `tmp_cita_slot_unico`()
BEGIN
    -- 1. Columna generada: 1 para citas que ocupan la franja, NULL para el resto.
    --    doctor = 0 son datos históricos sin doctor y no deben bloquear el índice.
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'cita'
          AND COLUMN_NAME = 'slot_activo'
    ) THEN
        ALTER TABLE `cita`
            ADD COLUMN `slot_activo` TINYINT
            GENERATED ALWAYS AS (
                CASE
                    WHEN `doctor` > 0
                         AND `estado` IN ('Pendiente', 'Realizadas', 'Reservado')
                    THEN 1
                    ELSE NULL
                END
            ) VIRTUAL;
    END IF;

    -- 2. Respaldo de duplicados históricos (solo la primera vez por id_cita).
    CREATE TABLE IF NOT EXISTS `cita_dup_backup` (
        `id_cita` INT(11) NOT NULL,
        `doctor` INT(11) NULL,
        `fecha` DATE NULL,
        `hora` TIME NULL,
        `estado` VARCHAR(25) NULL,
        `creado_en` TIMESTAMP NULL,
        `respaldado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id_cita`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    INSERT INTO `cita_dup_backup` (`id_cita`, `doctor`, `fecha`, `hora`, `estado`, `creado_en`)
    SELECT c.`id_cita`, c.`doctor`, c.`fecha`, c.`hora`, c.`estado`, c.`creado_en`
    FROM `cita` c
    INNER JOIN (
        SELECT `doctor`, `fecha`, `hora`, MIN(`id_cita`) AS keep_id
        FROM `cita`
        WHERE `doctor` > 0
          AND `estado` IN ('Pendiente', 'Realizadas', 'Reservado')
        GROUP BY `doctor`, `fecha`, `hora`
        HAVING COUNT(*) > 1
    ) d ON d.`doctor` = c.`doctor`
       AND d.`fecha` = c.`fecha`
       AND d.`hora` = c.`hora`
    WHERE c.`id_cita` <> d.keep_id
      AND c.`estado` IN ('Pendiente', 'Realizadas', 'Reservado')
      AND NOT EXISTS (
          SELECT 1 FROM `cita_dup_backup` b WHERE b.`id_cita` = c.`id_cita`
      );

    -- 3. Dejar solo una cita activa por franja. Se conserva la de menor id.
    UPDATE `cita` c
    INNER JOIN (
        SELECT `doctor`, `fecha`, `hora`, MIN(`id_cita`) AS keep_id
        FROM `cita`
        WHERE `doctor` > 0
          AND `estado` IN ('Pendiente', 'Realizadas', 'Reservado')
        GROUP BY `doctor`, `fecha`, `hora`
        HAVING COUNT(*) > 1
    ) d ON d.`doctor` = c.`doctor`
       AND d.`fecha` = c.`fecha`
       AND d.`hora` = c.`hora`
    SET c.`estado` = 'Expirado'
    WHERE c.`id_cita` <> d.keep_id
      AND c.`estado` IN ('Pendiente', 'Realizadas', 'Reservado');

    -- 4. Índice único.
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'cita'
          AND INDEX_NAME = 'uq_cita_slot_activo'
    ) THEN
        ALTER TABLE `cita`
            ADD UNIQUE KEY `uq_cita_slot_activo`
                (`doctor`, `fecha`, `hora`, `slot_activo`);
    END IF;
END$$

DELIMITER ;

CALL `tmp_cita_slot_unico`();
DROP PROCEDURE IF EXISTS `tmp_cita_slot_unico`;
