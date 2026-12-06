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
-- Notas:
--   * Las hospitalizaciones existentes quedan con `control_id_control = NULL`.
--     El modelo usa un fallback al último control para no romper el historial.
--   * ON DELETE SET NULL evita borrar controles si se elimina una
--     hospitalización.
-- ===========================================================================

ALTER TABLE `hospitalizacion`
  ADD COLUMN `control_id_control` INT(11) NULL AFTER `personal_id_personal`,
  ADD KEY `fk_hospitalizacion_control` (`control_id_control`),
  ADD CONSTRAINT `fk_hospitalizacion_control`
    FOREIGN KEY (`control_id_control`) REFERENCES `control` (`id_control`)
    ON DELETE SET NULL ON UPDATE CASCADE;

-- Verificación:
-- SHOW CREATE TABLE hospitalizacion;
