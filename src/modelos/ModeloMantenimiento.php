<?php

namespace App\modelos;

use App\modelos\Db;
use App\modelos\ModeloUsuarios;
use ZipArchive;
use Exception;

require_once __DIR__ . "/../config/config.php";

class ModeloMantenimiento extends ModelBase
{


	private $user, $usuario;
	private $password;
	private $passwordU;
	private $dbname;
	private $dbsegname;
	private $dbHost;

	private $contrRespaldb;
	// para el diferencial
	private $binlogCheckpoint;
	// para el incremental
	private $binlogIncrementalCheckpoint;
	// Aviso no fatal del último respaldo (por ejemplo, rutinas sin permisos)
	private $ultimoAviso = null;


	public function __construct($dbSystem = true)
	{
		parent::__construct($dbSystem);

		$this->user = user_cos;
		$this->password = pass_cos;
		$this->dbname = dbname_cos;
		$this->dbsegname = dbsegname_cos;
		$this->dbHost = host_cos;
		$this->contrRespaldb = passwordResp_cos;
		// Archivo donde guardaremos el último punto del respaldo diferencial
		$this->binlogCheckpoint = BACKUP_DIR_COS . DIRECTORY_SEPARATOR . "binlog_checkpoint.json";
		// Archivo donde guardaremos el último punto del respaldo incremental
		$this->binlogIncrementalCheckpoint = BACKUP_DIR_COS . DIRECTORY_SEPARATOR . "binlog_incremental_checkpoint.json";
	}

	// Carpeta de binarios de MySQL/MariaDB. Se toma de .env para no depender
	// de una ruta fija (XAMPP puede estar en C:\xampp, C:\xampp2, etc.).
	private function getBinDir()
	{
		$env = $_ENV['XAMPP_MYSQL_BIN'] ?? getenv('XAMPP_MYSQL_BIN');
		if (!empty($env) && is_dir($env)) {
			return rtrim(str_replace('/', DIRECTORY_SEPARATOR, $env), '\\/');
		}

		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			$candidatos = ['C:\\xampp\\mysql\\bin', 'C:\\xampp2\\mysql\\bin'];
			foreach ($candidatos as $candidato) {
				if (is_dir($candidato)) return $candidato;
			}
			return 'C:\\xampp\\mysql\\bin';
		}

