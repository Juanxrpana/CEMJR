-- ===========================================================================
-- 005_permisos_respaldo_cemjr_app.sql
-- ===========================================================================
-- Objetivo:
--   Permitir que el usuario de aplicación `cemjr_app` genere respaldos
--   completos que incluyan procedimientos y funciones almacenadas.
--
-- Motivo:
--   En MariaDB, `mysqldump --routines` necesita leer las definiciones desde
--   `mysql.proc`. Sin este permiso, el respaldo funciona pero omite las
--   rutinas y devuelve el aviso:
--     "No se pudieron incluir procedimientos y funciones almacenadas..."
--
--   Este permiso NO da acceso a las tablas de usuarios ni a los hashes de
--   contraseñas. Solo permite leer definiciones de rutinas.
--
-- Uso:
--   mysql -u root -p < database/migraciones/005_permisos_respaldo_cemjr_app.sql
--
-- Nota para MySQL 8:
--   MySQL 8 no tiene `mysql.proc`; en ese caso usar:
--     GRANT SHOW_ROUTINE ON *.* TO 'cemjr_app'@'localhost';
--   (y repetir para 127.0.0.1 y ::1).
-- ===========================================================================

-- Se otorga para los mismos hosts que crea la migración 004.
GRANT SELECT ON `mysql`.`proc` TO 'cemjr_app'@'localhost';
GRANT SELECT ON `mysql`.`proc` TO 'cemjr_app'@'127.0.0.1';
GRANT SELECT ON `mysql`.`proc` TO 'cemjr_app'@'::1';

FLUSH PRIVILEGES;
