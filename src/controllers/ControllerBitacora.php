<?php

use App\modelos\ModeloBitacora;
use App\modelos\ModeloPermisos;
use App\modelos\ModeloInicio;
use App\modelos\ModeloSanetizarJSON;


/**
 * Comprueba desde el servidor si el rol de la sesión puede consultar la
 * bitácora general. ControllerBitacora está exceptuado del router, por lo que
 * esta validación no puede delegarse solo a la vista.
 */
function bitacoraPuedeVerGeneral(): bool
{
    if (empty($_SESSION['id_rol'])) {
        return false;
    }

    // Los roles administrativos conservan acceso aunque el módulo no esté
    // sembrado en una instalación concreta (el esquema base no siempre trae
    // "Bitacora"). El resto se valida contra permisos_de_rol.
    if (in_array((string)$_SESSION['id_rol'], ['1', '10'], true)) {
        return true;
    }

    $modelo = new ModeloPermisos();
    $modelo->setIdRol((string)$_SESSION['id_rol']);
    $modelo->setPermiso('consultar');
    $modelo->setModulo('Bitacora');

    $idModulo = $modelo->returnIdModule();
    if (!$idModulo) {
        return false;
    }

    $modelo->setIdModulo($idModulo);
    return (bool)$modelo->gestionarPermisos();
}


function bitacoraUsuario($parametro)
{
	$ayuda = "btnayudaBitacora";
	$vistaActiva = 'bitacoraUsuario';
	$modeloInicio = new ModeloInicio(true);
	$modeloBitacora = new ModeloBitacora(false);

	$modeloInicio->setIdPersonal($_SESSION['id_personal']);
	$cargo = $modeloInicio->comprobarCargo();
	$puedeVerBitacoraGeneral = bitacoraPuedeVerGeneral();
	require_once __DIR__ . "/../../src/vistas/vistaBitacora/bitacora.php";
}

function bitacora($parametro)
{
	if (!bitacoraPuedeVerGeneral()) {
		header('location: /Bitacora/bitacoraUsuario');
		exit;
	}

	$ayuda = "btnayudaBitacora";
	$vistaActiva = 'bitacoraAdmin';
	$modeloInicio = new ModeloInicio(true);
	$modeloBitacora = new ModeloBitacora(false);

	$modeloInicio->setIdPersonal($_SESSION['id_personal']);
	$cargo = $modeloInicio->comprobarCargo();
	$puedeVerBitacoraGeneral = true;
	require_once __DIR__ . "/../../src/vistas/vistaBitacora/bitacora.php";
}

function permisos($id_rol, $permiso, $modulo)
{
	$permisos = new ModeloPermisos();

	return $permisos->gestionarPermisos($id_rol, $permiso, $modulo);
}

function bitacoraAjaxUser()
{
	if (empty($_SESSION['id_usuario'])) {
		http_response_code(401);
		echo json_encode(['ok' => false, 'error' => 'Sesión no válida.']);
		exit;
	}
	if (empty($_GET)) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => "Error al realizar la petición :("]);
		exit;
	}

	$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
	$inicio = isset($_GET['start']) ? (int)$_GET['start'] : 0;
	$limite = isset($_GET['length']) ? (int)$_GET['length'] : 10;
	$buscar = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';


	//mapeada en el mismo orden que la tabla (para ordenar datatable)
	$columnasMapeadas = ['nombre', 'usuario', 'tabla', 'actividad', 'fecha_hora', 'fecha_hora'];

	$colIndex = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 0;

	$ordenDir = isset($_GET['order'][0]['dir']) && in_array(strtoupper($_GET['order'][0]['dir']), ['ASC', 'DESC']) ? strtoupper($_GET['order'][0]['dir']) : 'DESC';

	$ordenColumna = isset($columnasMapeadas[$colIndex]) ? $columnasMapeadas[$colIndex] : 'fecha_hora';
	if (!preg_match('/^[a-zA-Z_]+$/', $ordenColumna)) {
		$ordenColumna = 'fecha_hora';
	}

	$modeloBitacora = new ModeloBitacora(false);
	$modeloInicio = new ModeloInicio();
	$sanitizador = new ModeloSanetizarJSON();

	$sanitizador->setHashKeys(['id_bitacora']);
	$bitacoras = $modeloBitacora->consultarBitacora($_SESSION['id_usuario'], $inicio, $limite, $buscar, $ordenColumna, $ordenDir);

	$bitacora_sanetizada = $sanitizador->sanitizeRecursive($bitacoras);

	$totalRegistros = $modeloBitacora->contarTotalBitacora($_SESSION['id_usuario']);
	$totalFiltrados = !empty($buscar) ? $modeloBitacora->contarTotalBitacora($_SESSION['id_usuario'], $buscar) : $totalRegistros;

	//datos que se le envia al js (esto es estandar de datatable)
	$response = [
		"draw" => $draw,
		"recordsTotal" => $totalRegistros,
		"recordsFiltered" => $totalFiltrados,
		"data" => is_array($bitacora_sanetizada) ? $bitacora_sanetizada : [],
	];

	echo json_encode($response);
	exit;
}

function bitacoraAjaxAdmin()
{
	if (!bitacoraPuedeVerGeneral()) {
		http_response_code(403);
		echo json_encode(['ok' => false, 'error' => 'No tiene permiso para consultar la bitácora general.']);
		exit;
	}
	if (empty($_GET)) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => "Error al realizar la petición :("]);
		exit;
	}

	$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
	$inicio = isset($_GET['start']) ? (int)$_GET['start'] : 0;
	$limite = isset($_GET['length']) ? (int)$_GET['length'] : 10;
	$buscar = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';


	//mapeada en el mismo orden que la tabla (para ordenar datatable)
	$columnasMapeadas = ['nombre', 'usuario', 'tabla', 'actividad', 'fecha_hora', 'fecha_hora'];

	$colIndex = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 0;

	$ordenDir = isset($_GET['order'][0]['dir']) && in_array(strtoupper($_GET['order'][0]['dir']), ['ASC', 'DESC']) ? strtoupper($_GET['order'][0]['dir']) : 'DESC';

	$ordenColumna = isset($columnasMapeadas[$colIndex]) ? $columnasMapeadas[$colIndex] : 'fecha_hora';

	if (!preg_match('/^[a-zA-Z_]+$/', $ordenColumna)) {
		$ordenColumna = 'fecha_hora';
	}


	$modeloBitacora = new ModeloBitacora(false);
	$sanitizador = new ModeloSanetizarJSON();

	$sanitizador->setHashKeys(['id_bitacora']);

	$bitacoras = $modeloBitacora->consultarBitacora(0,$inicio, $limite, $buscar, $ordenColumna, $ordenDir);

	$bitacora_sanetizada = $sanitizador->sanitizeRecursive($bitacoras);

	$totalRegistros = $modeloBitacora->contarTotalBitacora(0);
	$totalFiltrados = !empty($buscar) ? $modeloBitacora->contarTotalBitacora(0,$buscar) : $totalRegistros;

	//datos que se le envia al js (esto es estandar de datatable)
	$response = [
		"draw" => $draw,
		"recordsTotal" => $totalRegistros,
		"recordsFiltered" => $totalFiltrados,
		"data" => is_array($bitacora_sanetizada) ? $bitacora_sanetizada : [],
	];

	echo json_encode($response);
	exit;
}
