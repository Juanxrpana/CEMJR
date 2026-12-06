<?php

use Hashids\Hashids;
//hashids
$hashids = new Hashids('CEM_JEHOVA_RAFA_SALT_2026', 10);


function hashId(int $id)
{
    global $hashids;
    return $hashids->encode($id);
}

function unhashId(string $hash)
{
    global $hashids;
    $decoded = $hashids->decode($hash);
    //  si es invalido o manipulado el hash, lanza una excepción
    if (!isset($decoded[0])) {
        throw new \InvalidArgumentException('Identificador inválido o manipulado.');
    }

    return $decoded[0];
}


//indica si un valor es un identificador generado por hashId().
function esHashIdValido(string $hash): bool
{
    global $hashids;

    if ($hash === '') {
        return false;
    }

    return !empty($hashids->decode($hash));
}


//valida que un ID real sea numérico y mayor a 0

function validarIdReal(int $id)
{
    return is_numeric($id) && (int)$id > 0;
}


//Número de factura legible para el usuario Ejemplo: id 213 -> "FAC-000213".
function numeroFacturaLegible(int $id): string
{
    return 'FAC-' . str_pad((string)max(0, $id), 6, '0', STR_PAD_LEFT);
}


//convierte el texto de un precio a float.
function parsearPrecio($valor): float
{
    $limpio = preg_replace('/[^0-9,.\-]/', '', trim((string)$valor));

    if ($limpio === '') {
        return 0.0;
    }

    $ultimaComa = strrpos($limpio, ',');
    $ultimoPunto = strrpos($limpio, '.');

    if ($ultimaComa !== false && $ultimoPunto !== false) {
        if ($ultimaComa > $ultimoPunto) {
            // 1.160,00 -> separador de miles el punto, decimal la coma
            $limpio = str_replace(',', '.', str_replace('.', '', $limpio));
        } else {
            // 1,160.00 -> separador de miles la coma, decimal el punto
            $limpio = str_replace(',', '', $limpio);
        }
    } elseif ($ultimaComa !== false) {
        $decimales = strlen($limpio) - $ultimaComa - 1;
        // Con 1 o 2 dígitos se asume decimal; con más, separador de miles.
        $limpio = ($decimales > 0 && $decimales <= 2)
            ? str_replace(',', '.', $limpio)
            : str_replace(',', '', $limpio);
    } elseif ($ultimoPunto !== false) {
        $decimales = strlen($limpio) - $ultimoPunto - 1;
        $cantidadPuntos = substr_count($limpio, '.');
        // "1.234.567" o "10.000" son separadores de miles.
        if ($cantidadPuntos > 1 || $decimales > 2) {
            $limpio = str_replace('.', '', $limpio);
        }
    }

    return (float)$limpio;
}

/**
 * Normaliza los parámetros de DataTables sin confiar en que sean escalares.
 * Evita TypeError/500 cuando llegan arreglos en draw, start, length, search
 * u order (por ejemplo ?order[0][dir][]=ASC).
 */
function parametrosDataTables(int $limiteMaximo = 100): array
{
    $drawRaw   = $_GET['draw'] ?? 1;
    $inicioRaw = $_GET['start'] ?? 0;
    $limiteRaw = $_GET['length'] ?? 10;

    $draw   = is_scalar($drawRaw) ? (int)$drawRaw : 1;
    $inicio = is_scalar($inicioRaw) ? max(0, (int)$inicioRaw) : 0;
    $limite = is_scalar($limiteRaw) ? (int)$limiteRaw : 10;
    $limite = max(1, min($limiteMaximo, $limite));

    $search = $_GET['search'] ?? null;
    $buscar = is_array($search) && isset($search['value']) && is_scalar($search['value'])
        ? (string)$search['value']
        : '';

    $order  = $_GET['order'] ?? null;
    $order0 = is_array($order) && isset($order[0]) && is_array($order[0]) ? $order[0] : [];

    $colIndexRaw = $order0['column'] ?? 0;
    $colIndex    = is_scalar($colIndexRaw) ? (int)$colIndexRaw : 0;

    $dirRaw   = $order0['dir'] ?? '';
    $ordenDir = is_string($dirRaw) && in_array(strtoupper($dirRaw), ['ASC', 'DESC'], true)
        ? strtoupper($dirRaw)
        : 'DESC';

    return compact('draw', 'inicio', 'limite', 'buscar', 'colIndex', 'ordenDir');
}

/**
 * Declara la cabecera JSON para endpoints que responden con json_encode().
 * No envía cuerpo ni termina la petición.
 */
function declararCabeceraJson(): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
}
