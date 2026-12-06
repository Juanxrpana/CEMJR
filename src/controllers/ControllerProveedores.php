<?php

use App\modelos\ModeloProveedores;
use App\modelos\ModeloBitacora;
use App\modelos\ModeloPermisos;
use App\modelos\ModeloSanetizarJSON;

/** Responde un error JSON uniforme para los endpoints de proveedores. */
function proveedoresResponderError(int $codigo, string $mensaje): void
{
	inventarioResponderError($codigo, $mensaje);
}

function proveedores($parametro)
{
	$ayuda = "btnayudaProveedor";
	$vistaActiva = "proveedores";
	require_once './src/vistas/vistaProveedores/vistaProveedores.php';
}

function proveedoresAjax()
{
	declararCabeceraJson();
	if (empty($_GET)) {
		proveedoresResponderError(409, 'Error al realizar la petición :(');
	}

	try {
		$params = parametrosDataTables();
		$draw = $params['draw'];
		$inicio = $params['inicio'];
		$limite = $params['limite'];
		$buscar = $params['buscar'];
		$colIndex = $params['colIndex'];
		$ordenDir = $params['ordenDir'];

		$columnasMapeadas = ['nombre', 'rif', 'telefono', 'correo', 'direccion'];
		$ordenColumna = $columnasMapeadas[$colIndex] ?? 'id_proveedor';

		$modeloProveedores = new ModeloProveedores();
		$sanitizador = new ModeloSanetizarJSON();
		$sanitizador->setHashKeys(['id_proveedor']);
		$consulta = inventarioExigirArray(
			$modeloProveedores->consultar($inicio, $limite, $buscar, $ordenColumna, $ordenDir),
			'No se pudieron cargar los proveedores.'
		);
		$proveedores = $sanitizador->sanitizeRecursive($consulta);

		$totalRegistros = (int)$modeloProveedores->contarTotalProveedores('ACT');
		$totalFiltrados = $buscar !== '' ? (int)$modeloProveedores->contarTotalProveedores('ACT', $buscar) : $totalRegistros;

		echo json_encode([
			'draw' => $draw,
			'recordsTotal' => $totalRegistros,
			'recordsFiltered' => $totalFiltrados,
			'data' => is_array($proveedores) ? $proveedores : [],
		]);
	} catch (\Throwable $e) {
		error_log('Error en proveedoresAjax: ' . $e->getMessage());
		proveedoresResponderError(500, 'No se pudieron cargar los proveedores.');
	}
	exit;
}

function papelera($parametro)
{
	$vistaActiva = "proveedoresPapelera";
	require_once './src/vistas/vistaProveedores/vistaProveedoresPapelera.php';
}

function proveedoresPapeleraAjax()
{
	declararCabeceraJson();
	if (empty($_GET)) {
		proveedoresResponderError(409, 'Error al realizar la petición :(');
	}

	try {
		$params = parametrosDataTables();
		$draw = $params['draw'];
		$inicio = $params['inicio'];
		$limite = $params['limite'];
		$buscar = $params['buscar'];
		$colIndex = $params['colIndex'];
		$ordenDir = $params['ordenDir'];

		$columnasMapeadas = ['nombre', 'rif', 'telefono', 'correo', 'direccion'];
		$ordenColumna = $columnasMapeadas[$colIndex] ?? 'id_proveedor';

		$modeloProveedores = new ModeloProveedores();
		$sanitizador = new ModeloSanetizarJSON();
		$sanitizador->setHashKeys(['id_proveedor']);
		$consulta = inventarioExigirArray(
			$modeloProveedores->papeleraConsultar($inicio, $limite, $buscar, $ordenColumna, $ordenDir),
			'No se pudo cargar la papelera de proveedores.'
		);
		$proveedores = $sanitizador->sanitizeRecursive($consulta);

		$totalRegistros = (int)$modeloProveedores->contarTotalProveedores('DES');
		$totalFiltrados = $buscar !== '' ? (int)$modeloProveedores->contarTotalProveedores('DES', $buscar) : $totalRegistros;

		echo json_encode([
			'draw' => $draw,
			'recordsTotal' => $totalRegistros,
			'recordsFiltered' => $totalFiltrados,
			'data' => is_array($proveedores) ? $proveedores : [],
		]);
	} catch (\Throwable $e) {
		error_log('Error en proveedoresPapeleraAjax: ' . $e->getMessage());
		proveedoresResponderError(500, 'No se pudo cargar la papelera de proveedores.');
	}
	exit;
}

