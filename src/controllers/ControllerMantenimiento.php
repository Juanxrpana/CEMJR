<?php

use App\modelos\ModeloBitacora;
use App\modelos\ModeloMantenimiento;
use App\modelos\ModeloPermisos;
use App\modelos\ModeloRoles;

require_once __DIR__ . '/../config/config.php';


function mantenimiento($parametro)
{
	$ayuda = "btnayudaMantenimiento";
	$vistaActiva = 'mantenimiento';
	require_once './src/vistas/vistaMantenimiento/mantenimiento.php';
}

/**
 * Las acciones de mantenimiento modifican archivos/base de datos, por lo que
 * comparten la misma validación CSRF que el resto del sistema.
 */
function mantenimientoValidarCsrf()
{
	$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;

	if (empty($_SESSION['csrf_token']) || empty($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
		http_response_code(403);
		echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido. Recargue la página e intente de nuevo.']);
		exit;
	}
}

/** Solo un Superadmin puede listar/restaurar respaldos sensibles. */
function mantenimientoEsSuperadmin(): bool
{
	if (empty($_SESSION['id_rol'])) {
		return false;
	}

	$modeloRoles = new ModeloRoles();
	return $modeloRoles->esSuperadmin((int)$_SESSION['id_rol']);
}

function mantenimientoValidarRestauracion(): void
{
	if (empty($_SESSION['validarPBD']) || !mantenimientoEsSuperadmin()) {
		http_response_code(403);
		echo json_encode([
			'ok'    => false,
			'error' => 'Solo un Superadmin puede listar, subir o restaurar respaldos.',
		]);
		exit;
	}
}

function listarRespaldosMantenimiento()
{
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}

	mantenimientoValidarRestauracion();

	$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
	if (!is_dir($backupRuta)) {
		mkdir($backupRuta, 0777, true);
	}

	$modeloMantenimiento = new ModeloMantenimiento();

	echo json_encode([
		'ok'        => true,
		'vps'       => $modeloMantenimiento->listarRespaldosLocales($backupRuta),
		'nube'      => $modeloMantenimiento->listarRespaldosNube(),
		'importados'=> $modeloMantenimiento->listarRespaldosImportados($backupRuta),
	]);
}

function subirRespaldo()
{
	try {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}

		mantenimientoValidarRestauracion();
		mantenimientoValidarCsrf();

		if (!isset($_FILES['archivo']) || !is_array($_FILES['archivo'])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'No se recibió ningún archivo.']);
			exit;
		}

		$archivo = $_FILES['archivo'];

		if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
			$mensaje = match ((int)($archivo['error'] ?? UPLOAD_ERR_NO_FILE)) {
				UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo supera el límite configurado en el servidor.',
				UPLOAD_ERR_PARTIAL => 'La subida se interrumpió. Intente nuevamente.',
				UPLOAD_ERR_NO_FILE => 'No seleccionó ningún archivo.',
				default => 'No se pudo recibir el archivo.',
			};
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => $mensaje]);
			exit;
		}

		if ((int)($archivo['size'] ?? 0) <= 0) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'El archivo está vacío.']);
			exit;
		}

		if ((int)$archivo['size'] > BACKUP_UPLOAD_MAX_BYTES) {
			$maxMb = (int)round(BACKUP_UPLOAD_MAX_BYTES / 1024 / 1024);
			http_response_code(409);
			echo json_encode([
				'ok'    => false,
				'error' => "El archivo supera el máximo permitido ({$maxMb} MB).",
			]);
			exit;
		}

		$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
		if (!is_dir($backupRuta)) {
			mkdir($backupRuta, 0777, true);
		}

		$modeloMantenimiento = new ModeloMantenimiento();
		$resultado = $modeloMantenimiento->guardarRespaldoImportado(
			$backupRuta,
			(string)$archivo['tmp_name'],
			(string)$archivo['name']
		);

		if (empty($resultado['ok'])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => $resultado['error'] ?? 'No se pudo guardar el respaldo.']);
			exit;
		}

		$bitacora = new ModeloBitacora();
		$bitacora->setId_usuario((int)($_SESSION['id_usuario'] ?? 0));
		$bitacora->setTabla('mantenimiento');
		$bitacora->setActividad('Subió el respaldo ' . $resultado['nombre']);
		$bitacora->insertarBitacora();

		echo json_encode([
			'ok'     => true,
			'message'=> 'Respaldo subido correctamente.',
			'data'   => $resultado,
		]);
	} catch (\Throwable $e) {
		error_log('subirRespaldo: ' . get_class($e) . ' - ' . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'No se pudo subir el respaldo.']);
	}
}

