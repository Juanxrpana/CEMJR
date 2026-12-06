<?php
// Verifica que el esquema quede reproducible: usuario único, vistas invoker,
// hospitalización decimal y registro de migraciones.

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../src/config/config.php';

use App\modelos\Db;

$fallos = 0;
$pruebas = 0;

function check(bool $ok, string $mensaje, string $detalle = ''): void
{
    global $fallos, $pruebas;
    $pruebas++;
    if ($ok) {
        printf("  ok: %s\n", $mensaje);
        return;
    }
    $fallos++;
    printf("  FALLO: %s%s\n", $mensaje, $detalle !== '' ? " — $detalle" : '');
}

$pdo = (new Db())->connectionSistema();

try {
    echo "\n=== VPS-3.2: usuario único ===\n";

    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = 'segurity' AND TABLE_NAME = 'usuario'
           AND COLUMN_NAME = 'usuario' AND NON_UNIQUE = 0"
    );
    check((int)$stmt->fetchColumn() > 0, 'existe un índice único sobre usuario.usuario');

    $pdo->beginTransaction();
    $duplicado = false;
    try {
        $pdo->exec(
            "INSERT INTO segurity.usuario
                (id_usuario, id_rol, imagen, usuario, correo, password, estado)
             VALUES (999999, 8, 'x.png', 'WDaniel123', 'dup@example.com', 'x', 'ACT')"
        );
    } catch (PDOException $e) {
        $duplicado = ((int)($e->errorInfo[1] ?? 0) === 1062);
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
    check($duplicado, 'un usuario duplicado produce el error 1062');

    echo "\n=== DB-03: vistas SQL SECURITY INVOKER ===\n";

    $vistas = $pdo->query(
        "SELECT TABLE_NAME, SECURITY_TYPE FROM information_schema.VIEWS
         WHERE TABLE_SCHEMA = 'bd'"
    )->fetchAll(PDO::FETCH_ASSOC);

    check(!empty($vistas), 'hay vistas en bd');
    foreach ($vistas as $vista) {
        check(
            ($vista['SECURITY_TYPE'] ?? '') === 'INVOKER',
            'la vista ' . $vista['TABLE_NAME'] . ' usa SQL SECURITY INVOKER'
        );
    }

    echo "\n=== DB-06: hospitalización decimal ===\n";

    $columnas = $pdo->query(
        "SELECT COLUMN_NAME, DATA_TYPE, NUMERIC_PRECISION, NUMERIC_SCALE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = 'bd' AND TABLE_NAME = 'hospitalizacion'
           AND COLUMN_NAME IN ('total','total_MoEx','precio_horas','precio_horas_MoEx')
         ORDER BY COLUMN_NAME"
    )->fetchAll(PDO::FETCH_ASSOC);

    check(count($columnas) === 4, 'las cuatro columnas existen');
    foreach ($columnas as $columna) {
        check(
            $columna['DATA_TYPE'] === 'decimal'
            && (int)$columna['NUMERIC_PRECISION'] === 12
            && (int)$columna['NUMERIC_SCALE'] === 2,
            $columna['COLUMN_NAME'] . ' es DECIMAL(12,2)'
        );
    }

    echo "\n=== DB-SCHEMA: registro de migraciones ===\n";

    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = 'bd' AND TABLE_NAME = 'schema_migrations'"
    );
    check((int)$stmt->fetchColumn() === 1, 'existe schema_migrations');

    foreach (['012_usuario_unique.sql', '013_vistas_security_invoker.sql', '014_hospitalizacion_decimal.sql', '015_schema_migrations.sql'] as $migracion) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM bd.schema_migrations WHERE migracion = :m');
        $stmt->execute(['m' => $migracion]);
        check((int)$stmt->fetchColumn() === 1, 'está registrada ' . $migracion);
    }

    echo "\n=== Dumps coherentes ===\n";

    $bdSql = file_get_contents(__DIR__ . '/../database/bd.sql');
    $seguridadSql = file_get_contents(__DIR__ . '/../database/segurity.sql');

    check(
        strpos($bdSql, '`precio_horas` decimal(12,2)') !== false,
        'bd.sql usa DECIMAL para hospitalización'
    );
    check(
        strpos($bdSql, 'DEFINER=`root`@`localhost` SQL SECURITY DEFINER') === false,
        'bd.sql no deja vistas con DEFINER root + SECURITY DEFINER'
    );
    check(
        strpos($seguridadSql, 'ADD UNIQUE KEY `usuario` (`usuario`)') !== false,
        'segurity.sql incluye UNIQUE(usuario)'
    );
} finally {
    // No dejar transacciones abiertas.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "\n=== Comprobacion final ===\n";
printf("\n%d pruebas, %d fallos\n", $pruebas, $fallos);
exit($fallos === 0 ? 0 : 1);
