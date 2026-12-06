<?php

//resuelve la tasa de cambio vigente para el sistema.
//
// Fuente de verdad: la tabla `tasa_cambio`. El servidor la obtiene de la API
// oficial o la fija un supervisor; el navegador NUNCA puede imponerla. La
// sesión solo se usa como caché y compatibilidad cuando no hay base de datos
// disponible (por ejemplo, pruebas de CLI aisladas).

if (!function_exists('tasaCambioActual')) {
    /**
     * Conexión PDO a la base principal, o null si no está configurada.
     * No usa Db::connectionSistema() para no terminar el proceso con die()
     * cuando la BD no está disponible (CLI, migraciones pendientes, tests).
     */
    function tasaConexionBd(): ?\PDO
    {
        static $pdo = false; // false = todavía no se intentó
        if ($pdo !== false) {
            return $pdo instanceof \PDO ? $pdo : null;
        }

        $pdo = null;

        if (
            !defined('host_cos') || !defined('dbname_cos')
            || !defined('user_cos') || !defined('pass_cos')
        ) {
            return null;
        }

        try {
            $pdo = new \PDO(
                'mysql:host=' . host_cos . ';dbname=' . dbname_cos . ';charset=utf8mb4',
                user_cos,
                pass_cos,
                [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_TIMEOUT            => 3,
                ]
            );
        } catch (\Throwable $e) {
            error_log('Tasa de cambio: no se pudo conectar a la base (' . $e->getMessage() . ')');
            $pdo = null;
        }

        return $pdo;
    }

    /** Tasa oficial guardada para una fecha, o null si no existe. */
    function tasaOficialGuardada(\PDO $pdo, string $fecha): ?array
    {
        try {
            $stmt = $pdo->prepare(
                'SELECT tasa, origen, id_usuario FROM tasa_cambio WHERE fecha = :fecha LIMIT 1'
            );
            $stmt->execute(['fecha' => $fecha]);
            $fila = $stmt->fetch();
            return is_array($fila) ? $fila : null;
        } catch (\Throwable $e) {
            error_log('Tasa de cambio: no se pudo leer la tasa oficial (' . $e->getMessage() . ')');
            return null;
        }
    }

    /** Inserta o actualiza la tasa oficial del día. Devuelve true si guardó. */
    function tasaOficialGuardar(
        \PDO $pdo,
        string $fecha,
        float $tasa,
        string $origen = 'API',
        ?int $idUsuario = null
    ): bool {
        if ($tasa <= 0) {
            return false;
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tasa_cambio (fecha, tasa, origen, id_usuario)
                 VALUES (:fecha, :tasa, :origen, :id_usuario)
                 ON DUPLICATE KEY UPDATE
                    tasa = VALUES(tasa),
                    origen = VALUES(origen),
                    id_usuario = VALUES(id_usuario)'
            );
            $stmt->execute([
                'fecha'      => $fecha,
                'tasa'       => round($tasa, 4),
                'origen'     => $origen === 'MANUAL' ? 'MANUAL' : 'API',
                'id_usuario' => $idUsuario,
            ]);
            return true;
        } catch (\Throwable $e) {
            error_log('Tasa de cambio: no se pudo guardar la tasa oficial (' . $e->getMessage() . ')');
            return false;
        }
    }

    /** Última tasa oficial registrada (para no quedarse en 0 si la API falla). */
    function tasaUltimaGuardada(\PDO $pdo): float
    {
        try {
            $stmt = $pdo->query('SELECT tasa FROM tasa_cambio ORDER BY fecha DESC LIMIT 1');
            $valor = $stmt->fetchColumn();
            return is_numeric($valor) ? (float)$valor : 0.0;
        } catch (\Throwable $e) {
            error_log('Tasa de cambio: no se pudo leer la última tasa (' . $e->getMessage() . ')');
            return 0.0;
        }
    }

    /**
     * Tasa oficial del día, resuelta SIEMPRE en el servidor.
     *
     * Orden:
     *   1. La fila de hoy en `tasa_cambio`.
     *   2. La API oficial (y se persiste).
     *   3. La última tasa oficial guardada (mejor un valor viejo que 0).
     *
     * No lee $_SESSION: esa era la vía por la que el navegador podía imponer
     * una tasa y el servidor la trataba como oficial.
     */
    function tasaOficialDelDia(): float
    {
        static $oficial = null;
        if ($oficial !== null) {
            return $oficial;
        }

        $hoy = date('Y-m-d');
        $pdo = tasaConexionBd();

        if ($pdo !== null) {
            $fila = tasaOficialGuardada($pdo, $hoy);
            if ($fila !== null && (float)$fila['tasa'] > 0) {
                return $oficial = (float)$fila['tasa'];
            }

            $deInternet = tasaDesdeApi();
            if ($deInternet > 0) {
                tasaOficialGuardar($pdo, $hoy, $deInternet, 'API', null);
                return $oficial = $deInternet;
            }

            $ultima = tasaUltimaGuardada($pdo);
            if ($ultima > 0) {
                error_log('Tasa de cambio: la API no respondió; se usa la última oficial (' . $ultima . ')');
                return $oficial = $ultima;
            }

            error_log('Tasa de cambio: no hay tasa oficial guardada para ' . $hoy);
            return $oficial = 0.0;
        }

        // Sin BD disponible: se consulta la API directamente. No se confía en
        // la sesión para cálculos de facturación.
        $deInternet = tasaDesdeApi();
        return $oficial = $deInternet > 0 ? $deInternet : 0.0;
    }

    /**
     * Devuelve la tasa vigente (Bs por dólar). Nunca lanza ni devuelve null.
     *
     * Con base de datos usa la tasa oficial persistida. La sesión queda como
     * caché informativa y como respaldo únicamente cuando no hay BD.
     */
    function tasaCambioActual(): float
    {
        static $resuelta = null;
        if ($resuelta !== null) {
            return $resuelta;
        }

        $hoy = date('Y-m-d');
        $pdo = tasaConexionBd();

        if ($pdo !== null) {
            $oficial = tasaOficialDelDia();
            if ($oficial > 0) {
                $_SESSION['dolar'] = $oficial;
                $_SESSION['dolar_fecha'] = $hoy;
                return $resuelta = $oficial;
            }

            // Con BD disponible no se acepta una tasa de sesión: si no hay
            // tasa oficial, es mejor fallar de forma controlada que cobrar
            // con un valor impuesto desde el navegador.
            return $resuelta = 0.0;
        }

        // Compatibilidad para entornos sin BD (CLI/tests aislados).
        $enSesion = isset($_SESSION['dolar']) ? (float)$_SESSION['dolar'] : 0.0;
        $fechaSesion = $_SESSION['dolar_fecha'] ?? '';

        if ($enSesion > 0 && $fechaSesion === $hoy) {
            return $resuelta = $enSesion;
        }

        $deInternet = tasaDesdeApi();

        if ($deInternet > 0) {
            $_SESSION['dolar'] = $deInternet;
            $_SESSION['dolar_fecha'] = $hoy;
            return $resuelta = $deInternet;
        }

        if ($enSesion > 0) {
            error_log("Tasa de cambio: la API no respondió, se usa la de $fechaSesion ($enSesion)");
            return $resuelta = $enSesion;
        }

        error_log('Tasa de cambio: no se pudo obtener el valor del día');
        return $resuelta = 0.0;
    }

    /**
     * Consulta la tasa a la API de terceros.
     *
     * @return float 0 si no se pudo obtener.
     */
    function tasaDesdeApi(): float
    {
        $url = 'https://ve.dolarapi.com/v1/dolares/oficial';

        if (!function_exists('curl_init')) {
            return tasaDesdeApiConStream();
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,   // no dejar la página colgada
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'CEM-Jehova-Rafa/1.0',
        ]);

        $cuerpo = curl_exec($ch);
        $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($cuerpo === false || $codigo !== 200) {
            return 0.0;
        }

        return tasaDesdeRespuesta($cuerpo);
    }

    /** Alternativa sin cURL, por si el servidor no lo tiene habilitado. */
    function tasaDesdeApiConStream(): float
    {
        $contexto = stream_context_create([
            'http' => [
                'timeout'       => 3,
                'ignore_errors' => true,
                'user_agent'    => 'CEM-Jehova-Rafa/1.0',
            ],
        ]);

        $cuerpo = @file_get_contents(
            'https://ve.dolarapi.com/v1/dolares/oficial',
            false,
            $contexto
        );

        if ($cuerpo === false) {
            return 0.0;
        }

        return tasaDesdeRespuesta($cuerpo);
    }

    /** Extrae la tasa de la respuesta JSON de la API. */
    function tasaDesdeRespuesta(string $json): float
    {
        $datos = json_decode($json, true);
        if (!is_array($datos)) {
            return 0.0;
        }

        // La API devuelve "promedio"; algunos días puede venir null en
        // compra/venta, por eso se acepta cualquiera de los tres campos.
        foreach (['promedio', 'venta', 'compra'] as $campo) {
            $valor = $datos[$campo] ?? null;
            if (is_numeric($valor) && (float)$valor > 0) {
                return round((float)$valor, 2);
            }
        }

        return 0.0;
    }

    /** Fecha en que se obtuvo la tasa de la sesión ('' si no hay). */
    function fechaTasaActual(): string
    {
        return $_SESSION['dolar_fecha'] ?? '';
    }
}
