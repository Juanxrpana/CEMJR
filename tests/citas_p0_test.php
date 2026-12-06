<?php
// Regresión de los P0 de Citas:
//   DEF-C01: no borrar citas Realizadas, no repetir el borrado.
//   DEF-C04: solo el dueño de la reserva (y con el mismo paciente) confirma.
//   DEF-C02: el índice único de franja rechaza la segunda cita activa.

declare(strict_types=1);

require __DIR__ . '/../tests/bootstrap.php';

use App\modelos\Db;
use App\modelos\ModeloCita;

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

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$_SESSION['id_usuario'] = 1;

$pdo = (new Db())->connectionSistema();

$doctor = 38;      // martes a viernes, 08:00 - 14:00
$servicio = 23;    // servicio activo de la categoría 100
$paciente = 23;
$paciente2 = 24;

function limpiarSlot(PDO $pdo, int $doctor, string $fecha, string $hora): void
{
    $stmt = $pdo->prepare(
        'DELETE FROM bd.cita WHERE doctor = :doctor AND fecha = :fecha AND hora = :hora'
    );
    $stmt->execute(['doctor' => $doctor, 'fecha' => $fecha, 'hora' => $hora]);
}

function insertarCita(
    PDO $pdo,
    int $doctor,
    string $fecha,
    string $hora,
    string $estado,
    int $paciente,
    int $servicio,
    ?int $reservadoPor = null
): int {
    $stmt = $pdo->prepare(
        'INSERT INTO bd.cita
            (fecha, hora, estado, serviciomedico_id_servicioMedico, paciente_id_paciente,
             hora_salida, doctor, reservado_por, creado_en)
         VALUES
            (:fecha, :hora, :estado, :servicio, :paciente,
             ADDTIME(:hora, "01:00:00"), :doctor, :reservado_por, NOW())'
    );
    $stmt->execute([
        'fecha'        => $fecha,
        'hora'         => $hora,
        'estado'       => $estado,
        'servicio'     => $servicio,
        'paciente'     => $paciente,
        'doctor'       => $doctor,
        'reservado_por' => $reservadoPor,
    ]);

    return (int)$pdo->lastInsertId();
}

function estadoCita(PDO $pdo, int $id): ?string
{
    $stmt = $pdo->prepare('SELECT estado FROM bd.cita WHERE id_cita = :id');
    $stmt->execute(['id' => $id]);
    $valor = $stmt->fetchColumn();
    return $valor === false ? null : (string)$valor;
}

