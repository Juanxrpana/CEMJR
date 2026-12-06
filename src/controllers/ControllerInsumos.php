<?php

use App\modelos\ModeloInsumo;
use App\modelos\ModeloBitacora;
use App\modelos\ModeloSanetizarJSON;

/** Responde un error JSON uniforme para los endpoints de inventario. */
function insumosResponderError(int $codigo, string $mensaje): void
{
	inventarioResponderError($codigo, $mensaje);
}

function insumos($parametro)
{
	$idUsuario = $_SESSION['id_usuario'];
	$modeloInsumo = new ModeloInsumo();
	$sanetizar = new ModeloSanetizarJSON();
	$sanetizar->setHashKeys(['id_proveedor', 'id_insumo']);
	$ayuda = "btnayudaInsumo";
	$vistaActiva = "insumos";

	$proveedores = $sanetizar->sanitizeRecursive($modeloInsumo->selectProveedores());
	$insumos = $sanetizar->sanitizeRecursive($modeloInsumo->insumos());
	if ($insumos) {
		$modeloInsumo->vencerInsumos($idUsuario);
		//$modeloInsumo->insumoProximos();
	}
	require_once './src/vistas/vistaInsumos/vistaInsumos.php';
}

function insumosAjax()
{
	declararCabeceraJson();
	try {
		$modeloInsumo = new ModeloInsumo();
		$sanetizar = new ModeloSanetizarJSON();
		$sanetizar->setHashKeys(['id_insumo']);
		echo json_encode($sanetizar->sanitizeRecursive($modeloInsumo->insumos()));
	} catch (\Throwable $e) {
		error_log('Error en insumosAjax: ' . $e->getMessage());
		insumosResponderError(500, 'No se pudieron cargar los insumos.');
	}
}


function InsumosVencidos($parametro)
{
	$modeloInsumo = new ModeloInsumo();
	$sanetizar = new ModeloSanetizarJSON();
	$sanetizar->setHashKeys(['id_insumo']);

	$ayuda = "btnayudaVencido";
	$vistaActiva = "vencidos";
	$insumos = $sanetizar->sanitizeRecursive($modeloInsumo->insumos());
	require_once './src/vistas/vistaInsumos/vistaInsumosVencidos.php';
}

function vencidos()
{
	declararCabeceraJson();
	if (empty($_GET)) {
		insumosResponderError(409, 'Error al realizar la petición :(');
	}

	try {
		$params = parametrosDataTables();
		$draw = $params['draw'];
		$inicio = $params['inicio'];
		$limite = $params['limite'];
		$buscar = $params['buscar'];
		$colIndex = $params['colIndex'];
		$ordenDir = $params['ordenDir'];

		$columnasMapeadas = ['nombre', 'proveedor', 'fechaDeIngreso', 'fechaDeVencimiento', 'cantidad_entrada', 'precio_entrada', 'precio_entrada', 'numero_de_lote'];
		$ordenColumna = $columnasMapeadas[$colIndex] ?? 'id_entrada';

		$modeloInsumo = new ModeloInsumo();
		$sanetizar = new ModeloSanetizarJSON();
		$sanetizar->setHashKeys(['id_insumo', 'id_insumo_e', 'id_entradaDeInsumo', 'id_entrada', 'id_proveedor']);

		$vencidos = $modeloInsumo->InsumosVencidos($inicio, $limite, $buscar, $ordenColumna, $ordenDir);
		$tasa = (float)tasaCambioActual();
		foreach ($vencidos as &$vencido) {
			$precioUsd = (float)($vencido['precio_entrada'] ?? 0);
			$vencido['precio_entrada_bs'] = $tasa > 0 ? $precioUsd * $tasa : 0;
		}
		unset($vencido);
		$vencidos = $sanetizar->sanitizeRecursive($vencidos);

		$totalRegistros = $modeloInsumo->contarTotalInsumosVencidos();
		$totalFiltrados = $buscar !== '' ? $modeloInsumo->contarTotalInsumosVencidos($buscar) : $totalRegistros;

		echo json_encode([
			'draw' => $draw,
			'recordsTotal' => $totalRegistros,
			'recordsFiltered' => $totalFiltrados,
			'data' => is_array($vencidos) ? $vencidos : [],
		]);
	} catch (\Throwable $e) {
		error_log('Error en vencidos: ' . $e->getMessage());
		insumosResponderError(500, 'No se pudieron cargar los insumos vencidos.');
	}
	exit;
}