function restaurarRespaldoNube($parametro)
{
	try {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}

		mantenimientoValidarRestauracion();
		mantenimientoValidarCsrf();

		$nombre = basename((string)($parametro[0] ?? ''));
		if ($nombre === '') {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'No se indicó el respaldo de la nube.']);
			exit;
		}

		$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
		$modeloMantenimiento = new ModeloMantenimiento();
		$resultado = $modeloMantenimiento->restaurarDesdeNube($backupRuta, $nombre);

		if (strpos($resultado, 'exitosa') !== false) {
			$bitacora = new ModeloBitacora();
			$bitacora->setId_usuario((int)($_SESSION['id_usuario'] ?? 0));
			$bitacora->setTabla('mantenimiento');
			$bitacora->setActividad('Restauró la base desde la nube (' . $nombre . ')');
			$bitacora->insertarBitacora();

			echo json_encode(['ok' => true, 'message' => $resultado]);
			exit;
		}

		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $resultado]);
	} catch (\Throwable $e) {
		error_log('restaurarRespaldoNube: ' . get_class($e) . ' - ' . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'No se pudo restaurar el respaldo de la nube.']);
	}
}

function restaurarRespaldoImportado($parametro)
{
	try {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}

		mantenimientoValidarRestauracion();
		mantenimientoValidarCsrf();

		$nombre = basename(str_replace('\\', '/', (string)($parametro[0] ?? '')));
		if ($nombre === '') {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'No se indicó el respaldo importado.']);
			exit;
		}

		$importados = rtrim(BACKUP_DIR_COS, '\\/') . DIRECTORY_SEPARATOR . 'importados';
		$ruta = $importados . DIRECTORY_SEPARATOR . $nombre;
		if (!is_file($ruta)) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => 'El respaldo importado no existe.']);
			exit;
		}

		$modeloMantenimiento = new ModeloMantenimiento();
		$resultado = $modeloMantenimiento->restaurarBackup($importados . DIRECTORY_SEPARATOR, $nombre);

		if (strpos($resultado, 'exitosa') !== false) {
			$bitacora = new ModeloBitacora();
			$bitacora->setId_usuario((int)($_SESSION['id_usuario'] ?? 0));
			$bitacora->setTabla('mantenimiento');
			$bitacora->setActividad('Restauró un respaldo importado (' . $nombre . ')');
			$bitacora->insertarBitacora();

			echo json_encode(['ok' => true, 'message' => $resultado]);
			exit;
		}

		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $resultado]);
	} catch (\Throwable $e) {
		error_log('restaurarRespaldoImportado: ' . get_class($e) . ' - ' . $e->getMessage());
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => 'No se pudo restaurar el respaldo importado.']);
	}
}

function bajarBdsNube($parametro)
{
	$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
	// Crea la carpeta de respaldos si no existe
	if (!is_dir($backupRuta)) {
		mkdir($backupRuta, 0777, true);
	}
	$modeloMantenimiento = new ModeloMantenimiento();
	$resultado = $modeloMantenimiento->traerBds($backupRuta);
	echo json_encode($resultado);
}

/**
 * Descarga un respaldo ZIP desde el VPS al navegador del usuario.
 *
 * Se exige la misma verificación de contraseña que para generar/restaurar y
 * el token CSRF viaja en la URL porque es una descarga GET.
 */
