<?php
// config.php
// define es para hacer una constante global
define('host_cos', $_ENV['DB_HOST']);
define('user_cos', $_ENV['DB_USER']);
define('pass_cos', $_ENV['DB_PASS']);
define('dbsegname_cos', $_ENV['DB_NAME_SEGURITY']);
define('dbname_cos', $_ENV['DB_NAME']);

// TLS opcional para la conexión PDO. En local puede quedar vacío; en el VPS
// se configura DB_SSL_CA (y opcionalmente cert/key) en el .env.
define('db_ssl_ca', trim((string)($_ENV['DB_SSL_CA'] ?? '')));
define('db_ssl_cert', trim((string)($_ENV['DB_SSL_CERT'] ?? '')));
define('db_ssl_key', trim((string)($_ENV['DB_SSL_KEY'] ?? '')));
define('db_ssl_verify', filter_var($_ENV['DB_SSL_VERIFY'] ?? true, FILTER_VALIDATE_BOOLEAN));

define('passwordResp_cos', $_ENV['PASSWORD_RESP']);

// Ruta de respaldos. En producción basta con cambiar BACKUP_DIR en el .env.
// Si no se define o está vacía, se usa la carpeta histórica del proyecto.
$backupDirConfig = $_ENV['BACKUP_DIR'] ?? getenv('BACKUP_DIR');
if (empty($backupDirConfig)) {
	$backupDirConfig = __DIR__ . DIRECTORY_SEPARATOR . 'backups';
} else {
	$backupDirConfig = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $backupDirConfig);
	$esRutaAbsoluta = preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/])/', $backupDirConfig);
	if (!$esRutaAbsoluta) {
		$backupDirConfig = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $backupDirConfig;
	}
}
define('BACKUP_DIR_COS', rtrim($backupDirConfig, '\\/'));

// Tamaño máximo para un respaldo importado desde el navegador.
// Se puede ajustar con BACKUP_UPLOAD_MAX_MB en el .env.
$backupUploadMb = (int)($_ENV['BACKUP_UPLOAD_MAX_MB'] ?? 256);
define('BACKUP_UPLOAD_MAX_BYTES', max(1, $backupUploadMb) * 1024 * 1024);

// Límites de seguridad para inspeccionar un ZIP antes de restaurarlo.
define('BACKUP_UNZIP_MAX_BYTES', 1024 * 1024 * 1024); // 1 GB descomprimido
define('BACKUP_ZIP_MAX_ENTRIES', 100);
define('BACKUP_ZIP_MAX_RATIO', 200);

// Tasa de impuesto aplicada a los insumos que tienen IVA activo (insumo.iva = 1).
// Fuente unica de verdad: la usan el calculo del front (meta tag), el del modelo
// y el comprobante, para que nunca se desincronicen.
define('TASA_IMPUESTO', isset($_ENV['IVA_TASA']) && is_numeric($_ENV['IVA_TASA'])
	? (float)$_ENV['IVA_TASA']
	: 0.16);