function retornarLasEntradas()
{
	declararCabeceraJson();
	try {
		$modeloInsumo = new ModeloInsumo();
		$sanetizar = new ModeloSanetizarJSON();
		$sanetizar->setHashKeys(['id_entrada', 'id_entradaDeInsumo', 'id_insumo_e', 'id_proveedor']);
		$data = inventarioExigirArray(
			$modeloInsumo->todasLasEntradas(),
			'No se pudieron cargar las entradas.'
		);
		echo json_encode($sanetizar->sanitizeRecursive($data));
	} catch (\Throwable $e) {
		error_log('Error en retornarLasEntradas: ' . $e->getMessage());
		insumosResponderError(500, 'No se pudieron cargar las entradas.');
	}
}

function info($datos)
{
	declararCabeceraJson();
	try {
		if (!isset($datos[0]) || !esHashIdValido((string)$datos[0])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido.']);
			exit;
		}

		$modeloInsumo = new ModeloInsumo();
		$sanetizar = new ModeloSanetizarJSON();

		$id_insumo = unhashId($datos[0]);
		$modeloInsumo->setIdInsumo($id_insumo);
		$sanetizar->setHashKeys(['id_insumo']);

		$datosDeInsumo = inventarioExigirArray(
			$modeloInsumo->insumosInfo(),
			'No se pudo cargar la información del insumo.'
		);
		$datosDeVencimiento = inventarioExigirArray(
			$modeloInsumo->retornarFechaDeVencimiento(),
			'No se pudo cargar el vencimiento del insumo.'
		);

		$informacion = array(
			'insumo' => $sanetizar->sanitizeRecursive($datosDeInsumo),
			'vencimiento' => $sanetizar->sanitizeRecursive($datosDeVencimiento),
			// Se resuelve aquí (no con $_SESSION) para que la primera carga ya traiga
			// el valor del día: la sesión la llenaba el navegador después.
			'dolar' => tasaCambioActual()
		);
		echo json_encode($informacion);
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log('Error en info de insumo: ' . $e->getMessage());
		insumosResponderError(500, 'No se pudo cargar la información del insumo.');
	}
}

function mostrarBusquedaInsumo()
{
	declararCabeceraJson();
	if (empty($_POST)) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => "Error  al realizar la peticion :("]);
		exit;
	}
	try {
		if (!isset($_POST['nombre']) || $_POST['nombre'] === '') {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'El término de búsqueda es obligatorio.']);
			exit;
		}

		$modeloInsumo = new ModeloInsumo();
		$sanetizar = new ModeloSanetizarJSON();

		$modeloInsumo->setParametro($_POST['nombre']);
		$sanetizar->setHashKeys(['id_insumo']);

		$respuesta = inventarioExigirArray(
			$modeloInsumo->buscarInsumos(),
			'No se pudo buscar el insumo.'
		);
		echo json_encode($sanetizar->sanitizeRecursive($respuesta));
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log("Error inesperado en mostrarBusquedaInsumo: " . $e->getMessage());
		insumosResponderError(500, 'No se pudo buscar el insumo.');
	}
}

