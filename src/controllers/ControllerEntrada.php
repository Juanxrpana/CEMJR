<?php

use App\modelos\ModeloEntrada;
use App\modelos\ModeloInsumo;
use App\modelos\ModeloBitacora;
use App\modelos\ModeloSanetizarJSON;




function entrada($parametro)
{
	$modeloEntrada = new ModeloEntrada();
	$sanetizar = new ModeloSanetizarJSON();
	$sanetizar->setHashKeys(['id_insumo', 'id_proveedor']);
	$ayuda = "btnayudaEntrada";
	$vistaActiva = "entradas";
	$insumos = $sanetizar->sanitizeRecursive($modeloEntrada->insumos());
	$proveedores = $sanetizar->sanitizeRecursive($modeloEntrada->selectProveedores());
	require_once './src/vistas/vistaEntrada/vistaEntrada.php';
}

/**
 * Agrega el precio de referencia en Bs. El valor canónico guardado es
 * precio_entrada (USD); los Bs solo se calculan para mostrarlos.
 */
function entradasConPrecioBs(array $entradas): array
{
	$tasa = (float)tasaCambioActual();

	foreach ($entradas as &$entrada) {
		$precioUsd = (float)($entrada['precio_entrada'] ?? 0);
		$entrada['precio_entrada_bs'] = $tasa > 0 ? $precioUsd * $tasa : 0;
	}
	unset($entrada);

	return $entradas;
}

function entradasAjax()
{
	declararCabeceraJson();
	try {
		if (empty($_GET)) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => "Error al realizar la petición :("]);
			exit;
		}

		$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
		$inicio = isset($_GET['start']) ? (int)$_GET['start'] : 0;
		$limite = isset($_GET['length']) ? (int)$_GET['length'] : 10;
		$buscar = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';

		$columnasMapeadas = ['nombre', 'proveedor', 'fechaDeIngreso', 'fechaDeVencimiento', 'cantidad_entrada', 'precio_entrada', 'precio_entrada', 'numero_de_lote'];

		$colIndex = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 0;

		$ordenDir = isset($_GET['order'][0]['dir']) && in_array(strtoupper($_GET['order'][0]['dir']), ['ASC', 'DESC']) ? strtoupper($_GET['order'][0]['dir']) : 'DESC';

		$ordenColumna = isset($columnasMapeadas[$colIndex]) ? $columnasMapeadas[$colIndex] : 'id_entrada';

		if (!preg_match('/^[a-zA-Z_]+$/', $ordenColumna)) {
			$ordenColumna = 'id_entrada';
		}

		$modeloEntrada = new ModeloEntrada();
		$sanetizar = new ModeloSanetizarJSON();
		$sanetizar->setHashKeys(['id_entrada', 'id_entradaDeInsumo', 'id_insumo', 'id_proveedor']);

		$entradas = inventarioExigirArray(
			$modeloEntrada->todasLasEntradas($inicio, $limite, $buscar, $ordenColumna, $ordenDir),
			'No se pudieron cargar las entradas.'
		);
		$entradas = $sanetizar->sanitizeRecursive(entradasConPrecioBs($entradas));

		$totalRegistros = (int)$modeloEntrada->contarTotalEntradas('ACT');
		$totalFiltrados = !empty($buscar) ? (int)$modeloEntrada->contarTotalEntradas('ACT', $buscar) : $totalRegistros;

		//datos que se le envia al js (esto es estandar de datatable)
		$response = [
			"draw" => $draw,
			"recordsTotal" => $totalRegistros,
			"recordsFiltered" => $totalFiltrados,
			"data" => $entradas
		];

		echo json_encode($response);
		exit;
	} catch (\Throwable $e) {
		error_log('Error en entradasAjax: ' . $e->getMessage());
		inventarioResponderError(500, 'No se pudieron cargar las entradas.');
	}
}

function papelera($parametro)
{
	$modeloEntrada = new ModeloEntrada();
	$sanetizar = new ModeloSanetizarJSON();
	$sanetizar->setHashKeys(['id_insumo', 'id_proveedor']);
	$insumos = $sanetizar->sanitizeRecursive($modeloEntrada->insumos());
	$proveedores = $sanetizar->sanitizeRecursive($modeloEntrada->selectProveedores());
	$vistaActiva = "entradasPapelera";
	require_once './src/vistas/vistaEntrada/vistaEntradaDesactiva.php';
}

