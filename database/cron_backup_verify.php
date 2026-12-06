<?php
// cron_backup_verify.php
//
// Verifica que los respaldos locales coincidan con la copia externa de rclone.
// No se conecta a MySQL: puede ejecutarse aunque la base esté caída.
//
// Uso:
//   php database/cron_backup_verify.php
//
// Requiere en .env:
//   RCLONE_REMOTE=almacen
//   RCLONE_BACKUP_PATH=/bases
//   BACKUP_DIR=/ruta/a/respaldos   (opcional, por defecto src/config/backups)

$baseDir = __DIR__ . '/..';

if (php_sapi_name() !== 'cli') {
    die("Acceso denegado. Este script solo puede ejecutarse desde la terminal.");
}

require_once $baseDir . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable($baseDir);
$dotenv->safeLoad();

$remoto = trim((string)($_ENV['RCLONE_REMOTE'] ?? getenv('RCLONE_REMOTE') ?? ''));
$rutaRemota = trim((string)($_ENV['RCLONE_BACKUP_PATH'] ?? getenv('RCLONE_BACKUP_PATH') ?? '/bases'));
$backupDir = trim((string)($_ENV['BACKUP_DIR'] ?? getenv('BACKUP_DIR') ?? ''));

if ($backupDir === '') {
    $backupDir = $baseDir . '/src/config/backups';
}
$backupDir = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $backupDir), DIRECTORY_SEPARATOR);

if ($remoto === '') {
    fwrite(STDERR, "ERROR: RCLONE_REMOTE no está configurado en .env.\n");
    exit(1);
}

if (strpos($remoto, ':') === false) {
    $remoto = rtrim($remoto, ':') . ':/' . trim($rutaRemota, '/');
}

if (!is_dir($backupDir)) {
    fwrite(STDERR, "ERROR: no existe la carpeta de respaldos: $backupDir\n");
    exit(1);
}

$rclone = trim((string)($_ENV['RCLONE_PATH'] ?? getenv('RCLONE_PATH') ?? ''));
if ($rclone === '') {
    $rclone = 'rclone';
}

$comando = escapeshellarg($rclone)
    . ' check ' . escapeshellarg($backupDir)
    . ' ' . escapeshellarg($remoto)
    . ' --include ' . escapeshellarg('*.zip')
    . ' --size-only 2>&1';

$salida = [];
$estado = 1;
exec($comando, $salida, $estado);

if ($estado === 0) {
    echo "OK: los respaldos locales coinciden con la copia externa ($remoto).\n";
    exit(0);
}

echo "ERROR: la copia externa no coincide o no está disponible ($remoto).\n";
echo implode("\n", $salida) . "\n";
exit(1);
