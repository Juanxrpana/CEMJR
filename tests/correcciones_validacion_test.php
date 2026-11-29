<?php

declare(strict_types=1);

$raiz = dirname(__DIR__) . '/';
$_ENV += [
    'DB_HOST' => 'localhost',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DB_NAME' => 'bd',
    'DB_NAME_SEGURITY' => 'segurity',
    'PASSWORD_RESP' => 'test',
];
require_once $raiz . 'src/modelos/Db.php';
require_once $raiz . 'src/modelos/ModelBase.php';
require_once $raiz . 'src/modelos/ModeloFactura.php';
require_once $raiz . 'src/modelos/ModeloHospitalizacion.php';
require_once $raiz . 'src/modelos/ModeloPacientes.php';

use App\modelos\ModeloFactura;
use App\modelos\ModeloHospitalizacion;
use App\modelos\ModeloPacientes;

function modeloSinConstructor(string $clase)
{
    return (new ReflectionClass($clase))->newInstanceWithoutConstructor();
}

function validarAceptado(callable $accion, string $caso): void
{
    try {
        $accion();
        echo "  ok: $caso\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "  FALLO: $caso: {$e->getMessage()}\n");
        exit(1);
    }
}

function validarRechazado(callable $accion, string $caso): void
{
    try {
        $accion();
        fwrite(STDERR, "  FALLO: $caso fue aceptado\n");
        exit(1);
    } catch (InvalidArgumentException $e) {
        echo "  ok: $caso\n";
    }
}

$paciente = modeloSinConstructor(ModeloPacientes::class);
validarAceptado(fn() => $paciente->setTelefono('04123454327'), 'prefijo móvil aprobado');
validarRechazado(fn() => $paciente->setTelefono('02121234567'), 'prefijo 0212 rechazado');
validarRechazado(fn() => $paciente->setTelefono('02411234567'), 'teléfono fijo rechazado');

$factura = modeloSinConstructor(ModeloFactura::class);
validarAceptado(fn() => $factura->setCedula('123456'), 'cédula válida de seis dígitos');
validarRechazado(fn() => $factura->setCedula('123456789'), 'cédula de nueve dígitos rechazada');
validarAceptado(fn() => $factura->setTotal('1'), 'total entero de una unidad');
validarAceptado(fn() => $factura->setTotal('1.00'), 'total decimal de una unidad');
validarRechazado(fn() => $factura->setTotal('1.001'), 'total con más de dos decimales');

$hospitalizacion = modeloSinConstructor(ModeloHospitalizacion::class);
validarAceptado(fn() => $hospitalizacion->setMonto('10.25'), 'monto de hospitalización conserva centavos');
validarAceptado(fn() => $hospitalizacion->setTotal('0.50'), 'total de hospitalización acepta importe menor a uno');
validarRechazado(fn() => $hospitalizacion->setTotal('10.251'), 'total de hospitalización limita precisión a dos decimales');
validarAceptado(fn() => $hospitalizacion->setTarifaHora('33.333333'), 'tarifa horaria decimal');

echo "Validaciones de correcciones completadas.\n";