function entradasPapeleraAjax()
{
	declararCabeceraJson();
	try {
		if (empty($_GET)) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => "Error al realizar la petición :("]);
			exit;
		}

		$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
		$inicio = isset($_GET['start']) ? (int)$_GET['start'] : 0;
		$limite = isset($_GET['length']) ? (int)$_GET['length'] : 10;
		$buscar = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';

		$columnasMapeadas = ['nombre', 'proveedor', 'fechaDeIngreso', 'fechaDeVencimiento', 'cantidad_entrada', 'precio_entrada', 'precio_entrada', 'numero_de_lote'];

		$colIndex = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 0;

		$ordenDir = isset($_GET['order'][0]['dir']) && in_array(strtoupper($_GET['order'][0]['dir']), ['ASC', 'DESC']) ? strtoupper($_GET['order'][0]['dir']) : 'DESC';

		$ordenColumna = isset($columnasMapeadas[$colIndex]) ? $columnasMapeadas[$colIndex] : 'id_entrada';

		if (!preg_match('/^[a-zA-Z_]+$/', $ordenColumna)) {
			$ordenColumna = 'id_entrada';
		}

		$modeloEntrada = new ModeloEntrada();
		$sanetizar = new ModeloSanetizarJSON();
		$sanetizar->setHashKeys(['id_entrada', 'id_entradaDeInsumo', 'id_insumo', 'id_proveedor']);

		$entradas = inventarioExigirArray(
			$modeloEntrada->seleccionarDesactivos($inicio, $limite, $buscar, $ordenColumna, $ordenDir),
			'No se pudieron cargar las entradas de la papelera.'
		);
		$entradas = $sanetizar->sanitizeRecursive(entradasConPrecioBs($entradas));

		$totalRegistros = (int)$modeloEntrada->contarTotalEntradas('DES');
		$totalFiltrados = !empty($buscar) ? (int)$modeloEntrada->contarTotalEntradas('DES', $buscar) : $totalRegistros;

		//datos que se le envia al js (esto es estandar de datatable)
		$response = [
			"draw" => $draw,
			"recordsTotal" => $totalRegistros,
			"recordsFiltered" => $totalFiltrados,
			"data" => $entradas
		];

		echo json_encode($response);
		exit;
	} catch (\Throwable $e) {
		error_log('Error en entradasPapeleraAjax: ' . $e->getMessage());
		inventarioResponderError(500, 'No se pudieron cargar las entradas de la papelera.');
	}
}

function proveedoresEditar()
{
	declararCabeceraJson();
	try {
		$modeloEntrada = new ModeloEntrada();
		$sanetizar = new ModeloSanetizarJSON();
		$sanetizar->setHashKeys(['id_proveedor']);
		$respuesta = inventarioExigirArray(
			$modeloEntrada->selectProveedores(),
			'No se pudieron cargar los proveedores.'
		);
		echo json_encode($sanetizar->sanitizeRecursive($respuesta));
	} catch (\Throwable $e) {
		error_log('Error en proveedoresEditar: ' . $e->getMessage());
		inventarioResponderError(500, 'No se pudieron cargar los proveedores.');
	}
}



function guardar()
{
	declararCabeceraJson();
	if (empty($_POST)) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => "Error  al realizar la peticion :("]);
		exit;
	}
	try {
		// $headers = getallheaders();
		$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;

		if (empty($_SESSION['csrf_token']) || empty($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
			http_response_code(403);
			echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
			exit;
		}

		$idUsuario = $_SESSION['id_usuario'];

		$modeloEntrada = new ModeloEntrada();
		$modeloBitacora = new ModeloBitacora();

		// Validación explícita: un campo ausente provocaba warnings de PHP y
		// TypeError no capturados (HTTP 500).
		$requeridos = ['id_insumo', 'lote', 'proveedor', 'fechaDeVencimiento', 'cantidad', 'precioD'];
		foreach ($requeridos as $campo) {
			if (!isset($_POST[$campo]) || $_POST[$campo] === '') {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => 'Faltan datos obligatorios de la entrada.']);
				exit;
			}
		}
		if (!esHashIdValido((string)$_POST['id_insumo']) || !esHashIdValido((string)$_POST['proveedor'])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido o manipulado.']);
			exit;
		}

		// Acepta "10.00" (punto decimal del JS) y "1.160,00" (formato local).
		$precio = parsearPrecio($_POST['precioD'] ?? '');

		$modeloEntrada->setIdInsumo(unhashId($_POST["id_insumo"]));
		$modeloEntrada->setLote($_POST["lote"]);
		$modeloEntrada->setIdProveedor(unhashId($_POST["proveedor"]));
		$modeloEntrada->setFechaDeIngreso(date("Y-m-d"));
		$modeloEntrada->setFechaDeVencimiento($_POST["fechaDeVencimiento"]);
		$modeloEntrada->setCantidadDisponible($_POST["cantidad"]);
		$modeloEntrada->setPrecio($precio);

		$insercion = $modeloEntrada->guardarEntrada($idUsuario);

		if (is_array($insercion) && $insercion[0] === "exito") {
			$modeloBitacora->setActividad("Ha insertado una entrada");
			$modeloBitacora->setTabla("entrada");
			$modeloBitacora->setId_usuario($idUsuario);
			$modeloBitacora->insertarBitacora();
			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $insercion]);
		} else {
			if (is_string($insercion)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $insercion]);
			} else {
				http_response_code(409);
				error_log("Error en guardar: " . print_r($insercion, true));
				echo json_encode(['ok' => false, 'error' => 'Error al guardar la entrada.']);
				exit;
			}
			exit;
		}

	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log("Error inesperado en guardar entrada: " . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'Error al guardar la entrada.']);
		exit;
	}
}

