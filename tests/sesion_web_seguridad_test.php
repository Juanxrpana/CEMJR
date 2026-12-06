<?php
// Regresión SEC-05: la sesión web se invalida si el token no coincide, si el
// usuario está bloqueado/inactivo o si fue enviado a la lista negra.

declare(strict_types=1);

require __DIR__ . '/../tests/bootstrap.php';

use App\modelos\Db;
use App\modelos\ModeloUsuarios;

// La prueba usa los métodos de lista negra, que esperan una sesión activa.
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$_SESSION['id_usuario'] = (int)($_SESSION['id_usuario'] ?? 1);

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

// Usuario activo que no sea Superadmin para no bloquear una cuenta crítica.
$stmt = $pdo->query(
    "SELECT u.id_usuario, u.estado, u.token_session
     FROM segurity.usuario u
     INNER JOIN segurity.rol r ON r.id_rol = u.id_rol
     WHERE u.estado = 'ACT' AND r.nombre <> 'Superadmin'
     ORDER BY u.id_usuario ASC
     LIMIT 1"
);
$objetivo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$objetivo) {
    echo "No hay usuario activo para la prueba; se omite.\n";
    exit(0);
}

$id = (int)$objetivo['id_usuario'];
$estadoOriginal = $objetivo['estado'];
$tokenOriginal = $objetivo['token_session'];

$tabla = 'segurity.usuario';
$restaurar = static function () use ($pdo, $id, $estadoOriginal, $tokenOriginal, $tabla): void {
    $stmt = $pdo->prepare("UPDATE {$tabla} SET estado = :estado, token_session = :token WHERE id_usuario = :id");
    $stmt->execute([
        'estado' => $estadoOriginal,
        'token'  => $tokenOriginal,
        'id'     => $id,
    ]);
};

try {
    echo "\n=== Estado y token de la sesión web ===\n";

    $modelo = new ModeloUsuarios(true);
    $modelo->setIdUsuario($id);
    $datos = $modelo->datosSesionWeb();

    check(is_array($datos), 'un usuario activo devuelve datos de sesión');
    check(
        is_array($datos) && (string)($datos['token'] ?? '') === (string)$tokenOriginal,
        'el token comparado es el de la base de datos'
    );

    // Bloqueado: ya no debe devolver datos de sesión.
    $pdo->prepare("UPDATE {$tabla} SET estado = 'BLOQUED' WHERE id_usuario = :id")
        ->execute(['id' => $id]);
    $datosBloqueado = (new ModeloUsuarios(true));
    $datosBloqueado->setIdUsuario($id);
    check($datosBloqueado->datosSesionWeb() === null, 'un usuario bloqueado no tiene sesión válida');

    // Inactivo (DES): tampoco.
    $pdo->prepare("UPDATE {$tabla} SET estado = 'DES' WHERE id_usuario = :id")
        ->execute(['id' => $id]);
    $datosInactivo = (new ModeloUsuarios(true));
    $datosInactivo->setIdUsuario($id);
    check($datosInactivo->datosSesionWeb() === null, 'un usuario desactivado no tiene sesión válida');

    echo "\n=== Enviar a lista negra limpia el token ===\n";

    // Dejar el usuario activo con un token conocido antes de bloquearlo.
    $pdo->prepare("UPDATE {$tabla} SET estado = 'ACT', token_session = 'token-de-prueba' WHERE id_usuario = :id")
        ->execute(['id' => $id]);

    $modeloBlacklist = new ModeloUsuarios();
    $modeloBlacklist->setIdUsuario($id);
    $resultado = $modeloBlacklist->addUserBlackList($id);
    check($resultado === ['exito'], 'la lista negra responde exito', print_r($resultado, true));

    $fila = $pdo->prepare("SELECT estado, token_session FROM {$tabla} WHERE id_usuario = :id");
    $fila->execute(['id' => $id]);
    $actual = $fila->fetch(PDO::FETCH_ASSOC);

    check(($actual['estado'] ?? '') === 'BLOQUED', 'el usuario queda BLOQUED');
    check(($actual['token_session'] ?? null) === null, 'el token de sesión queda limpio');

    echo "\n=== El router detiene la ejecución y compara con hash_equals ===\n";
    $rutas = file_get_contents(__DIR__ . '/../src/config/Rutas.php');
    check(strpos($rutas, 'hash_equals($tokenBd, $tokenSesion)') !== false, 'usa hash_equals para comparar tokens');
    check(strpos($rutas, 'datosSesionWeb()') !== false, 'valida estado y token en cada petición');
    check(strpos($rutas, 'invalidarSesionWeb') !== false, 'existe invalidación centralizada de la sesión');
    $inicioInvalidacion = strpos($rutas, 'private function invalidarSesionWeb');
    $finInvalidacion = $inicioInvalidacion === false
        ? false
        : strpos($rutas, 'private function validarPermisoMovil', $inicioInvalidacion);
    $bloqueInvalidacion = ($inicioInvalidacion !== false && $finInvalidacion !== false)
        ? substr($rutas, $inicioInvalidacion, $finInvalidacion - $inicioInvalidacion)
        : '';

    check(
        strpos($bloqueInvalidacion, "header('Location: /')") !== false
        && strpos($bloqueInvalidacion, 'exit;') !== false,
        'el redirect de sesión inválida termina con exit'
    );
} finally {
    $restaurar();
}

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
