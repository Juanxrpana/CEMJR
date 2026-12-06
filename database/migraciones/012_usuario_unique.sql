-- ===========================================================================
-- 012_usuario_unique.sql
-- ===========================================================================
-- Objetivo:
--   Garantizar que segurity.usuario.usuario sea único. El índice ya existe en
--   algunas instalaciones, pero no estaba en el dump ni en una migración.
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/012_usuario_unique.sql
--
-- Es idempotente. Si hay usuarios duplicados, aborta con un mensaje claro:
-- no borra usuarios automáticamente.
-- ===========================================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS `tmp_usuario_unique`$$

CREATE PROCEDURE `tmp_usuario_unique`()
BEGIN
    DECLARE v_duplicados INT DEFAULT 0;

    SELECT COUNT(*) INTO v_duplicados
    FROM (
        SELECT `usuario`
        FROM `segurity`.`usuario`
        GROUP BY `usuario`
        HAVING COUNT(*) > 1
    ) AS duplicados;

    IF v_duplicados > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Hay usuarios duplicados en segurity.usuario. Resuelva los duplicados antes de aplicar el índice único.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = 'segurity'
          AND TABLE_NAME = 'usuario'
          AND COLUMN_NAME = 'usuario'
          AND NON_UNIQUE = 0
    ) THEN
        ALTER TABLE `segurity`.`usuario`
            ADD UNIQUE KEY `usuario` (`usuario`);
    END IF;
END$$

DELIMITER ;

CALL `tmp_usuario_unique`();
DROP PROCEDURE IF EXISTS `tmp_usuario_unique`;
