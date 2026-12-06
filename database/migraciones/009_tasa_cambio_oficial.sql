-- ===========================================================================
-- 009_tasa_cambio_oficial.sql
-- ===========================================================================
-- Objetivo:
--   Guardar en el servidor la tasa oficial del d�a (Bs por USD), de modo que
--   la facturaci�n y la hospitalizaci�n usen SIEMPRE la tasa persistida y no
--   un valor enviado desde el navegador.
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/009_tasa_cambio_oficial.sql
--
-- Es idempotente.
-- ===========================================================================

CREATE TABLE IF NOT EXISTS `tasa_cambio` (
  `fecha` DATE NOT NULL,
  `tasa` DECIMAL(12,4) NOT NULL,
  `origen` VARCHAR(10) NOT NULL DEFAULT 'API' COMMENT 'API o MANUAL (solo supervisor)',
  `id_usuario` INT(11) NULL COMMENT 'Usuario que fij� la tasa manual, si aplica',
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`fecha`),
  KEY `idx_tasa_cambio_origen` (`origen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
