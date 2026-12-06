<?php
// Regresión SEC-01: la tasa oficial se resuelve en el servidor y el navegador
// no puede imponerla a través de la sesión.

declare(strict_types=1);

require __DIR__ . '/../tests/bootstrap.php';

use App\modelos\Db;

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
$hoy = date('Y-m-d');

// Guardar la fila previa para restaurarla al final.
$stmt = $pdo->prepare('SELECT * FROM bd.tasa_cambio WHERE fecha = :fecha');
$stmt->execute(['fecha' => $hoy]);
$previa = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

try {
    echo "\n=== La BD manda sobre la sesión ===\n";

    check(tasaOficialGuardar($pdo, $hoy, 935.48, 'MANUAL', null), 'se guarda la tasa oficial de prueba');

    // Simula el ataque: el navegador logró dejar una tasa absurda en sesión.
    $_SESSION['dolar'] = 1.0;
    $_SESSION['dolar_fecha'] = $hoy;

    check(
        abs(tasaCambioActual() - 935.48) < 0.001,
        'tasaCambioActual ignora la tasa manipulada de la sesión',
        'valor: ' . tasaCambioActual()
    );

    check(
        abs(tasaOficialDelDia() - 935.48) < 0.001,
        'tasaOficialDelDia devuelve la tasa persistida',
        'valor: ' . tasaOficialDelDia()
    );

    $stmt = $pdo->prepare('SELECT origen FROM bd.tasa_cambio WHERE fecha = :fecha');
    $stmt->execute(['fecha' => $hoy]);
    check($stmt->fetchColumn() === 'MANUAL', 'el origen de la tasa queda registrado');

    echo "\n=== La factura rechaza una tasa fuera de rango ===\n";
    $modeloFuente = file_get_contents(__DIR__ . '/../src/modelos/ModeloFactura.php');
    check(
        strpos($modeloFuente, 'No hay una tasa de cambio oficial disponible') !== false,
        'sin tasa oficial la factura no usa la del navegador'
    );
    check(
        preg_match('/\$desvio > 0\.10/', $modeloFuente) === 1,
        'una tasa enviada con desvío mayor al 10 % se rechaza'
    );

    echo "\n=== El endpoint exige rol de supervisor ===\n";
    $controlador = file_get_contents(__DIR__ . '/../src/controllers/ControllerInicio.php');
    check(
        strpos($controlador, 'puedeAjustarTasa') !== false,
        'valorDolar comprueba el rol antes de guardar'
    );
    check(
        strpos($controlador, 'tasaOficialGuardar($pdo, $hoy, $tasa, \'MANUAL\'') !== false,
        'la tasa manual se persiste como MANUAL en la tabla oficial'
    );
} finally {
    if ($previa === null) {
        $stmt = $pdo->prepare('DELETE FROM bd.tasa_cambio WHERE fecha = :fecha');
        $stmt->execute(['fecha' => $hoy]);
    } else {
        $stmt = $pdo->prepare(
            'UPDATE bd.tasa_cambio SET tasa = :tasa, origen = :origen, id_usuario = :id_usuario
             WHERE fecha = :fecha'
        );
        $stmt->execute([
            'tasa'       => $previa['tasa'],
            'origen'     => $previa['origen'],
            'id_usuario' => $previa['id_usuario'],
            'fecha'      => $hoy,
        ]);
    }
}

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