function descargarRespaldo($parametro)
{
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}

	if (empty($_SESSION['validarPBD'])) {
		http_response_code(403);
		echo json_encode(['ok' => false, 'error' => 'Verifique su contraseña antes de descargar un respaldo.']);
		exit;
	}

	$token = $_GET['token'] ?? '';
	if (
		empty($_SESSION['csrf_token'])
		|| empty($token)
		|| !hash_equals($_SESSION['csrf_token'], $token)
	) {
		http_response_code(403);
		echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido. Recargue la página.']);
		exit;
	}

	$archivo = basename((string)($parametro[0] ?? ''));

	// Respaldos admitidos:
	//  - *.zip            -> respaldo creado por el módulo web.
	//  - cemjr_bd_*.sql.gz -> respaldo del cron (se descarga junto con segurity).
	$esZip = preg_match('/^[A-Za-z0-9._-]+\.zip$/', $archivo) === 1;
	$esSqlGz = preg_match('/^(cemjr_bd_[A-Za-z0-9._-]+)\.sql\.gz$/', $archivo, $coincidencia) === 1;

	if (!$esZip && !$esSqlGz) {
		http_response_code(404);
		echo json_encode(['ok' => false, 'error' => 'Nombre de respaldo inválido.']);
		exit;
	}

	$base = realpath(BACKUP_DIR_COS);
	$ruta = realpath(rtrim(BACKUP_DIR_COS, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $archivo);

	$rutaSeguridad = null;
	if ($esSqlGz) {
		$sufijo = substr($coincidencia[1], strlen('cemjr_bd_'));
		$archivoSeguridad = 'cemjr_segurity_' . $sufijo . '.sql.gz';
		$rutaSeguridad = realpath(rtrim(BACKUP_DIR_COS, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $archivoSeguridad);
	}

	$rutaValida = static function ($ruta, $base) {
		return $ruta !== false
			&& $base !== false
			&& strpos($ruta, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) === 0
			&& is_file($ruta);
	};

	if (
		$base === false
		|| !$rutaValida($ruta, $base)
		|| ($esSqlGz && !$rutaValida($rutaSeguridad, $base))
	) {
		http_response_code(404);
		echo json_encode(['ok' => false, 'error' => 'El respaldo solicitado no existe.']);
		exit;
	}

	try {
		$modeloBitacora = new ModeloBitacora();
		$modeloBitacora->setId_usuario((int)($_SESSION['id_usuario'] ?? 0));
		$modeloBitacora->setTabla('mantenimiento');
		$modeloBitacora->setActividad('Descargó el respaldo ' . $archivo);
		$modeloBitacora->insertarBitacora();
	} catch (\Throwable $e) {
		error_log('Mantenimiento: no se pudo registrar la descarga en bitácora (' . $e->getMessage() . ')');
	}

	// Para pares .sql.gz se entrega un ZIP con las dos bases y sus SHA-256.
	$rutaDescarga = $ruta;
	$nombreDescarga = basename($ruta);
	$borrarTemporal = false;

	if ($esSqlGz) {
		if (!class_exists('ZipArchive')) {
			http_response_code(500);
			echo json_encode(['ok' => false, 'error' => 'El servidor no tiene la extensión ZIP para empaquetar el respaldo.']);
			exit;
		}

		$temporal = tempnam(sys_get_temp_dir(), 'cemjr_dl_');
		$zip = new ZipArchive();
		if ($temporal === false || $zip->open($temporal, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
			if ($temporal !== false) {
				@unlink($temporal);
			}
			http_response_code(500);
			echo json_encode(['ok' => false, 'error' => 'No se pudo preparar el respaldo para descarga.']);
			exit;
		}

		$archivos = [$ruta, $rutaSeguridad];
		foreach ($archivos as $archivoBase) {
			$zip->addFile($archivoBase, basename($archivoBase));
			if (is_file($archivoBase . '.sha256')) {
				$zip->addFile($archivoBase . '.sha256', basename($archivoBase) . '.sha256');
			}
		}
		$zip->close();

		$sufijo = substr($coincidencia[1], strlen('cemjr_bd_'));
		$rutaDescarga = $temporal;
		$nombreDescarga = 'cemjr_' . $sufijo . '.zip';
		$borrarTemporal = true;
	}

	while (ob_get_level() > 0) {
		ob_end_clean();
	}

	header('Content-Type: application/zip');
	header('Content-Disposition: attachment; filename="' . $nombreDescarga . '"');
	header('Content-Length: ' . filesize($rutaDescarga));
	header('X-Content-Type-Options: nosniff');
	header('Cache-Control: no-store');
	header('Pragma: no-cache');

	readfile($rutaDescarga);

	if ($borrarTemporal) {
		@unlink($rutaDescarga);
	}

	exit;
}

function consultarBd($parametro)
{
	// verifica si la sesión esta activa.
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}
	$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
	// Crea la carpeta de respaldos si no existe
	if (!is_dir($backupRuta)) {
		mkdir($backupRuta, 0777, true);
	}
	$modeloMantenimiento = new ModeloMantenimiento();

	$idUsuario = $_SESSION["id_usuario"];
	$respaldos = $modeloMantenimiento->traerBds($backupRuta);
	$arrayRU = [$respaldos, $idUsuario];
	echo json_encode($arrayRU);
}

function generarRespaldo($parametro)
{
	try {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}

		if (empty($_SESSION["validarPBD"])) {
			http_response_code(409);
			echo json_encode(['ok' => false, 'error' => "Error, no tiene permiso para realizar esta acción"]);
			exit;
		}

		mantenimientoValidarCsrf();

		$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
		if (!is_dir($backupRuta)) {
			mkdir($backupRuta, 0777, true);
		}

		// Lee el tipo enviado desde el JS (por defecto manual siempre será completo)
		$tipo = isset($_POST['tipo']) ? $_POST['tipo'] : 'completo';
		if (!in_array($tipo, ['completo', 'diferencial', 'incremental', 'log'], true)) {
			$tipo = 'completo';
		}

		$modeloMantenimiento = new ModeloMantenimiento();
		$modeloBitacora = new ModeloBitacora();

		$id_usuario = $_SESSION["id_usuario"];
		$mensaje = $modeloMantenimiento->generateBackup($backupRuta, $tipo);

		if ($mensaje === true) {
			$modeloBitacora->setId_usuario($id_usuario);
			$modeloBitacora->setTabla("mantenimiento");
			$modeloBitacora->setActividad("Se ha realizado un respaldo ({$tipo}) manual de la base de datos");
			$modeloBitacora->insertarBitacora();

			$respuesta = "La copia de seguridad se creó con éxito.";
			$aviso = $modeloMantenimiento->getUltimoAviso();
			if (!empty($aviso)) {
				$respuesta .= " " . $aviso;
			}

			// Se devuelve el ZIP recién creado para que el navegador lo
			// descargue de inmediato al PC (no queda solo en el VPS).
			$archivosZip = glob($backupRuta . 'full_*.zip') ?: [];
			if (empty($archivosZip)) {
				$archivosZip = glob($backupRuta . '*.zip') ?: [];
			}
			usort($archivosZip, static fn($a, $b) => filemtime($b) <=> filemtime($a));
			$archivoReciente = !empty($archivosZip) ? basename($archivosZip[0]) : null;
			$descarga = $archivoReciente !== null
				? '/Mantenimiento/descargarRespaldo/' . rawurlencode($archivoReciente)
					. '?token=' . rawurlencode((string)($_SESSION['csrf_token'] ?? ''))
				: null;

			echo json_encode([
				'ok'       => true,
				'message'  => $respuesta,
				'archivo'  => $archivoReciente,
				'descarga' => $descarga,
			]);
		} else {
			throw new Exception($mensaje);
		}
	} catch (\Throwable $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	}
}

