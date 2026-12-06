<?php
// Pruebas de validación de respaldos importados antes de restaurar.

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../src/config/config.php';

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

$modelo = new ModeloMantenimiento();
$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cemjr_validacion_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0777, true);

$crearGz = static function (string $ruta, string $sql): void {
    $gz = gzopen($ruta, 'wb9');
    gzwrite($gz, $sql);
    gzclose($gz);
};

try {
    echo "\n=== ZIP real del sistema ===\n";

    $zips = glob(BACKUP_DIR_COS . DIRECTORY_SEPARATOR . '*.zip') ?: [];
    if (!empty($zips)) {
        $resultado = $modelo->validarRespaldoArchivo($zips[0]);
        check($resultado === '', 'un ZIP del sistema pasa la validación', $resultado);
    } else {
        check(true, 'no hay ZIP local para validar; se omite');
    }

    echo "\n=== .sql.gz seguro ===\n";

    $seguro = $tmpDir . DIRECTORY_SEPARATOR . 'cemjr_bd_seguro.sql.gz';
    $crearGz($seguro, "CREATE TABLE prueba (id INT);\nINSERT INTO prueba VALUES (1);\n");
    check($modelo->validarRespaldoArchivo($seguro) === '', 'un .sql.gz normal pasa la validación');

    echo "\n=== .sql.gz con INTO OUTFILE ===\n";

    $malicioso = $tmpDir . DIRECTORY_SEPARATOR . 'cemjr_bd_malo.sql.gz';
    $crearGz($malicioso, "SELECT 'x' INTO OUTFILE '/tmp/evil.txt';\n");
    check($modelo->validarRespaldoArchivo($malicioso) !== '', 'INTO OUTFILE se rechaza');

    echo "\n=== ZIP con archivo no SQL ===\n";

    $zipMalo = $tmpDir . DIRECTORY_SEPARATOR . 'malo.zip';
    $zip = new ZipArchive();
    $zip->open($zipMalo, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('full_bd_ok.sql', "CREATE TABLE ok (id INT);\n");
    $zip->addFromString('full_bdseguri_ok.sql', "CREATE TABLE seg (id INT);\n");
    $zip->addFromString('shell.php', "<?php echo 'x';");
    $zip->close();
    check($modelo->validarRespaldoArchivo($zipMalo) !== '', 'un ZIP con .php se rechaza');

    echo "\n=== ZIP con ruta de escape ===\n";

    $zipTraversal = $tmpDir . DIRECTORY_SEPARATOR . 'traversal.zip';
    $zip = new ZipArchive();
    $zip->open($zipTraversal, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('../evil.sql', "CREATE TABLE evil (id INT);\n");
    $zip->close();
    check($modelo->validarRespaldoArchivo($zipTraversal) !== '', 'un ZIP con ../ se rechaza');
} finally {
    foreach (glob($tmpDir . DIRECTORY_SEPARATOR . '*') ?: [] as $archivo) {
        @unlink($archivo);
    }
    @rmdir($tmpDir);
}

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