function guardarInsumo()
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
		$bitacora = new ModeloBitacora();
		$modeloInsumo = new ModeloInsumo();

		// Validación explícita de los campos que se usan sin isset(): un campo
		// ausente provocaba warnings y TypeError no capturado (HTTP 500).
		$requeridos = ['nombre', 'proveedor', 'descripcion', 'fechaDeVencimiento', 'cantidad', 'stockMinimo', 'lote', 'marca', 'medida', 'precioD'];
		foreach ($requeridos as $campo) {
			if (!isset($_POST[$campo]) || $_POST[$campo] === '') {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => 'Faltan datos obligatorios del insumo.']);
				exit;
			}
		}
		if (!esHashIdValido((string)$_POST['proveedor'])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido o manipulado.']);
			exit;
		}

		// 1. Validar la imagen antes de tocar el disco; si se omite, se usa la genérica.
		$hayImagen = isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE;
		$extensionImagen = $hayImagen ? $modeloInsumo->validarImagen($_FILES['imagen']) : null;

		// 2. Procesar el precio
		// Acepta "10.00" (punto decimal del JS) y "1.160,00" (formato local).
		$numero = parsearPrecio($_POST['precioD']);
		$iva = isset($_POST["iva"]) && $_POST["iva"] == 1 ? 1 : 0;

		// El IVA se suma al facturar (ModeloFactura/f.js), no al crear el
		// insumo: guardarlo aquí con IVA lo cobraba dos veces.

		// 3. Validar TODOS los demás campos (aún no se ha tocado el disco)
		$modeloInsumo->setNombre($_POST['nombre']);
		$modeloInsumo->setIdProveedor(unhashId($_POST['proveedor']));
		$modeloInsumo->setDescripcion($_POST['descripcion']);
		$modeloInsumo->setFechaDeIngreso(date("Y-m-d"));
		$modeloInsumo->setFechaDeVencimiento($_POST['fechaDeVencimiento']);
		$modeloInsumo->setCantidad($_POST['cantidad']);
		$modeloInsumo->setStockMinimo($_POST['stockMinimo']);
		$modeloInsumo->setLote($_POST['lote']);
		$modeloInsumo->setMarca($_POST['marca']);
		$modeloInsumo->setMedida($_POST['medida']);
		$modeloInsumo->setIva($iva);
		$modeloInsumo->setPrecio($numero);

		// 4. Todo validado — recién ahora se mueve el archivo
		$rutaImagen = null;
		if ($hayImagen) {
			$imagen = bin2hex(random_bytes(16)) . '.' . $extensionImagen;
			$rutaImagen = "./src/assets/images/img_ingresadas_por_usuarios/insumos/" . $imagen;
			if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaImagen)) {
				throw new InvalidArgumentException('No se pudo guardar la imagen.');
			}
		} else {
			$imagen = 'imagen-generica.svg';
		}
		$modeloInsumo->setImagen($imagen);

		$insercion = $modeloInsumo->guardarInsumo($idUsuario);

		if (is_array($insercion) && $insercion[0] === "exito") {
			$bitacora->setId_usuario($idUsuario);
			$bitacora->setTabla("insumo");
			$bitacora->setActividad("Ha Insertado un insumo");
			$bitacora->insertarBitacora($idUsuario);

			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $insercion]);
		} else {
			if (file_exists($rutaImagen)) {
				unlink($rutaImagen);
			}
			if (is_string($insercion)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $insercion]);
			} else {
				http_response_code(409);
				error_log("Error en guardarInsumo: " . print_r($insercion, true));
				echo json_encode(['ok' => false, 'error' => 'Error al guardar el insumo.']);
				exit;
			}
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log("Error inesperado en guardarInsumo: " . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'Error al guardar el insumo.']);
		exit;
	}
}

