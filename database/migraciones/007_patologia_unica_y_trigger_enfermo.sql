-- ===========================================================================
-- 007_patologia_unica_y_trigger_enfermo.sql
-- ===========================================================================
-- Objetivo:
--   1) Evitar patologías duplicadas para el mismo paciente y el mismo día.
--   2) Dejar el trigger ENFERMO en una forma simple que funcione también
--      cuando se ejecuta desde phpMyAdmin (sin bloques BEGIN/END).
--
-- Aplicar sobre la base principal `bd`:
--   mysql -u root -p bd < database/migraciones/007_patologia_unica_y_trigger_enfermo.sql
--
-- IMPORTANTE:
--   * Antes de ejecutar, haz respaldo de `patologiadepaciente`.
--   * La migración conserva el registro más antiguo de cada duplicado y
--     guarda una copia de los duplicados en `patologiadepaciente_dup_backup`.
--   * Las columnas `id_paciente` y `id_patologia` permiten NULL; si son NULL,
--     el índice único no bloquea duplicados. En la práctica el sistema siempre
--     las envía, pero conviene revisar esos casos.
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- 1. Respaldo de duplicados (mismo paciente + patología + día)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `patologiadepaciente_dup_backup` AS
SELECT p1.*
FROM `patologiadepaciente` p1
INNER JOIN `patologiadepaciente` p2
    ON p1.`id_paciente` = p2.`id_paciente`
   AND p1.`id_patologia` = p2.`id_patologia`
   AND DATE(p1.`fecha_registro`) = DATE(p2.`fecha_registro`)
   AND p1.`id_patologiaDePaciente` > p2.`id_patologiaDePaciente`;

-- ---------------------------------------------------------------------------
-- 2. Eliminar duplicados conservando el registro más antiguo
-- ---------------------------------------------------------------------------
DELETE p1
FROM `patologiadepaciente` p1
INNER JOIN `patologiadepaciente` p2
    ON p1.`id_paciente` = p2.`id_paciente`
   AND p1.`id_patologia` = p2.`id_patologia`
   AND DATE(p1.`fecha_registro`) = DATE(p2.`fecha_registro`)
   AND p1.`id_patologiaDePaciente` > p2.`id_patologiaDePaciente`;

-- ---------------------------------------------------------------------------
-- 3. Columna generada + índice único por paciente, patología y día
-- ---------------------------------------------------------------------------
ALTER TABLE `patologiadepaciente`
  ADD COLUMN `fecha_dia` DATE
    GENERATED ALWAYS AS (DATE(`fecha_registro`)) STORED,
  ADD UNIQUE KEY `uq_patologia_paciente_dia`
    (`id_paciente`, `id_patologia`, `fecha_dia`);

-- ---------------------------------------------------------------------------
-- 4. Trigger ENFERMO (una sola sentencia, sin DELIMITER)
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS `ENFERMO`;

CREATE TRIGGER `ENFERMO`
AFTER INSERT ON `control`
FOR EACH ROW
UPDATE `paciente`
   SET `estado_salud` = 'ENFERMO'
 WHERE `id_paciente` = NEW.`id_paciente`
   AND TRIM(COALESCE(NEW.`diagnostico`, '')) <> ''
   AND NEW.`diagnostico` NOT LIKE '%alta m%dica%';

-- ---------------------------------------------------------------------------
-- 5. Verificación rápida
-- ---------------------------------------------------------------------------
-- SHOW CREATE TABLE patologiadepaciente;
-- SHOW INDEX FROM patologiadepaciente;
-- SHOW TRIGGERS FROM bd LIKE 'control';