		return is_dir('/opt/lampp/bin') ? '/opt/lampp/bin' : '/usr/bin';
	}

	// Carpeta donde MariaDB/MySQL guarda los binlogs.
	private function getBinlogDir()
	{
		$env = $_ENV['MYSQL_BINLOG_DIR'] ?? getenv('MYSQL_BINLOG_DIR');
		if (!empty($env) && is_dir($env)) {
			return rtrim(str_replace('/', DIRECTORY_SEPARATOR, $env), '\\/');
		}

		$candidatos = [
			dirname($this->getBinDir()) . DIRECTORY_SEPARATOR . 'data',
			'/opt/lampp/var/mysql',
			'/var/lib/mysql',
		];

		foreach ($candidatos as $candidato) {
			if (is_dir($candidato)) return $candidato;
		}

		return $candidatos[0];
	}

	// Obtener la ruta del ejecutable según SO.
	private function getEjecutable($nameWindows, $nameLinux = null)
	{
		if ($nameLinux === null) $nameLinux = $nameWindows;

		$nombre = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
			? "{$nameWindows}.exe"
			: $nameLinux;

		return '"' . $this->getBinDir() . DIRECTORY_SEPARATOR . $nombre . '"';
	}

	private function getAuth()
	{
		$username = $this->user;
		$passwordStr = (!empty($this->password)) ? "-p\"{$this->password}\"" : "";
		return "-u{$username} {$passwordStr}";
	}

	// Devuelve el estado actual del Binary Log o null si está desactivado.
	private function obtenerEstadoBinlog()
	{
		$mysqlBin = $this->getEjecutable('mysql');
		$auth = $this->getAuth();
		$salida = [];
		$estado = 1;

		exec("{$mysqlBin} {$auth} -N -B -e \"SHOW MASTER STATUS\" 2>&1", $salida, $estado);

		if ($estado !== 0) return null;

		foreach ($salida as $linea) {
			if (preg_match('/^\s*(\S+)\s+(\d+)/', $linea, $match)) {
				return ['file' => $match[1], 'position' => (int)$match[2]];
			}
		}

		return null;
	}

	// Ejecuta un mysqldump y captura el error real en un archivo temporal.
	private function ejecutarMysqldump($db, $archivo, $flags)
	{
		$mysqldump = $this->getEjecutable('mysqldump');
		$auth = $this->getAuth();
		$errorLog = $archivo . '.error.log';
		$salida = [];
		$estado = 1;

		$comando = "{$mysqldump} {$auth} {$flags} {$db} > \"{$archivo}\" 2> \"{$errorLog}\"";
		exec($comando, $salida, $estado);

		$error = '';
		if (file_exists($errorLog)) {
			$error = trim((string)file_get_contents($errorLog));
			@unlink($errorLog);
		}

		$ok = ($estado === 0 && file_exists($archivo) && filesize($archivo) > 0);
		if (!$ok && $error === '') {
			$error = "mysqldump terminó con código {$estado}.";
		}

		return ['ok' => $ok, 'error' => $error];
	}

	/**
	 * Intenta el volcado con rutinas. En MariaDB, un usuario con permisos sobre
	 * la base pero sin SELECT sobre mysql.proc no puede volcar procedimientos;
	 * en ese caso se reintenta sin --routines para que el respaldo no falle.
	 */
	private function volcarBaseDatos($db, $archivo, $flagsBase, $flagsExtra = '')
	{
		$conRutinas = $this->ejecutarMysqldump($db, $archivo, trim("{$flagsBase} --routines {$flagsExtra}"));

		if ($conRutinas['ok']) {
			return ['ok' => true, 'error' => '', 'warning' => null];
		}

		$error = strtolower($conRutinas['error']);
		$problemaRutinas = strpos($error, 'insufficient privileges') !== false
			|| strpos($error, 'show create procedure') !== false
			|| strpos($error, 'show create function') !== false
			|| strpos($error, 'show create routine') !== false;

		if (!$problemaRutinas) {
			return $conRutinas;
		}

		$sinRutinas = $this->ejecutarMysqldump($db, $archivo, trim("{$flagsBase} {$flagsExtra}"));
		if ($sinRutinas['ok']) {
			return [
				'ok' => true,
				'error' => '',
				'warning' => "No se pudieron incluir procedimientos y funciones almacenadas por permisos del usuario de base de datos; el resto del respaldo se generó correctamente."
			];
		}

		return $sinRutinas;
	}

	// Lee del volcado el punto de control que escribió --master-data=2.
	private function obtenerCheckpointDesdeDump($archivo)
	{
		if (!file_exists($archivo)) return null;

		$handle = fopen($archivo, 'r');
		if (!$handle) return null;

		$checkpoint = null;
		$lineas = 0;

		while (($linea = fgets($handle)) !== false && $lineas < 200) {
			if (preg_match("/MASTER_LOG_FILE='([^']+)'.*MASTER_LOG_POS=(\d+)/", $linea, $match)) {
				$checkpoint = ['file' => $match[1], 'position' => (int)$match[2]];
				break;
			}
			$lineas++;
		}

		fclose($handle);
		return $checkpoint;
	}

	/**
	 * Quita las cláusulas DEFINER de triggers/vistas/rutinas antes de
	 * restaurar. Sin esto, un usuario de aplicación sin SUPER no puede
	 * recrear objetos que fueron volcados con DEFINER=root.
	 */
	private function quitarDefiner($archivo)
	{
		$entrada = fopen($archivo, 'r');
		if (!$entrada) return;

		$temporal = $archivo . '.tmp';
		$salida = fopen($temporal, 'w');
		if (!$salida) {
			fclose($entrada);
			return;
		}

		while (($linea = fgets($entrada)) !== false) {
			// Solo tocamos sentencias CREATE (triggers, vistas y rutinas),
			// nunca los datos del volcado.
			if (stripos($linea, 'DEFINER=') !== false
				&& (stripos($linea, 'CREATE') !== false || strpos($linea, '/*!') !== false)
			) {
				$linea = preg_replace(
					'/DEFINER\s*=\s*(?:`[^`]+`|[^\s*]+)@(?:`[^`]+`|[^\s*]+)/i',
					'',
					$linea
				);
			}
			fwrite($salida, $linea);
		}

		fclose($entrada);
		fclose($salida);
		rename($temporal, $archivo);
	}

	// Borra una carpeta y su contenido (usado por la restauración).
	private function borrarDirectorio($dir)
	{
		if (!is_dir($dir)) return;

		$items = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
			\RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ($items as $item) {
			if ($item->isDir()) {
				@rmdir($item->getPathname());
			} else {
				@unlink($item->getPathname());
			}
		}

		@rmdir($dir);
	}


	//obtener la ruta de rclone según el SO

	private function getRclonePath()
	{
		$env = $_ENV['RCLONE_PATH'] ?? getenv('RCLONE_PATH');
		if (!empty($env)) {
			return '"' . rtrim(str_replace('/', DIRECTORY_SEPARATOR, $env), '\\/') . '"';
		}

		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			return '"C:\\rclone-v1.70.2-windows-amd64\\rclone.exe"';
		}
		return 'rclone'; // En Linux está en PATH
	}

	/**
	 * Remoto de rclone donde se guarda la copia externa.
	 * Se configura con RCLONE_REMOTE (ej. almacen) y RCLONE_BACKUP_PATH
	 * (ej. /bases). Si RCLONE_REMOTE está vacío, la copia externa se omite.
	 */
	private function getRcloneRemote(): string
	{
		$remoto = trim((string)($_ENV['RCLONE_REMOTE'] ?? getenv('RCLONE_REMOTE') ?? ''));
		if ($remoto === '') {
			return '';
		}

		// Si ya viene con ruta (almacen:/bases) se respeta tal cual.
		if (strpos($remoto, ':') !== false) {
			return rtrim($remoto, '/');
		}

		$ruta = trim((string)($_ENV['RCLONE_BACKUP_PATH'] ?? getenv('RCLONE_BACKUP_PATH') ?? '/bases'));
		return rtrim($remoto, ':') . ':/' . trim($ruta, '/');
	}

	/**
	 * Sube el ZIP a la nube y verifica que el tamaño remoto coincida.
	 * Devuelve null si todo está bien (o si no hay nube configurada) y un
	 * mensaje de error si falla.
	 */
	private function subirBackupNube(string $zip): ?string
	{
		$remoto = $this->getRcloneRemote();
		if ($remoto === '') {
			return null;
		}

		if (!is_file($zip)) {
			return "No se encontró el respaldo para subir a la nube: $zip";
		}

		$rclone = $this->getRclonePath();
		$archivo = basename($zip);

		$comando = $rclone . ' copy ' . escapeshellarg($zip) . ' ' . escapeshellarg($remoto)
			. ' --include ' . escapeshellarg($archivo) . ' -v 2>&1';
		$salida = [];
		$estado = 1;
		exec($comando, $salida, $estado);

		if ($estado !== 0) {
			return "No se pudo subir el respaldo a la nube ($remoto): " . implode(' ', $salida);
		}

		// Verificación real: el archivo debe existir en el remoto y tener el
		// mismo tamaño que el ZIP local.
		$comandoLista = $rclone . ' lsjson ' . escapeshellarg($remoto) . ' --files-only --recursive 2>&1';
		$salidaLista = [];
		$estadoLista = 1;
		exec($comandoLista, $salidaLista, $estadoLista);

		if ($estadoLista !== 0) {
			return "El respaldo se subió, pero no se pudo verificar en la nube: " . implode(' ', $salidaLista);
		}

		$lista = json_decode(implode('', $salidaLista), true);
		if (!is_array($lista)) {
			return "El respaldo se subió, pero la verificación de la nube devolvió una respuesta inválida.";
		}

		$tamanoLocal = filesize($zip);
		foreach ($lista as $item) {
			$nombreRemoto = basename((string)($item['Path'] ?? $item['Name'] ?? ''));
			if ($nombreRemoto !== $archivo) {
				continue;
			}

			if ((int)($item['Size'] ?? -1) === (int)$tamanoLocal) {
				return null;
			}

			return "La copia en la nube de $archivo no coincide en tamaño con la local.";
		}

		return "El respaldo $archivo no aparece en la nube después de subirlo.";
	}

	/**
	 * Compara todos los ZIP locales con los de la nube. Pensado para un cron
	 * de verificación: devuelve ok=false si falta algo o difiere.
	 */
	public function verificarNube(): array
	{
		$remoto = $this->getRcloneRemote();
		if ($remoto === '') {
			return ['ok' => false, 'error' => 'RCLONE_REMOTE no está configurado.'];
		}

		$rclone = $this->getRclonePath();
		$local = rtrim(BACKUP_DIR_COS, DIRECTORY_SEPARATOR);
		$comando = $rclone . ' check ' . escapeshellarg($local) . ' ' . escapeshellarg($remoto)
			. ' --include ' . escapeshellarg('*.zip') . ' --size-only 2>&1';
		$salida = [];
		$estado = 1;
		exec($comando, $salida, $estado);

		return [
			'ok'     => $estado === 0,
			'salida' => implode("\n", $salida),
			'remoto' => $remoto,
		];
	}

	// diferencial
	private function guardarCheckpointBinlog($archivo, $posicion)
	{
		$datos = [
			'file' => $archivo,
			'position' => (int)$posicion
		];

		file_put_contents(
			$this->binlogCheckpoint,
			json_encode($datos, JSON_PRETTY_PRINT)
		);
	}
	// diferencial
	private function obtenerCheckpointBinlog()
	{
		if (!file_exists($this->binlogCheckpoint)) {
			return null;
		}

		$contenido = file_get_contents($this->binlogCheckpoint);
		$datos = json_decode($contenido, true);

		if (!isset($datos['file'], $datos['position'])) {
			return null;
		}

		return $datos;
	}

	private function guardarCheckpointIncremental($archivo, $posicion)
	{
		$datos = [
			'file' => $archivo,
			'position' => (int)$posicion
		];

		// Guardamos el último punto procesado por el incremental
		file_put_contents(
			$this->binlogIncrementalCheckpoint,
			json_encode($datos, JSON_PRETTY_PRINT)
		);
	}

	private function obtenerCheckpointIncremental()
	{
		if (!file_exists($this->binlogIncrementalCheckpoint)) {
			return null;
		}

		$contenido = file_get_contents($this->binlogIncrementalCheckpoint);
		$datos = json_decode($contenido, true);

		if (!isset($datos['file'], $datos['position'])) {
			return null;
		}

		return $datos;
	}

	public function generateBackup($backupRuta, $tipo = 'completo')
	{
		$this->ultimoAviso = null;
		$bdSistema = null;
		$bdSeguridad = null;

		try {
			if (!is_dir($backupRuta) && !mkdir($backupRuta, 0777, true) && !is_dir($backupRuta)) {
				throw new \Exception("No se pudo crear la carpeta de respaldos.");
			}

			$date = date('Y-m-d_H-i-s');

			//defino los prefijos exactos
			$prefijo = "full_";
			if ($tipo === 'incremental') $prefijo = "inc_";
			if ($tipo === 'diferencial') $prefijo = "diff_";
			if ($tipo === 'log')         $prefijo = "log_";

			$bdSistema = $backupRuta . "{$prefijo}bd_$date.sql";
			$bdSeguridad = $backupRuta . "{$prefijo}bdseguri_$date.sql";
			$avisos = [];

			// respaldo de logs (solo para el corte de logs binarios)
			if ($tipo === 'log') {
				$mysqlBin = $this->getEjecutable('mysql');
				$auth = $this->getAuth();
				$comandoFlush = "{$mysqlBin} {$auth} -e \"FLUSH LOGS;\" 2>&1";
				system($comandoFlush, $estadoFlush);

				if ($estadoFlush !== 0) {
					throw new \Exception("No se pudo cortar el Binary Log para el respaldo de tipo log.");
				}

				file_put_contents($bdSistema, "-- Corte automático de Logs Binarios de Transacciones (Punto de Control) el $date.\n");
				file_put_contents($bdSeguridad, "-- Log de Seguridad transaccional sincronizado el $date.\n");
			}

			// respaldos incremental/diferencial: requieren Binary Log activo
			elseif ($tipo === 'incremental' || $tipo === 'diferencial') {
				$this->respaldarBinlog($tipo, $bdSistema, $bdSeguridad);
			}

			// respaldo completo o por defecto
			else {
				// El Binary Log es opcional para el respaldo completo. Si está
				// activo se guarda el punto de control; si no, el volcado sigue.
				$estadoBinlog = $this->obtenerEstadoBinlog();
				$flagsBinlog = '';

				if ($estadoBinlog) {
					$flagsBinlog = '--flush-logs --master-data=2';
				} else {
					$avisos[] = "El Binary Log está desactivado; el respaldo completo se generó sin punto de control para diferenciales.";
				}

				$respaldoSeguridad = $this->volcarBaseDatos(
					$this->dbsegname,
					$bdSeguridad,
					'--single-transaction --triggers --events --default-character-set=utf8mb4'
				);

				if (!$respaldoSeguridad['ok']) {
					throw new \Exception("No se pudo respaldar la base de seguridad: " . $respaldoSeguridad['error']);
				}
				if (!empty($respaldoSeguridad['warning'])) {
					$avisos[] = $respaldoSeguridad['warning'];
				}

				$respaldoSistema = $this->volcarBaseDatos(
					$this->dbname,
					$bdSistema,
					'--single-transaction --triggers --events --default-character-set=utf8mb4',
					$flagsBinlog
				);

				if (!$respaldoSistema['ok']) {
					throw new \Exception("No se pudo respaldar la base principal: " . $respaldoSistema['error']);
				}
				if (!empty($respaldoSistema['warning'])) {
					$avisos[] = $respaldoSistema['warning'];
				}

				// El punto correcto para el diferencial es el que mysqldump
				// dejó escrito con --master-data=2, no el anterior al volcado.
				if ($estadoBinlog) {
					$checkpoint = $this->obtenerCheckpointDesdeDump($bdSistema);

					if (!$checkpoint) {
						$checkpoint = $estadoBinlog;
						$avisos[] = "No se pudo leer el punto de control desde el volcado; se usó el estado previo del Binary Log.";
					}

					$this->guardarCheckpointBinlog($checkpoint['file'], $checkpoint['position']);
				}
			}

			if (!file_exists($bdSistema) || !file_exists($bdSeguridad)) {
				throw new \Exception("El volcado no generó los archivos SQL esperados para el tipo: $tipo.");
			}

			$zip = new ZipArchive();
			$nombreZip = $backupRuta . "{$prefijo}bd-$date.zip";

			if ($zip->open($nombreZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
				throw new \Exception("La extensión ZipArchive no pudo abrir el archivo de respaldo.");
			}

			$zip->addFile($bdSistema, basename($bdSistema));
			$zip->addFile($bdSeguridad, basename($bdSeguridad));
			$zip->close();

			if (!file_exists($nombreZip) || filesize($nombreZip) <= 0) {
				throw new \Exception("La extensión ZipArchive falló al empaquetar el respaldo en formato comprimido.");
			}

			// Solo si el ZIP es válido eliminamos los archivos temporales sueltos
			unlink($bdSistema);
			unlink($bdSeguridad);

			// Copia externa (rclone). Si falla, el respaldo local sigue siendo
			// válido pero se avisa para que no pase desapercibido.
			$errorNube = $this->subirBackupNube($nombreZip);
			if ($errorNube !== null) {
				$avisos[] = $errorNube;
				error_log('Respaldo: ' . $errorNube);
			}

			$this->ultimoAviso = count($avisos) > 0 ? implode(' ', array_unique($avisos)) : null;
			return true;
		} catch (\Throwable $e) {
			if ($bdSistema && file_exists($bdSistema)) unlink($bdSistema);
			if ($bdSeguridad && file_exists($bdSeguridad)) unlink($bdSeguridad);
			return $e->getMessage();
		}
	}

	/**
	 * Respaldos incremental/diferencial basados en el Binary Log.
	 * Se conserva el comportamiento existente, pero con rutas configurables
	 * y errores claros cuando el Binary Log no está activo.
	 */
	private function respaldarBinlog($tipo, $bdSistema, $bdSeguridad)
	{
		$estadoActual = $this->obtenerEstadoBinlog();

		if (!$estadoActual) {
			throw new \Exception("El Binary Log está desactivado. Active el Binary Log para respaldos incrementales o diferenciales.");
		}

		$checkpoint = ($tipo === 'incremental')
			? $this->obtenerCheckpointIncremental()
			: $this->obtenerCheckpointBinlog();

		if (!$checkpoint && $tipo === 'incremental') {
			$checkpoint = $this->obtenerCheckpointBinlog();
		}

		if (!$checkpoint) {
			throw new \Exception("No existe un checkpoint del respaldo completo. Ejecute primero un respaldo completo.");
		}

		$mysqlbinlog = $this->getEjecutable('mysqlbinlog');
		$binlogDir = $this->getBinlogDir();
		$binlogInicialPath = $binlogDir . DIRECTORY_SEPARATOR . $checkpoint['file'];
		$binlogActualPath = $binlogDir . DIRECTORY_SEPARATOR . $estadoActual['file'];

		$trabajos = [
			$this->dbname => $bdSistema,
			$this->dbsegname => $bdSeguridad,
		];

		foreach ($trabajos as $db => $archivo) {
			$comando = "{$mysqlbinlog} --start-position={$checkpoint['position']} --database={$db} \"{$binlogInicialPath}\"";

			if ($estadoActual['file'] !== $checkpoint['file']) {
				$comando .= " \"{$binlogActualPath}\"";
			}

			$comando .= " > \"{$archivo}\" 2>&1";

			$salida = [];
			$estado = 1;
			exec($comando, $salida, $estado);

			if ($estado !== 0 || !file_exists($archivo) || filesize($archivo) <= 0) {
				throw new \Exception("No se pudo generar el respaldo {$tipo} para " . basename($archivo) . ". " . implode(' ', $salida));
			}
		}

		if ($tipo === 'incremental') {
			$this->guardarCheckpointIncremental($estadoActual['file'], $estadoActual['position']);
		}
	}

	public function getUltimoAviso()
	{
		return $this->ultimoAviso;
	}

	public function traerBds($backupRuta)
	{
		// Buscar respaldos completos (los incrementales/diferenciales no se
		// pueden restaurar solos, necesitan su cadena completa).
		$archivosZip = glob($backupRuta . "full_*.zip");

		if (empty($archivosZip)) {
			$archivosZip = glob($backupRuta . "*.zip");
		}

		if (empty($archivosZip)) {
			return [];
		}

		// Ordenar por fecha de modificación (más reciente primero)
		usort($archivosZip, function ($a, $b) {
			return filemtime($b) - filemtime($a);
		});

		$archivosZipB = [];
		foreach ($archivosZip as $value) {
			$archivosZipB[] = basename($value, ".zip");
		}

		return $archivosZipB;
	}

	public function traerBdsNube($backupRuta)
	{
		// En Windows se usan \ y en Linux se conserva /; antes se convertían
		// todas las rutas y en Linux quedaban inválidas.
		$backupRuta = (PHP_OS_FAMILY === 'Windows')
			? rtrim(str_replace('/', '\\', $backupRuta), '\\')
			: rtrim($backupRuta, '/\\');

		$rclone = $this->getRclonePath();
		$remoto = $this->getRcloneRemote();
		if ($remoto === '') {
			$remoto = 'almacen:/bases';
		}

		$comando = $rclone . ' copy ' . escapeshellarg($remoto) . ' ' . escapeshellarg($backupRuta)
			. ' --include ' . escapeshellarg('*.zip') . ' --ignore-existing -v';
		exec($comando, $output, $status);

		if ($status === 0) {
			return "Descarga completa. Solo se copiaron archivos nuevos.";
		}

		return "Ocurrió un error al descargar los respaldos.";
	}

	public function restaurarBackup($backupRuta, $nombreZip)
	{
		$carpetaDesconp = rtrim($backupRuta, '\\/') . DIRECTORY_SEPARATOR . "desconp" . DIRECTORY_SEPARATOR;

		try {
			// Nunca aceptar rutas relativas/absolutas enviadas por el cliente:
			// solo el nombre del ZIP dentro de la carpeta de respaldos.
			$nombreZip = basename(str_replace('\\', '/', (string)$nombreZip));

			if (substr(strtolower($nombreZip), -4) !== '.zip') {
				$nombreZip .= '.zip';
			}

			$rutaCompletaZip = rtrim($backupRuta, '\\/') . DIRECTORY_SEPARATOR . $nombreZip;

			if (!file_exists($rutaCompletaZip)) {
				return "No existe el archivo ZIP local en la ruta: " . $rutaCompletaZip;
			}

			// Limpiar restos de restauraciones anteriores para no procesar SQL viejos.
			$this->borrarDirectorio($carpetaDesconp);
			if (!mkdir($carpetaDesconp, 0777, true) && !is_dir($carpetaDesconp)) {
				return "No se pudo crear la carpeta temporal de descompresión.";
			}

			// Extraer el ZIP validando que no traiga rutas de escape.
			$zip = new ZipArchive();
			if ($zip->open($rutaCompletaZip) !== TRUE) {
				return "Error al abrir el archivo ZIP local: " . basename($rutaCompletaZip);
			}

			for ($i = 0; $i < $zip->numFiles; $i++) {
				$entrada = $zip->getNameIndex($i);
				if ($entrada === false || strpos($entrada, '..') !== false || preg_match('#^[\\\\/]#', $entrada)) {
					$zip->close();
					return "El archivo ZIP contiene rutas no válidas.";
				}
			}

			if (!$zip->extractTo($carpetaDesconp)) {
				$zip->close();
				return "No se pudo descomprimir el archivo ZIP local.";
			}
			$zip->close();

			// Buscar archivos SQL extraídos
			$archivosSql = glob($carpetaDesconp . "*.sql");
			if (empty($archivosSql)) {
				$this->borrarDirectorio($carpetaDesconp);
				return "No se encontraron archivos SQL dentro del respaldo.";
			}

			// SEPARAR Y FORZAR ORDEN DE RESTAURACIÓN (Seguridad primero)
			$archivoSeguridad = null;
			$archivoPrincipal = null;
			$otrosArchivos = [];

			foreach ($archivosSql as $archiSql) {
				if (strpos($archiSql, 'bdseguri') !== false) {
					$archivoSeguridad = $archiSql;
				} elseif (strpos($archiSql, 'bd_') !== false) {
					$archivoPrincipal = $archiSql;
				} else {
					$otrosArchivos[] = $archiSql;
				}
			}

			$archivosAProcesar = [];
			if ($archivoSeguridad) {
				$archivosAProcesar[] = $archivoSeguridad; // Primero va la seguridad
			}
			if ($archivoPrincipal) {
				$archivosAProcesar[] = $archivoPrincipal; // Luego va la principal
			}
			$archivosAProcesar = array_merge($archivosAProcesar, $otrosArchivos);

			if (empty($archivosAProcesar)) {
				$this->borrarDirectorio($carpetaDesconp);
				return "No se encontraron archivos SQL reconocibles dentro del respaldo.";
			}

			$mysqlBin = $this->getEjecutable('mysql');
			$auth = $this->getAuth();

			foreach ($archivosAProcesar as $archiSql) {
				$bd = (strpos($archiSql, 'bdseguri') !== false) ? $this->dbsegname : $this->dbname;

				// Evita fallos de permisos por DEFINER=root al restaurar con
				// el usuario de aplicación (sin SUPER).
				$this->quitarDefiner($archiSql);

				if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
					// WINDOWS: ejecutamos directamente el SQL sobre la base correspondiente
					$comando = "cmd /c \"\"{$mysqlBin}\" {$auth} --default-character-set=utf8mb4 --init-command=\"SET FOREIGN_KEY_CHECKS=0;\" {$bd} < \"{$archiSql}\" 2>&1\"";
				} else {
					// Linux: usamos SOURCE para ejecutar el archivo SQL
					$comando = "{$mysqlBin} {$auth} --default-character-set=utf8mb4 --force {$bd} -e \"SET FOREIGN_KEY_CHECKS=0; SOURCE {$archiSql}; SET FOREIGN_KEY_CHECKS=1;\" 2>&1";
				}

				$salidaError = [];
				$estado = 1;
				exec($comando, $salidaError, $estado);

				if ($estado !== 0) {
					if (empty($salidaError)) {
						if (!file_exists($archiSql)) {
							$errorConsola = "El archivo SQL temporal no se encuentra en la ruta: " . basename($archiSql);
						} elseif (!is_readable($archiSql)) {
							$errorConsola = "El servidor web no tiene permisos de lectura sobre el archivo: " . basename($archiSql);
						} else {
							$errorConsola = "Error de ejecución en el binario de MySQL.";
						}
					} else {
						$errorConsola = implode(" | ", $salidaError);
					}

					$this->borrarDirectorio($carpetaDesconp);
					return "Error restaurando la base de datos local ({$bd}). Detalle: " . $errorConsola;
				}
			}

			// Limpieza de archivos temporales procesados
			$this->borrarDirectorio($carpetaDesconp);

			return "Restauración exitosa procesada correctamente en la máquina local.";
		} catch (\Throwable $e) {
			$this->borrarDirectorio($carpetaDesconp);
			return $e->getMessage();
		}
	}

	public function verifU()
	{
		try {

			$sql = "SELECT p.nombre AS nombre_personal, p.apellido AS apellido_personal,u.id_usuario, r.id_rol, u.usuario, u.password, r.nombre AS rol FROM segurity.usuario u INNER JOIN segurity.rol r ON u.id_rol = r.id_rol INNER JOIN bd.personal p ON p.usuario = u.id_usuario WHERE u.usuario = :usuario AND u.estado = 'ACT' AND r.nombre = 'Superadmin' ;";
			$this->setSQL($sql);
			$resultado = $this->search(["usuario" => $this->getUsuario()], false);

			if ($resultado) {
				// Obtenemos el hash(el resultado de una función matemática(también se puede definir cómo, una huella digital)) de la contraseña almacenada
				$hashAlmacenado = $resultado['password'];
				$password = $this->getPassword();
				// Verificamos si la contraseña ingresada coincide con el hash(también llamada, huella digital)
				if (password_verify($password, $hashAlmacenado)) {
					return $resultado;
				} else {
					// Contraseña incorrecta
					return false;
				}
			} else {
				// Usuario no encontrado o inactivo
				return false;
			}
		} catch (\Exception $e) {
			return $e->getMessage();
		}
	}

	public function getUsuario()
	{
		return $this->usuario;
	}

	public function getPassword()
	{
		return $this->passwordU;
	}

	public function setPassword($password)
	{
		$this->passwordU = $password;
	}

	public function setUsuario($usuario)
	{
		if (!preg_match("/^[a-zA-Z0-9._-]{8,16}$/", $usuario)) {
			throw new \InvalidArgumentException("El usuario esta mal escrito.");
		}
		$this->usuario = $usuario;
	}
}
