-- ===========================================================================
-- 015_schema_migrations.sql
-- ===========================================================================
-- Objetivo:
--   Crear un registro mínimo de migraciones aplicadas. No sustituye un runner
--   de migraciones; deja constancia de lo que ya está en el esquema.
--
-- Aplicar sobre `bd`:
--   mysql -u root -p bd < database/migraciones/015_schema_migrations.sql
--
-- Es idempotente.
-- ===========================================================================

CREATE TABLE IF NOT EXISTS `schema_migrations` (
    `migracion` VARCHAR(100) NOT NULL,
    `aplicada_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `nota` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`migracion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `schema_migrations` (`migracion`, `nota`) VALUES
('002_factura_integridad.sql', 'Importes DECIMAL y detalle de factura'),
('003_factura_tipo_cambio.sql', 'Tipo de cambio en factura'),
('004_usuario_app_y_trigger_enfermo.sql', 'Usuario de aplicación y trigger ENFERMO'),
('005_permisos_respaldo_cemjr_app.sql', 'Lectura de rutinas para respaldo'),
('006_usuario_y_permisos_respaldo.sql', 'Consolidación de permisos de respaldo'),
('007_patologia_unica_y_trigger_enfermo.sql', 'Patologías únicas por paciente/día'),
('008_hospitalizacion_control.sql', 'Relación hospitalización-control'),
('009_tasa_cambio_oficial.sql', 'Tasa oficial persistida en servidor'),
('010_cita_reserva_propietario.sql', 'Dueño de la reserva de cita'),
('011_cita_slot_unico.sql', 'Índice único de franja de cita'),
('012_usuario_unique.sql', 'Usuario único en segurity.usuario'),
('013_vistas_security_invoker.sql', 'Vistas con SQL SECURITY INVOKER'),
('014_hospitalizacion_decimal.sql', 'Importes de hospitalización en DECIMAL'),
('015_schema_migrations.sql', 'Registro de migraciones aplicadas');
