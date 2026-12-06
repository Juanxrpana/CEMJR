-- ===========================================================================
-- 006_usuario_y_permisos_respaldo.sql
-- ===========================================================================
-- Crea/asegura el usuario de aplicación `cemjr_app` y le otorga los permisos
-- necesarios para operar el sistema y ejecutar respaldos/restauración.
--
-- Este archivo consolida:
--   * 004_usuario_app_y_trigger_enfermo.sql  (creación del usuario)
--   * 005_permisos_respaldo_cemjr_app.sql    (lectura de rutinas)
--
-- Uso:
--   mysql -u root -p < database/migraciones/006_usuario_y_permisos_respaldo.sql
--
-- Antes de ejecutar:
--   1. Reemplaza CAMBIAR_ESTA_CLAVE por una clave fuerte.
--   2. Guarda la misma clave en .env:
--        DB_USER=cemjr_app
--        DB_PASS=la_misma_clave
--   3. Ajusta `bd` y `segurity` si tus bases tienen otro nombre.
--
-- Notas:
--   * Es idempotente: se puede ejecutar varias veces.
--   * `CREATE USER IF NOT EXISTS` no cambia la clave si el usuario ya existe.
--     Si necesitas fijarla, usa las líneas ALTER USER comentadas al final.
--   * `SELECT ON mysql.proc` es para MariaDB 10.x. En MySQL 8 usar
--     `GRANT SHOW_ROUTINE ON *.* ...` en lugar de esa línea.
--   * No se otorgan SUPER, GRANT OPTION ni FILE.
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- 1. Usuario de aplicación para los tres hosts habituales
-- ---------------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'cemjr_app'@'localhost' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
CREATE USER IF NOT EXISTS 'cemjr_app'@'127.0.0.1' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
CREATE USER IF NOT EXISTS 'cemjr_app'@'::1'       IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';

-- ---------------------------------------------------------------------------
-- 2. Permisos sobre la base principal `bd`
-- ---------------------------------------------------------------------------
GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES,
      CREATE VIEW, SHOW VIEW,
      CREATE ROUTINE, ALTER ROUTINE, EXECUTE,
      EVENT, TRIGGER
  ON `bd`.* TO 'cemjr_app'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES,
      CREATE VIEW, SHOW VIEW,
      CREATE ROUTINE, ALTER ROUTINE, EXECUTE,
      EVENT, TRIGGER
  ON `bd`.* TO 'cemjr_app'@'127.0.0.1';

GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES,
      CREATE VIEW, SHOW VIEW,
      CREATE ROUTINE, ALTER ROUTINE, EXECUTE,
      EVENT, TRIGGER
  ON `bd`.* TO 'cemjr_app'@'::1';

-- ---------------------------------------------------------------------------
-- 3. Permisos sobre la base de seguridad/usuarios `segurity`
-- ---------------------------------------------------------------------------
GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES,
      CREATE VIEW, SHOW VIEW,
      CREATE ROUTINE, ALTER ROUTINE, EXECUTE,
      EVENT, TRIGGER
  ON `segurity`.* TO 'cemjr_app'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES,
      CREATE VIEW, SHOW VIEW,
      CREATE ROUTINE, ALTER ROUTINE, EXECUTE,
      EVENT, TRIGGER
  ON `segurity`.* TO 'cemjr_app'@'127.0.0.1';

GRANT SELECT, INSERT, UPDATE, DELETE,
      CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES,
      CREATE VIEW, SHOW VIEW,
      CREATE ROUTINE, ALTER ROUTINE, EXECUTE,
      EVENT, TRIGGER
  ON `segurity`.* TO 'cemjr_app'@'::1';

-- ---------------------------------------------------------------------------
-- 4. Permisos globales que necesita el módulo de respaldos
-- ---------------------------------------------------------------------------
--   RELOAD             -> FLUSH LOGS / corte de Binary Log
--   REPLICATION CLIENT -> SHOW MASTER STATUS
--   PROCESS            -> estado de procesos del servidor
--
-- No se otorgan SUPER, GRANT OPTION ni FILE.
GRANT RELOAD, REPLICATION CLIENT, PROCESS ON *.* TO 'cemjr_app'@'localhost';
GRANT RELOAD, REPLICATION CLIENT, PROCESS ON *.* TO 'cemjr_app'@'127.0.0.1';
GRANT RELOAD, REPLICATION CLIENT, PROCESS ON *.* TO 'cemjr_app'@'::1';

-- ---------------------------------------------------------------------------
-- 5. Permiso para incluir procedimientos/funciones en el respaldo
-- ---------------------------------------------------------------------------
-- MariaDB 10.x: mysqldump --routines lee las definiciones desde mysql.proc.
-- Este permiso NO da acceso a usuarios, contraseñas ni al resto de mysql.*.
GRANT SELECT ON `mysql`.`proc` TO 'cemjr_app'@'localhost';
GRANT SELECT ON `mysql`.`proc` TO 'cemjr_app'@'127.0.0.1';
GRANT SELECT ON `mysql`.`proc` TO 'cemjr_app'@'::1';

FLUSH PRIVILEGES;

-- ---------------------------------------------------------------------------
-- 6. Opcional: fijar la clave si el usuario ya existía
-- ---------------------------------------------------------------------------
-- Descomenta solo si necesitas cambiar la contraseña de un usuario existente.
-- Recuerda actualizar DB_PASS en .env con la misma clave.
--
-- ALTER USER 'cemjr_app'@'localhost' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
-- ALTER USER 'cemjr_app'@'127.0.0.1' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
-- ALTER USER 'cemjr_app'@'::1' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
