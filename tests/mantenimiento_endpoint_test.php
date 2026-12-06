<?php
// Verifica el endpoint de listado del módulo de mantenimiento como Superadmin.

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../src/config/config.php';
require_once __DIR__ . '/../src/controllers/ControllerMantenimiento.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

$_SESSION['id_usuario'] = 1;
$_SESSION['id_rol'] = 10; // Superadmin
$_SESSION['validarPBD'] = true;

ob_start();
listarRespaldosMantenimiento();
$salida = ob_get_clean();

$json = json_decode($salida, true);

$ok = is_array($json)
    && ($json['ok'] ?? null) === true
    && isset($json['vps'], $json['nube'], $json['importados'])
    && is_array($json['vps'])
    && is_array($json['nube'])
    && is_array($json['importados']);

printf("ENDPOINT_LISTADO: %s\n", $ok ? 'OK' : 'FALLO');
if (!$ok) {
    echo $salida . PHP_EOL;
    exit(1);
}

exit(0);
