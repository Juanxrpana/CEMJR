<?php

namespace App\modelos;

require_once __DIR__ . "/../config/config.php";

use PDO;
use PDOException;

class Db
{
    private $host = host_cos;
    private $user = user_cos;
    private $pass = pass_cos;
    private $dbname = dbname_cos;
    private $dbsegname = dbsegname_cos;

    /**
     * Crea una conexión PDO. Si DB_SSL_CA está configurado en el .env, la
     * conexión exige TLS y verifica el certificado del servidor.
     */
    private function crearConexion(string $dbname): PDO
    {
        $dsn = "mysql:host={$this->host};dbname={$dbname}";
        $opciones = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

        // TLS opcional: en local queda desactivado si DB_SSL_CA está vacío.
        if (defined('db_ssl_ca') && db_ssl_ca !== '') {
            // Si se pidió TLS pero el driver no lo soporta, no se permite una
            // conexión silenciosa sin cifrar.
            if (!defined('PDO::MYSQL_ATTR_SSL_CA')) {
                throw new PDOException('TLS configurado en DB_SSL_CA, pero pdo_mysql no soporta SSL.');
            }

            $opciones[PDO::MYSQL_ATTR_SSL_CA] = db_ssl_ca;

            if (
                defined('db_ssl_cert') && db_ssl_cert !== ''
                && defined('PDO::MYSQL_ATTR_SSL_CERT')
            ) {
                $opciones[PDO::MYSQL_ATTR_SSL_CERT] = db_ssl_cert;
            }

            if (
                defined('db_ssl_key') && db_ssl_key !== ''
                && defined('PDO::MYSQL_ATTR_SSL_KEY')
            ) {
                $opciones[PDO::MYSQL_ATTR_SSL_KEY] = db_ssl_key;
            }

            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (bool)db_ssl_verify;
            }
        }

        return new PDO($dsn, $this->user, $this->pass, $opciones);
    }

    // Conexión a base de datos principal
    public function connectionSistema()
    {
        try {
            return $this->crearConexion($this->dbname);
        } catch (PDOException $e) {
            die("Error en conexión a bd_sistema: " . $e->getMessage());
        }
    }

    // Conexión a base de datos secundaria
    public function connectionSegurity()
    {
        try {
            return $this->crearConexion($this->dbsegname);
        } catch (PDOException $e) {
            die("Error en conexión a bd_reportes: " . $e->getMessage());
        }
    }
}
