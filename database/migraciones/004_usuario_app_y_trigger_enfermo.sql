-- ===========================================================================
-- 004_usuario_app_y_trigger_enfermo.sql
-- ===========================================================================
-- Objetivo:
--   1) Crear una cuenta MySQL/MariaDB de aplicacion (NO root) con los
--      privilegios necesarios para operar el sistema y ejecutar los
--      respaldos/mantenimiento que ya usa la aplicacion.
--   2) Crear el trigger ENFERMO, inverso al trigger SALUDABLE existente:
--      cuando se registra una visita (INSERT en `control`) cuyo diagnostico
--      NO es un alta medica, el paciente pasa a estado_salud = 'ENFERMO'.
--
-- IMPORTANTE:
--   * Cambia 'CAMBIAR_ESTA_CLAVE' por una clave fuerte antes de ejecutar y
--     guarda esa misma clave en el .env local (DB_USER / DB_PASS).
--   * No subas al repositorio un archivo con la clave real.
--   * Este script se aplica sobre la base principal `bd`, porque alli viven
--     las tablas `control` y `paciente`.
--
-- Uso:
--   mysql -u root -p bd < database/migraciones/004_usuario_app_y_trigger_enfermo.sql
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- 1. Usuario de aplicacion
-- ---------------------------------------------------------------------------
-- Se crea para localhost, 127.0.0.1 y ::1 para que funcione igual si PHP
-- conecta por socket, por IPv4 o por IPv6.
CREATE USER IF NOT EXISTS 'cemjr_app'@'localhost' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
CREATE USER IF NOT EXISTS 'cemjr_app'@'127.0.0.1' IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';
CREATE USER IF NOT EXISTS 'cemjr_app'@'::1'       IDENTIFIED BY 'CAMBIAR_ESTA_CLAVE';

-- Privilegios DML/DDL necesarios sobre la base del sistema.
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

-- Privilegios DML/DDL necesarios sobre la base de seguridad/usuarios.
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

-- Privilegios globales que necesita el modulo de respaldos/mantenimiento:
--   RELOAD             -> FLUSH LOGS (corte de logs binarios)
--   REPLICATION CLIENT -> SHOW MASTER STATUS / SHOW BINARY LOGS
--   PROCESS            -> consultar procesos/estado del servidor
-- No se otorgan SUPER, GRANT OPTION, FILE ni permisos sobre `mysql`.*.
GRANT RELOAD, REPLICATION CLIENT, PROCESS ON *.* TO 'cemjr_app'@'localhost';
GRANT RELOAD, REPLICATION CLIENT, PROCESS ON *.* TO 'cemjr_app'@'127.0.0.1';
GRANT RELOAD, REPLICATION CLIENT, PROCESS ON *.* TO 'cemjr_app'@'::1';

FLUSH PRIVILEGES;

-- ---------------------------------------------------------------------------
-- 2. Triggers SALUDABLE / ENFERMO
-- ---------------------------------------------------------------------------
-- Logica inversa:
--   SALUDABLE: si el diagnostico contiene "alta medica" -> SALUDABLE.
--   ENFERMO:   si el diagnostico NO contiene un alta medica -> ENFERMO.
--
-- `%alta m%dica%` cubre "alta médica" y "alta medica" (con o sin tilde).
-- Las comparaciones LIKE son insensibles a mayusculas/minusculas porque las
-- columnas usan una colacion *_ci.
--
-- Se recrea SALUDABLE solo para que reconozca tambien la variante sin tilde;
-- su comportamiento sigue siendo exactamente el mismo para "alta médica".
DROP TRIGGER IF EXISTS `SALUDABLE`;
DROP TRIGGER IF EXISTS `ENFERMO`;

DELIMITER $$
CREATE TRIGGER `SALUDABLE`
AFTER INSERT ON `control`
FOR EACH ROW
BEGIN
    IF NEW.`diagnostico` LIKE '%alta m%dica%' THEN
        UPDATE `paciente`
           SET `estado_salud` = 'SALUDABLE'
         WHERE `id_paciente` = NEW.`id_paciente`;
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER `ENFERMO`
AFTER INSERT ON `control`
FOR EACH ROW
BEGIN
    IF TRIM(COALESCE(NEW.`diagnostico`, '')) <> ''
       AND NEW.`diagnostico` NOT LIKE '%alta m%dica%'
    THEN
        UPDATE `paciente`
           SET `estado_salud` = 'ENFERMO'
         WHERE `id_paciente` = NEW.`id_paciente`;
    END IF;
END$$
DELIMITER ;
