<?php
// Regresión de los P1 de Citas y del control médico:
//   DEF-C05, DEF-C06, DEF-C07, DEF-C10, DEF-C03 y CM-01.

declare(strict_types=1);

require __DIR__ . '/../tests/bootstrap.php';
require_once __DIR__ . '/../src/controllers/ControllerCitas.php';

use App\modelos\Db;
use App\modelos\ModeloCita;
use App\modelos\ModeloControl;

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

function bloqueFuncion(string $codigo, string $nombre): string
{
    $inicio = strpos($codigo, 'function ' . $nombre . '(');
    if ($inicio === false) {
        return '';
    }

    $siguiente = strpos($codigo, "\nfunction ", $inicio + 10);
    return $siguiente === false
        ? substr($codigo, $inicio)
        : substr($codigo, $inicio, $siguiente - $inicio);
}

function probe(string $caso): array
{
    $cmd = escapeshellarg(PHP_BINARY)
        . ' ' . escapeshellarg(__DIR__ . '/citas_endpoint_probe.php')
        . ' ' . escapeshellarg($caso);
    $salida = [];
    $codigo = 1;
    exec($cmd, $salida, $codigo);
    return [implode("\n", $salida), $codigo];
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$_SESSION['id_usuario'] = 1;
$_SESSION['csrf_token'] = 'test';

$pdo = (new Db())->connectionSistema();
$controlador = file_get_contents(__DIR__ . '/../src/controllers/ControllerCitas.php');
$citasJs = file_get_contents(__DIR__ . '/../src/assets/js/ajax/citas.js');

try {
    echo "\n=== DEF-C05: hashes y body inválidos ===\n";

    foreach (['doctores_hash', 'doctores_vacio', 'horario_hash', 'horario_vacio', 'borrar_vacio'] as $caso) {
        [$salida] = probe($caso);

        // El CLI puede imprimir el warning de openssl antes del JSON.
        $inicioJson = strpos($salida, '{');
        $json = $inicioJson === false
            ? null
            : json_decode(substr($salida, $inicioJson), true);

        check(
            is_array($json) && ($json['ok'] ?? null) === false,
            "el caso $caso devuelve JSON de error",
            $salida
        );
    }

    foreach (['mostrarDoctoresCita', 'mostrarHorario', 'eliminarCita'] as $funcion) {
        $bloque = bloqueFuncion($controlador, $funcion);
        check(strpos($bloque, 'try') !== false, "$funcion envuelve unhashId en try");
        check(strpos($bloque, 'unhashId') !== false, "$funcion valida el hash");
        check(strpos($bloque, '409') !== false, "$funcion responde 409 ante datos inválidos");
    }

    echo "\n=== DEF-C07: rango horario invertido ===\n";

    check(
        convertirHorarioCita('1:00 PM a 12:00 PM') === null,
        'un rango invertido se rechaza'
    );
    check(
        convertirHorarioCita('12:00 PM a 12:00 PM') === null,
        'un rango de duración cero se rechaza'
    );
    check(
        convertirHorarioCita('1:00 PM a 2:00 PM') === ['13:00:00', '14:00:00'],
        'un rango válido se conserva'
    );

    echo "\n=== DEF-C10: errores internos sin SQL ===\n";

    check(
        strpos($controlador, '"error" => "Error interno en el servidor: " . $e->getMessage()') === false,
        'no se publica getMessage() en la respuesta'
    );
    check(
        substr_count($controlador, 'Error interno del servidor. Intente nuevamente.') >= 2,
        'las dos rutas APK responden con mensaje genérico'
    );

    echo "\n=== DEF-C03: contrato del id de reserva ===\n";

    check(
        strpos($citasJs, 'data?.data?.id_cita') !== false,
        'citas.js lee data.data.id_cita'
    );
    check(
        strpos($citasJs, 'inputIdCita.value = data.id_cita') === false,
        'ya no lee el id en la raíz de la respuesta'
    );

    echo "\n=== DEF-C03: cambio de opinión libera la reserva anterior ===\n";

    $fechaCambio = '2035-01-02';
    $horaVieja = '09:00:00';
    $horaNueva = '10:00:00';
    $pdo->prepare('DELETE FROM bd.cita WHERE doctor = :doctor AND fecha = :fecha AND hora IN (:hora1, :hora2)')
        ->execute(['doctor' => 38, 'fecha' => $fechaCambio, 'hora1' => $horaVieja, 'hora2' => $horaNueva]);

    $insertVieja = $pdo->prepare(
        'INSERT INTO bd.cita
            (fecha, hora, estado, serviciomedico_id_servicioMedico, paciente_id_paciente,
             hora_salida, doctor, reservado_por, creado_en)
         VALUES
            (:fecha, :hora, "Reservado", 23, 23, "10:00:00", 38, 1, NOW())'
    );
    $insertVieja->execute(['fecha' => $fechaCambio, 'hora' => $horaVieja]);
    $idVieja = (int)$pdo->lastInsertId();

    $cambio = new ModeloCita();
    $cambio->setIdCita($idVieja, true);
    $cambio->setIdPaciente(23);
    $cambio->setIdServicioMedico(100);
    $cambio->setFecha($fechaCambio);
    $cambio->setHora($horaNueva);
    $cambio->setHoraSalida('11:00:00');
    $cambio->setIdDoctor(38);
    $resultadoCambio = $cambio->reservarCita(1);

    check(
        is_array($resultadoCambio) && ($resultadoCambio[0] ?? '') === 'exito',
        'la nueva reserva se crea',
        is_string($resultadoCambio) ? $resultadoCambio : print_r($resultadoCambio, true)
    );

    $estadoViejo = $pdo->prepare('SELECT estado FROM bd.cita WHERE id_cita = :id');
    $estadoViejo->execute(['id' => $idVieja]);
    check($estadoViejo->fetchColumn() === 'Expirado', 'la reserva anterior pasa a Expirado');

    $nueva = $pdo->prepare(
        'SELECT estado FROM bd.cita WHERE doctor = 38 AND fecha = :fecha AND hora = :hora'
    );
    $nueva->execute(['fecha' => $fechaCambio, 'hora' => $horaNueva]);
    check($nueva->fetchColumn() === 'Reservado', 'el nuevo cupo queda reservado');

    $pdo->prepare('DELETE FROM bd.cita WHERE doctor = 38 AND fecha = :fecha AND hora IN (:hora1, :hora2)')
        ->execute(['fecha' => $fechaCambio, 'hora1' => $horaVieja, 'hora2' => $horaNueva]);

    echo "\n=== DEF-C06: realizadas sin depender del servicio actual ===\n";

    $doctor = 38;
    $servicio = 25;
    $paciente = 23;
    $fecha = '2035-01-06';
    $hora = '03:00:00';

    $pdo->prepare('DELETE FROM bd.cita WHERE doctor = :doctor AND fecha = :fecha AND hora = :hora')
        ->execute(['doctor' => $doctor, 'fecha' => $fecha, 'hora' => $hora]);

    $insert = $pdo->prepare(
        'INSERT INTO bd.cita
            (fecha, hora, estado, serviciomedico_id_servicioMedico, paciente_id_paciente,
             hora_salida, doctor, creado_en)
         VALUES
            (:fecha, :hora, "Realizadas", :servicio, :paciente, "04:00:00", :doctor, NOW())'
    );
    $insert->execute([
        'fecha'    => $fecha,
        'hora'     => $hora,
        'servicio' => $servicio,
        'paciente' => $paciente,
        'doctor'   => $doctor,
    ]);
    $idCita = (int)$pdo->lastInsertId();

    $modelo = new ModeloCita();
    $realizadas = $modelo->mostrarCitaR(0, 1000, '', 'c.id_cita', 'DESC');
    $ids = array_map(static fn($fila) => (int)$fila['id_cita'], $realizadas);
    check(in_array($idCita, $ids, true), 'la cita realizada aparece aunque no exista el mapeo doctor-servicio');

    $totalModelo = $modelo->contarTotalCitas('realizada', 'Realizadas');
    $totalSql = (int)$pdo->query(
        "SELECT COUNT(*) FROM bd.serviciomedico sm
         INNER JOIN bd.cita c ON c.serviciomedico_id_servicioMedico = sm.id_servicioMedico
         INNER JOIN bd.paciente p ON p.id_paciente = c.paciente_id_paciente
         INNER JOIN bd.personal pe ON pe.id_personal = c.doctor
         INNER JOIN bd.especialidad e ON e.id_especialidad = pe.id_especialidad
         INNER JOIN bd.categoria_servicio cs ON cs.id_categoria = sm.id_categoria
         WHERE c.estado = 'Realizadas' AND p.estado = 'ACT'"
    )->fetchColumn();

    check($totalModelo === $totalSql, 'recordsTotal coincide con el conteo directo', "modelo=$totalModelo sql=$totalSql");

    $pdo->prepare('DELETE FROM bd.cita WHERE id_cita = :id')->execute(['id' => $idCita]);

    echo "\n=== CM-01: control de otro médico o que no es el último ===\n";

    $configurarControl = static function (int $idControl, int $idUsuario): ModeloControl {
        $m = new ModeloControl();
        $m->setIdControl($idControl);
        $m->setHistorial('Historial de prueba');
        $m->setDiagnostico('Diagnóstico de prueba');
        $m->setIndicaciones('Indicaciones de prueba');
        $m->setFechaRegreso('2035-01-01', true);
        $m->setNota('');
        $m->setSeveridad('LEVE');
        $m->setIdUsuario($idUsuario);
        return $m;
    };

    $intentarEditar = static function (ModeloControl $modelo, int $idUsuario): string {
        try {
            $resultado = $modelo->editarControl($idUsuario);
            return is_string($resultado) ? $resultado : json_encode($resultado);
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    };

    // Control 55 (paciente 102) pertenece al usuario 46; se intenta como 1.
    $ajeno = $intentarEditar($configurarControl(55, 1), 1);
    check(
        strpos($ajeno, 'creó el control') !== false,
        'otro médico no puede editar el control',
        $ajeno
    );

    // Control 54 (paciente 102, dueño 43) no es el último: el último es 55.
    $noUltimo = $intentarEditar($configurarControl(54, 43), 43);
    check(
        strpos($noUltimo, 'último control') !== false,
        'solo el último control del paciente es editable',
        $noUltimo
    );
} finally {
    $pdo->prepare('DELETE FROM bd.cita WHERE doctor = :doctor AND fecha = :fecha AND hora = :hora')
        ->execute(['doctor' => 38, 'fecha' => '2035-01-06', 'hora' => '03:00:00']);
    $pdo->prepare('DELETE FROM bd.cita WHERE doctor = 38 AND fecha = :fecha AND hora IN (:hora1, :hora2)')
        ->execute(['fecha' => '2035-01-02', 'hora1' => '09:00:00', 'hora2' => '10:00:00']);
}

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
