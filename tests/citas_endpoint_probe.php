<?php
// Sonda para probar endpoints de Citas que terminan con responderJson()/exit.
// Uso: php tests/citas_endpoint_probe.php <caso>

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$_SESSION = [
    'id_usuario' => 1,
    'id_rol'     => 1,
    'csrf_token' => 'test',
];
$_SERVER['HTTP_X_CSRF_TOKEN'] = 'test';

require __DIR__ . '/../src/controllers/ControllerCitas.php';

$caso = $argv[1] ?? '';

switch ($caso) {
    case 'doctores_hash':
        mostrarDoctoresCita(['abc']);
        break;

    case 'doctores_vacio':
        mostrarDoctoresCita([]);
        break;

    case 'horario_hash':
        mostrarHorario(['abc']);
        break;

    case 'horario_vacio':
        mostrarHorario([]);
        break;

    case 'borrar_vacio':
        eliminarCita();
        break;

    default:
        fwrite(STDERR, "Caso desconocido\n");
        exit(2);
}
