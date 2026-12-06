<?php
// Verifica que el módulo de mantenimiento pueda listar respaldos por origen.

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

$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
$modelo = new ModeloMantenimiento();

$vps = $modelo->listarRespaldosLocales($backupRuta);
check(is_array($vps), 'lista de respaldos VPS es un arreglo');
check(
    empty($vps) || isset($vps[0]['nombre'], $vps[0]['origen'], $vps[0]['tipo']),
    'los respaldos VPS tienen nombre, origen y tipo'
);

$importados = $modelo->listarRespaldosImportados($backupRuta);
check(is_array($importados), 'lista de importados es un arreglo');
foreach ($importados as $item) {
    check(($item['origen'] ?? '') === 'importado', 'cada importado tiene origen importado');
    check(in_array($item['tipo'] ?? '', ['zip', 'sqlgz'], true), 'cada importado tiene tipo válido');
}

$nube = $modelo->listarRespaldosNube();
check(is_array($nube), 'lista de nube es un arreglo');

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