function insertar()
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

		$modeloProveedores = new ModeloProveedores();
		$modeloBitacora = new ModeloBitacora();

		$modeloProveedores->setNombre($_POST["nombre"]);
		$modeloProveedores->setRif($_POST["rif"]);
		$modeloProveedores->setTelefono($_POST["telefono"]);
		$modeloProveedores->setEmail($_POST["correo"]);
		$modeloProveedores->setDireccion($_POST["direccion"]);

		$insercion = $modeloProveedores->guardarEntrada($idUsuario);

		if (is_array($insercion) && $insercion[0] === "exito") {
			$modeloBitacora->setActividad("Ha insertado un proveedor");
			$modeloBitacora->setTabla("proveedor");
			$modeloBitacora->setId_usuario($idUsuario);

			$modeloBitacora->insertarBitacora();

			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $insercion[1]]);
		} else {
			if (is_string($insercion)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $insercion]);
			} else {
				http_response_code(409);
				error_log("Error en insertar: " . print_r($insercion, true));
				echo json_encode(['ok' => false, 'error' => 'Error al guardar el proveedor.']);
				exit;
			}
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log('Error inesperado en proveedores: ' . $e->getMessage());
		proveedoresResponderError(500, 'No se pudo procesar la solicitud.');
	}
}

// eliminación logica
function update()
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

		$modeloProveedores = new ModeloProveedores();
		$modeloBitacora = new ModeloBitacora();

		$input = json_decode(file_get_contents("php://input"), true);
		$id = $input["id"] ?? null;

		$estado = empty($input["estado"]) ? 'DES' : 'ACT';
		$text = empty($input["estado"]) ? 'eliminado' : 'restablecido';
		$text_error = empty($input["estado"]) ? 'eliminar' : 'restablecer';

		$modeloProveedores->setIdProveedor(unhashId($id));
		$eliminacion = $modeloProveedores->deleteEntrada($idUsuario,$estado);

		if (is_array($eliminacion) && $eliminacion[0] === "exito") {
			$modeloBitacora->setId_usuario($idUsuario);
			$modeloBitacora->setTabla("proveedor");
			$modeloBitacora->setActividad("Ha {$text} un proveedor");
			$modeloBitacora->insertarBitacora();

			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
		} else {
			if (is_string($eliminacion)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $eliminacion]);
			} else {
				http_response_code(409);
				error_log("Error en update: " . print_r($eliminacion, true));
				echo json_encode(['ok' => false, 'error' => 'Error al '.$text_error.' el proveedor.']);
				exit;
			}
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log('Error inesperado en proveedores: ' . $e->getMessage());
		proveedoresResponderError(500, 'No se pudo procesar la solicitud.');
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

		$modeloProveedores = new ModeloProveedores();
		$modeloBitacora = new ModeloBitacora();

		$modeloProveedores->setIdProveedor(unhashId($_POST["id_proveedor"]));
		$modeloProveedores->setNombre($_POST["nombre"]);
		$modeloProveedores->setRif($_POST["rif"]);
		$modeloProveedores->setTelefono($_POST["telefono"]);
		$modeloProveedores->setEmail($_POST["correo"]);
		$modeloProveedores->setDireccion($_POST["direccion"]);
		$modeloProveedores->setRifRegistrado($_POST["id_rif_oculto"]);

		$editado = $modeloProveedores->editarEntrada($idUsuario);


		if (is_array($editado) && $editado[0] === "exito") {
			$modeloBitacora->setId_usuario($idUsuario);
			$modeloBitacora->setTabla("proveedor");
			$modeloBitacora->setActividad("Ha modificado un proveedor");
			$modeloBitacora->insertarBitacora();

			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
		} else {
			if (is_string($editado)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $editado]);
			} else {
				http_response_code(409);
				error_log("Error en editar: " . print_r($editado, true));
				echo json_encode(['ok' => false, 'error' => 'Error al editar el proveedor.']);
				exit;
			}
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log('Error inesperado en proveedores: ' . $e->getMessage());
		proveedoresResponderError(500, 'No se pudo procesar la solicitud.');
	}
}