try {
    echo "\n=== DEF-C02: índice único de franja ===\n";

    $idx = $pdo->query("SHOW INDEX FROM bd.cita WHERE Key_name = 'uq_cita_slot_activo'")->fetchAll(PDO::FETCH_ASSOC);
    check(!empty($idx), 'existe el índice uq_cita_slot_activo');
    check(
        !empty($idx) && (int)$idx[0]['Non_unique'] === 0,
        'el índice es único'
    );

    $fechaC02 = '2035-01-03'; // miércoles
    $horaC02 = '09:00:00';
    limpiarSlot($pdo, $doctor, $fechaC02, $horaC02);

    $primera = insertarCita($pdo, $doctor, $fechaC02, $horaC02, 'Pendiente', $paciente, $servicio);

    $colision = false;
    try {
        insertarCita($pdo, $doctor, $fechaC02, $horaC02, 'Pendiente', $paciente2, $servicio);
    } catch (PDOException $e) {
        $colision = ((int)($e->errorInfo[1] ?? 0) === 1062);
    }
    check($colision, 'dos citas activas en la misma franja producen 1062');

    $pdo->prepare("UPDATE bd.cita SET estado = 'DES' WHERE id_cita = :id")
        ->execute(['id' => $primera]);

    $segunda = null;
    try {
        $segunda = insertarCita($pdo, $doctor, $fechaC02, $horaC02, 'Pendiente', $paciente2, $servicio);
        check($segunda > 0, 'una franja liberada (DES) se puede volver a ocupar');
    } catch (Throwable $e) {
        check(false, 'una franja liberada se puede volver a ocupar', $e->getMessage());
    }

    limpiarSlot($pdo, $doctor, $fechaC02, $horaC02);

    echo "\n=== DEF-C01: borrado de citas ===\n";

    $fechaC01 = '2035-01-04'; // jueves
    $horaC01 = '09:00:00';
    limpiarSlot($pdo, $doctor, $fechaC01, $horaC01);

    $pendiente = insertarCita($pdo, $doctor, $fechaC01, $horaC01, 'Pendiente', $paciente, $servicio);
    $modelo = new ModeloCita();
    $modelo->setIdCita($pendiente);
    $r1 = $modelo->eliminarCitaPublic(1, 'DES');
    check($r1 === ['exito'], 'una cita Pendiente se elimina');
    check(estadoCita($pdo, $pendiente) === 'DES', 'la cita queda en DES');

    $r2 = $modelo->eliminarCitaPublic(1, 'DES');
    check(is_string($r2) && strpos($r2, 'ya fue eliminada') !== false, 'el segundo borrado devuelve error funcional');

    $realizada = insertarCita($pdo, $doctor, $fechaC01, $horaC01, 'Realizadas', $paciente, $servicio);
    $modeloRealizada = new ModeloCita();
    $modeloRealizada->setIdCita($realizada);
    $r3 = $modeloRealizada->eliminarCitaPublic(1, 'DES');
    check(
        is_string($r3) && strpos($r3, 'realizada') !== false,
        'una cita Realizada no se puede eliminar',
        is_string($r3) ? $r3 : print_r($r3, true)
    );
    check(estadoCita($pdo, $realizada) === 'Realizadas', 'la cita Realizada conserva su estado');

    $cancelada = insertarCita($pdo, $doctor, '2035-01-05', '09:00:00', 'DES', $paciente, $servicio);
    $modeloCancelada = new ModeloCita();
    $modeloCancelada->setIdCita($cancelada);
    $r4 = $modeloCancelada->eliminarCitaPublic(1, 'ACT');
    check($r4 === ['exito'], 'una cita cancelada se restablece');
    check(estadoCita($pdo, $cancelada) === 'Pendiente', 'al restablecer vuelve a Pendiente');

    $r5 = $modeloCancelada->eliminarCitaPublic(1, 'ACT');
    check(is_string($r5) && strpos($r5, 'ya está activa') !== false, 'no se puede restablecer dos veces');

    limpiarSlot($pdo, $doctor, $fechaC01, $horaC01);
    limpiarSlot($pdo, $doctor, '2035-01-05', '09:00:00');

    echo "\n=== DEF-C04: dueño y paciente de la reserva ===\n";

    $fechaC04 = '2035-01-02'; // martes
    $horaC04 = '09:00:00';
    limpiarSlot($pdo, $doctor, $fechaC04, $horaC04);

    $reserva = insertarCita($pdo, $doctor, $fechaC04, $horaC04, 'Reservado', $paciente, $servicio, 1);

    $configurar = static function (ModeloCita $m, int $pacienteId) use ($fechaC04, $horaC04, $doctor): void {
        $m->setIdPaciente($pacienteId);
        $m->setIdServicioMedico(100); // categoría con servicio activo
        $m->setFecha($fechaC04);
        $m->setHora($horaC04);
        $m->setHoraSalida('10:00:00');
        $m->setEstado('Pendiente');
        $m->setIdDoctor($doctor);
    };

    $_SESSION['id_usuario'] = 42;
    $modeloB = new ModeloCita();
    $configurar($modeloB, $paciente);
    $rB = $modeloB->guardarCita(42);
    check(is_string($rB), 'otro usuario no puede confirmar la reserva', is_string($rB) ? $rB : print_r($rB, true));
    check(estadoCita($pdo, $reserva) === 'Reservado', 'la reserva sigue Reservado tras el intento ajeno');

    $_SESSION['id_usuario'] = 1;
    $modeloA = new ModeloCita();
    $configurar($modeloA, $paciente);
    $rA = $modeloA->guardarCita(1);
    check(is_array($rA) && ($rA[0] ?? '') === 'exito', 'el dueño confirma su reserva', is_string($rA) ? $rA : print_r($rA, true));
    check(estadoCita($pdo, $reserva) === 'Pendiente', 'la reserva pasa a Pendiente con el dueño');

    limpiarSlot($pdo, $doctor, $fechaC04, $horaC04);

    // Cambio de paciente entre reservar y confirmar.
    $reservaPaciente = insertarCita($pdo, $doctor, $fechaC04, $horaC04, 'Reservado', $paciente2, $servicio, 1);
    $modeloPaciente = new ModeloCita();
    $configurar($modeloPaciente, $paciente);
    $rPaciente = $modeloPaciente->guardarCita(1);
    check(is_string($rPaciente), 'no se confirma una reserva con otro paciente', is_string($rPaciente) ? $rPaciente : print_r($rPaciente, true));
    check(estadoCita($pdo, $reservaPaciente) === 'Reservado', 'la reserva conserva su paciente original');

    limpiarSlot($pdo, $doctor, $fechaC04, $horaC04);
} finally {
    // Limpieza defensiva de las franjas usadas por la prueba.
    foreach ([
        ['2035-01-02', '09:00:00'],
        ['2035-01-03', '09:00:00'],
        ['2035-01-04', '09:00:00'],
        ['2035-01-05', '09:00:00'],
    ] as [$fecha, $hora]) {
        limpiarSlot($pdo, $doctor, $fecha, $hora);
    }
}

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