function eliminar()
{
	declararCabeceraJson();

	try {
		$input = json_decode(file_get_contents("php://input"), true);
		$id = is_array($input) ? ($input["id"] ?? null) : null;

		if (empty($id) || !esHashIdValido((string)$id)) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido o manipulado.']);
			exit;
		}

		// $headers = getallheaders();
		$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;

		if (empty($_SESSION['csrf_token']) || empty($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
			http_response_code(403);
			echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
			exit;
		}

		$idUsuario = $_SESSION['id_usuario'];
		$bitacora = new ModeloBitacora();
		$modeloInsumo = new ModeloInsumo();

		$estado = empty($input["estado"]) ? 'DES' : 'ACT';
		$text = empty($input["estado"]) ? 'eliminado' : 'restablecido';
		$text_error = empty($input["estado"]) ? 'eliminar' : 'restablecer';

		$modeloInsumo->setIdInsumo(unhashId($id));

		$eliminacion = $modeloInsumo->eliminarInsumo($idUsuario, $estado);

		if (is_array($eliminacion) && $eliminacion[0] === "exito") {
			$bitacora->setId_usuario($idUsuario);
			$bitacora->setActividad("Ha {$text} un insumo");
			$bitacora->setTabla("insumo");
			$bitacora->insertarBitacora($idUsuario);
			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
		} else {
			if (is_string($eliminacion)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $eliminacion]);
			} else {
				http_response_code(409);
				error_log("Error en eliminar: " . print_r($eliminacion, true));
				echo json_encode(['ok' => false, 'error' => 'Error al ' . $text_error . ' el insumo.']);
				exit;
			}
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log("Error inesperado en eliminar insumo: " . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'Error al eliminar el insumo.']);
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

		$bitacora = new ModeloBitacora();
		$modeloInsumo = new ModeloInsumo();

		$requeridos = ['idInsumoOculto', 'nombre', 'descripcion', 'stockMinimo', 'marca', 'medida'];
		foreach ($requeridos as $campo) {
			if (!isset($_POST[$campo]) || $_POST[$campo] === '') {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => 'Faltan datos obligatorios del insumo.']);
				exit;
			}
		}
		if (!esHashIdValido((string)$_POST['idInsumoOculto'])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'Identificador inválido o manipulado.']);
			exit;
		}

		// 1. Verificar si se subió una imagen nueva
		$hayNuevaImagen = isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE;
		$rutaImagen = null;
		// 2. Si hay imagen nueva, validarla ANTES de tocar el disco
		$extensionImagen = null;
		if ($hayNuevaImagen) {
			$extensionImagen = $modeloInsumo->validarImagen($_FILES['imagen']);
		}

		// 3. Validar el resto de los campos (aún no se ha tocado el disco)
		$modeloInsumo->setIdInsumo(unhashId($_POST["idInsumoOculto"]));
		$modeloInsumo->setNombre($_POST["nombre"]);
		$modeloInsumo->setDescripcion($_POST['descripcion']);
		$modeloInsumo->setStockMinimo($_POST["stockMinimo"]);
		$modeloInsumo->setMarca($_POST["marca"]);
		$modeloInsumo->setMedida($_POST["medida"]);

		// 4. Todo validado — recién ahora se mueve el archivo, si corresponde
		if ($hayNuevaImagen) {
			$nombreImagen = bin2hex(random_bytes(16)) . '.' . $extensionImagen;
			$rutaImagen = "./src/assets/images/img_ingresadas_por_usuarios/insumos/" . $nombreImagen;
			if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaImagen)) {
				throw new InvalidArgumentException('No se pudo guardar la imagen.');
			}
			$modeloInsumo->setImagen($nombreImagen);
		} else {
			$modeloInsumo->setImagen(null); // Indicamos que no hay cambio de imagen
		}

		$edicion = $modeloInsumo->editarInsumo($idUsuario);

		if (is_array($edicion) && $edicion[0] === "exito") {
			$bitacora->setId_usuario($idUsuario);
			$bitacora->setActividad("Ha modificado un insumo");
			$bitacora->setTabla("insumo");

			$bitacora->insertarBitacora($idUsuario);

			echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $edicion]);
		} else {
			if ($rutaImagen !== null && file_exists($rutaImagen)) { 
				unlink($rutaImagen);
			}
			if (is_string($edicion)) {
				http_response_code(409);
				echo json_encode(['ok' => false, 'error' => $edicion]);
			} else {
				http_response_code(409);
				error_log("Error en editar: " . print_r($edicion, true));
				echo json_encode(['ok' => false, 'error' => 'Error al editar el insumo.']);
				exit;
			}
			exit;
		}
	} catch (InvalidArgumentException $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	} catch (\Throwable $e) {
		error_log("Error inesperado en editar insumo: " . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'Error al editar el insumo.']);
		exit;
	}
}


function papelera($parametro)
{
	$vistaActiva = "insumosPapelera";
	require_once './src/vistas/vistaInsumos/insumosPapelera.php';
}

function papeleraInsumosAjax()
{
	declararCabeceraJson();
	if (empty($_GET)) {
		insumosResponderError(409, 'Error al realizar la petición :(');
	}

	try {
		$params = parametrosDataTables();
		$draw = $params['draw'];
		$inicio = $params['inicio'];
		$limite = $params['limite'];
		$buscar = $params['buscar'];
		$colIndex = $params['colIndex'];
		$ordenDir = $params['ordenDir'];

		$columnasMapeadas = ['id_insumo', 'imagen', 'nombre', 'descripcion', 'marca', 'medida', 'precio', 'stockMinimo', 'iva', 'cantidad_inventario'];
		$ordenColumna = $columnasMapeadas[$colIndex] ?? 'id_insumo';

		$modeloInsumo = new ModeloInsumo();
		$sanetizar = new ModeloSanetizarJSON();
		$sanetizar->setHashKeys(['id_insumo']);

		$data = $sanetizar->sanitizeRecursive($modeloInsumo->papelera($inicio, $limite, $buscar, $ordenColumna, $ordenDir));

		$totalRegistros = $modeloInsumo->contarTotal();
		$totalFiltrados = $buscar !== '' ? $modeloInsumo->contarTotal($buscar) : $totalRegistros;

		echo json_encode([
			'draw' => $draw,
			'recordsTotal' => $totalRegistros,
			'recordsFiltered' => $totalFiltrados,
			'data' => is_array($data) ? $data : [],
		]);
	} catch (\Throwable $e) {
		error_log('Error en papeleraInsumosAjax: ' . $e->getMessage());
		insumosResponderError(500, 'No se pudo cargar la papelera de insumos.');
	}
	exit;
}