function restaurarRespaldo($parametro)
{
	try {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}

		mantenimientoValidarRestauracion();

		mantenimientoValidarCsrf();

		$backupRuta = BACKUP_DIR_COS . DIRECTORY_SEPARATOR;
		if (!is_dir($backupRuta)) {
			mkdir($backupRuta, 0777, true);
		}

		$modeloMantenimiento = new ModeloMantenimiento();
		$modeloBitacora = new ModeloBitacora();

		// Si el JS envió un archivo específico a restaurar
		if (isset($parametro[0]) && $parametro[0] != "nohay") {
			$nombreZip = basename(str_replace('\\', '/', $parametro[0]));
		} else {
			// Si no envió nada ("nohay"), restauramos el respaldo más reciente
			// de los que están en el VPS (ZIP o set .sql.gz).
			$respaldos = $modeloMantenimiento->listarRespaldosLocales($backupRuta);
			if (empty($respaldos)) {
				echo json_encode(['ok' => false, 'error' => "No se encontró ningún archivo de respaldo en la máquina local."]);
				exit;
			}

			$nombreZip = $respaldos[0]['nombre'];
		}

		$id_usuario = $_SESSION["id_usuario"];

		// Ejecutamos la restauración local
		$result = $modeloMantenimiento->restaurarBackup($backupRuta, $nombreZip);

		// Validamos si el modelo retornó un mensaje exitoso o un error string
		if (strpos($result, 'exitosa') !== false) {
			$modeloBitacora->setId_usuario($id_usuario);
			$modeloBitacora->setTabla("mantenimiento");
			$modeloBitacora->setActividad("Se ha restablecido la base de datos local desde el archivo ($nombreZip)");
			$modeloBitacora->insertarBitacora();

			echo json_encode(['ok' => true, 'message' => "Éxito: " . $result]);
		} else {
			echo json_encode(['ok' => false, 'error' => $result]);
		}
	} catch (\Throwable $e) {
		http_response_code(409);
		echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
		exit;
	}
}
function verificacionU()
{
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}

	$_SESSION["validarPBD"] = false;
	mantenimientoValidarCsrf();

	try {
		$modeloMantenimiento = new ModeloMantenimiento();
		$modeloMantenimiento->setUsuario($_POST["usuario"] ?? '');
		$modeloMantenimiento->setPassword($_POST["password"] ?? '');
		$resultado = $modeloMantenimiento->verifU();
		$_SESSION["validarPBD"] = ($resultado) ? true : false;
		echo json_encode(($resultado) ? true : false);
	} catch (\Throwable $e) {
		$_SESSION["validarPBD"] = false;
		echo json_encode(false);
	}
}

function permisos($id_rol, $permiso, $modulo)
{
	$modeloPermisos = new ModeloPermisos();
	$modeloPermisos->setIdRol($id_rol);
	$modeloPermisos->setPermiso($permiso);
	$modeloPermisos->setModulo($modulo);
	return $modeloPermisos->gestionarPermisos();
}
