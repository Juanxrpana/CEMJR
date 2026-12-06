-- ===========================================================================
-- 016_patologia_por_control.sql
-- ===========================================================================
-- Objetivo: asociar cada patologia con el control clinico que la registro.
-- Reemplaza la relaci�n hist�rica por fecha con una FK a control.

ALTER TABLE `patologiadepaciente`
  ADD COLUMN `id_control` INT(11) NULL AFTER `id_paciente`,
  ADD KEY `idx_patologia_control` (`id_control`);

-- Intenta recuperar el control historico usando paciente y fecha.
-- Cuando hay varios controles el mismo dia, conserva el mas reciente.
UPDATE `patologiadepaciente` pdp
SET pdp.`id_control` = (
    SELECT c.`id_control`
    FROM `control` c
    WHERE c.`id_paciente` = pdp.`id_paciente`
      AND c.`fecha_control` = DATE(pdp.`fecha_registro`)
    ORDER BY c.`id_control` DESC
    LIMIT 1
)
WHERE pdp.`id_control` IS NULL;

ALTER TABLE `patologiadepaciente`
  DROP INDEX `uq_patologia_paciente_dia`,
  ADD CONSTRAINT `fk_patologia_control`
    FOREIGN KEY (`id_control`) REFERENCES `control` (`id_control`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  ADD UNIQUE KEY `uq_patologia_control`
    (`id_control`, `id_patologia`);