function eliminar()
{
	declararCabeceraJson();
	try {
		// $headers = getallheaders();
		$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;

		if (empty($_SESSION['csrf_token']) || empty($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
			http_response_code(403);
			echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
			exit;
		}
		$idUsuario = $_SESSION['id_usuario'];

		$modeloEntrada = new ModeloEntrada();
		$modeloBitacora = new ModeloBitacora();

		$input = json_decode(file_get_contents("php://input"), true);
		$id = is_array($input) ? ($input["id"] ?? null) : null;

		if (empty($id) || !esHashIdValido((string)$id)) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido o manipulado.']);
			exit;
		}

		$estado = empty($input["estado"]) ? 'DES' : 'ACT';
		$text = empty($input["estado"]) ? 'eliminado' : 'restablecido';
		$text_error = empty($input["estado"]) ? 'eliminar' : 'restablecer';

		$modeloEntrada->setIdEntrada(unhashId($id));
		$elimincion = $modeloEntrada->eliminarEntrada($idUsuario,$estado);

		if (is_array($elimincion) && $elimincion[0] === "exito") {
			$modeloBitacora->setActividad("Ha {$text} una entrada");
			$modeloBitacora->setTabla("entrada");
			$modeloBitacora->setId_usuario($idUsuario);
			$modeloBitacora->insertarBitacora();
			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
		} else {
			http_response_code(409);
			error_log("Error en eliminar: " . (is_string($elimincion) ? $elimincion : print_r($elimincion, true)));
			echo json_encode(['ok' => false, 'error' => "Error en {$text_error} le entrada."]);
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log("Error inesperado en eliminar entrada: " . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'Error al eliminar la entrada.']);
		exit;
	}
}

function editar()
{
	declararCabeceraJson();
	if (empty($_POST)) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => "Error  al realizar la peticion :("]);
		exit;
	}
	try {
		// $headers = getallheaders();
		$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;

		if (empty($_SESSION['csrf_token']) || empty($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
			http_response_code(403);
			echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
			exit;
		}
		$idUsuario = $_SESSION['id_usuario'];

		$modeloEntrada = new ModeloEntrada();
		$modeloBitacora = new ModeloBitacora();

		$requeridos = ['id_entrada', 'lote', 'proveedor', 'fechaDeVencimiento', 'precioD'];
		foreach ($requeridos as $campo) {
			if (!isset($_POST[$campo]) || $_POST[$campo] === '') {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => 'Faltan datos obligatorios de la entrada.']);
				exit;
			}
		}
		if (!esHashIdValido((string)$_POST['id_entrada']) || !esHashIdValido((string)$_POST['proveedor'])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido o manipulado.']);
			exit;
		}

		// Acepta "10.00" (punto decimal del JS) y "1.160,00" (formato local).
		$precio = parsearPrecio($_POST['precioD'] ?? '');

		// La cantidad de un lote es histórica y no se edita: solo se corrigen
		// vencimiento, lote, proveedor y (si no hay movimientos) el precio.
		$modeloEntrada->setLote($_POST["lote"]);
		$modeloEntrada->setIdProveedor(unhashId($_POST["proveedor"]));
		$modeloEntrada->setIdEntrada(unhashId($_POST["id_entrada"]));
		// esEdicion = true: corregir una entrada antigua (vencida) es válido.
		$modeloEntrada->setFechaDeVencimiento($_POST["fechaDeVencimiento"], true);
		$modeloEntrada->setPrecio($precio);

		$edicion = $modeloEntrada->updateEntrda($idUsuario);

		if (is_array($edicion) && $edicion[0] === "exito") {
			$modeloBitacora->setActividad("Ha modificado una entrada");
			$modeloBitacora->setTabla("entrada");
			$modeloBitacora->setId_usuario($idUsuario);
			$modeloBitacora->insertarBitacora();
			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $edicion]);
		} else {
			if (is_string($edicion)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $edicion]);
			} else {
				http_response_code(409);
				error_log("Error en editar: " . print_r($edicion, true));
				echo json_encode(['ok' => false, 'error' => 'Error al editar la entrada.']);
				exit;
			}
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log("Error inesperado en editar entrada: " . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'Error al editar la entrada.']);
		exit;
	}
}

function entradaInsumo()
{
	declararCabeceraJson();
	try {
		if (!isset($_GET['id_insumo']) || !esHashIdValido((string)$_GET['id_insumo'])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido.']);
			exit;
		}

		$modeloEntrada = new ModeloEntrada();
		$modeloInsumo = new ModeloInsumo();
		$sanetizar = new ModeloSanetizarJSON();

		$modeloInsumo->setIdInsumo(unhashId($_GET['id_insumo']));
		$sanetizar->setHashKeys(['id_entrada', 'id_entradaDeInsumo', 'id_insumo', 'id_proveedor']);
		$respuesta = inventarioExigirArray(
			$modeloEntrada->insumosEntrada(),
			'No se pudieron cargar las entradas del insumo.'
		);
		echo json_encode($sanetizar->sanitizeRecursive($respuesta));
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log('Error en entradaInsumo: ' . $e->getMessage());
		inventarioResponderError(500, 'No se pudieron cargar las entradas del insumo.');
	}
}