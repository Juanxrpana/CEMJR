<?php
// verificar_tls_db.php
//
// Comprueba si la conexión PDO del sistema está cifrada con TLS y si MariaDB
// exige conexiones seguras. Pensado para ejecutarse en el VPS:
//
//   php database/verificar_tls_db.php --strict
//
// --strict devuelve código 1 si la conexión no usa TLS o si
// require_secure_transport no está en ON.

if (php_sapi_name() !== 'cli') {
    die("Acceso denegado. Este script solo puede ejecutarse desde la terminal.\n");
}

$baseDir = __DIR__ . '/..';

require_once $baseDir . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable($baseDir);
$dotenv->safeLoad();

require_once $baseDir . '/src/config/config.php';
require_once $baseDir . '/src/modelos/Db.php';

use App\modelos\Db;

$strict = in_array('--strict', $argv, true);

try {
    $pdo = (new Db())->connectionSistema();
} catch (\Throwable $e) {
    fwrite(STDERR, "ERROR: no se pudo conectar: " . $e->getMessage() . "\n");
    exit(1);
}

function showValor(PDO $pdo, string $tipo, string $nombre): string
{
    $permitidos = ['Ssl_cipher', 'have_ssl', 'require_secure_transport'];
    if (!in_array($nombre, $permitidos, true)) {
        return '';
    }

    $sql = ($tipo === 'status' ? 'SHOW STATUS LIKE ' : 'SHOW VARIABLES LIKE ')
        . $pdo->quote($nombre);
    $fila = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC);

    if (!is_array($fila)) {
        return '';
    }

    return (string)($fila['Value'] ?? $fila['value'] ?? '');
}

$version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
$cipher = showValor($pdo, 'status', 'Ssl_cipher');
$haveSsl = showValor($pdo, 'variables', 'have_ssl');
$requireSecure = showValor($pdo, 'variables', 'require_secure_transport');

echo "Servidor: $version\n";
echo "have_ssl: " . ($haveSsl !== '' ? $haveSsl : 'no disponible') . "\n";
echo "Ssl_cipher: " . ($cipher !== '' ? $cipher : 'SIN TLS') . "\n";
echo "require_secure_transport: " . ($requireSecure !== '' ? $requireSecure : 'no disponible') . "\n";

$ok = $cipher !== '' && $requireSecure === 'ON';

if ($strict && !$ok) {
    fwrite(STDERR, "ERROR: la conexión no cumple TLS + require_secure_transport.\n");
    exit(1);
}

exit(0);
