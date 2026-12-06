<?php
// Prueba segura de restauración de un .sql.gz en una base temporal.
// No toca `bd` ni `segurity`: crea y elimina `bd_restore_test`.

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../src/config/config.php';

use App\modelos\Db;
use App\modelos\ModeloMantenimiento;

$fallos = 0;
$pruebas = 0;

function check(bool $ok, string $mensaje, string $detalle = ''): void
{
    global $fallos, $pruebas;
    $pruebas++;
    if ($ok) {
        printf("  ok: %s\n", $mensaje);
        return;
    }
    $fallos++;
    printf("  FALLO: %s%s\n", $mensaje, $detalle !== '' ? " — $detalle" : '');
}

$pdo = (new Db())->connectionSistema();
$pdo->exec('DROP TABLE IF EXISTS bd.test_restore');
$pdo->exec('DROP DATABASE IF EXISTS bd_restore_test');
$pdo->exec('CREATE DATABASE bd_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cemjr_restore_test_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0777, true);

$nombre = 'cemjr_bd_20990101_000000.sql.gz';
$ruta = $tmpDir . DIRECTORY_SEPARATOR . $nombre;
$sql = "CREATE TABLE test_restore (id INT PRIMARY KEY, nombre VARCHAR(20) NOT NULL);\n"
    . "INSERT INTO test_restore (id, nombre) VALUES (1, 'ok');\n";

$gz = gzopen($ruta, 'wb9');
gzwrite($gz, $sql);
gzclose($gz);
file_put_contents($ruta . '.sha256', hash_file('sha256', $ruta) . '  ' . $nombre . PHP_EOL);

$modelo = new ModeloMantenimiento();

// Redirigir la restauración a la base temporal.
$ref = new ReflectionClass(ModeloMantenimiento::class);
$prop = $ref->getProperty('dbname');
$prop->setAccessible(true);
$prop->setValue($modelo, 'bd_restore_test');

try {
    echo "\n=== Restauración .sql.gz en base temporal ===\n";

    $resultado = $modelo->restaurarBackup($tmpDir . DIRECTORY_SEPARATOR, $nombre);
    check(
        strpos($resultado, 'exitosa') !== false,
        'la restauración .sql.gz termina correctamente',
        $resultado
    );

    $tabla = $pdo->query("SHOW TABLES FROM bd_restore_test LIKE 'test_restore'")->fetchColumn();
    check($tabla === 'test_restore', 'la tabla de prueba existe después de restaurar');

    $valor = $pdo->query('SELECT nombre FROM bd_restore_test.test_restore WHERE id = 1')->fetchColumn();
    check($valor === 'ok', 'los datos restaurados son correctos');
} finally {
    $pdo->exec('DROP TABLE IF EXISTS bd.test_restore');
    $pdo->exec('DROP DATABASE IF EXISTS bd_restore_test');
    foreach (glob($tmpDir . DIRECTORY_SEPARATOR . '*') ?: [] as $archivo) {
        @unlink($archivo);
    }
    @rmdir($tmpDir);
}

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
