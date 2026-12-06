<?php

namespace App\config;

use App\modelos\ModeloPermisos;
use App\modelos\ModeloUsuarios;
use App\modelos\ModeloBitacora;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

use function PHPUnit\Framework\equalTo;

function noigual($value1, $value2)
{
    return !($value1 == $value2);
}

class Rutas
{
    private $url, $partes, $controlador, $modelo, $equivalentes;
    private $rateLimit;

    public function __construct($url)
    {
        //configuracion de cookies seguras
        $isLocal = ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1');
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_set_cookie_params([
            'secure' => $https,
            'lifetime' => 0,               // hasta cerrar navegador
            'path' => '/',
            'domain' => $_SERVER['HTTP_HOST'] ?? 'localhost',
            'httponly' => true,            // no accesible desde JavaScript
            'samesite' => 'Strict'         // previene CSRF a nivel de cookie
        ]);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Garantiza CSRF en sesiones creadas antes de este cambio o que
        // perdieron el token. Sin esto, el meta csrf-token sale vacío y los
        // POST de mantenimiento fallan con "Token CSRF inválido".
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }

        $this->rateLimit = new RateLimiter();
        $this->url = $url;
        $this->modelo = new ModeloPermisos();
        $this->equivalentes = require_once __DIR__ . "/../../src/config/equivalencias.php";
    }

    /* método que utilizamos para gestionar las rutas de todo nuestro sistema */
    public function gestionarRutas()
    {
        $file = false;
        $ip = $_SERVER['REMOTE_ADDR'];
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        //validacion rate limit
        $this->rateLimit->setIP($ip);
        // $rateLimit->setEndpoind($metodo);
        // $rateLimit->setLimitePeticiones();

        // pero si la peticion es para un archivo
        $accept_files_extensions = ["css", "js", "png", "jpg", "jpeg", "gif", "svg", "ico"];
        if (in_array(pathinfo($this->url, PATHINFO_EXTENSION), $accept_files_extensions)) {
            $file = true;
        } else if ($this->rateLimit->evaluarLimiteDB()) {
            header("HTTP/1.1 429 Too Many Requests");
            // header("location: /IniciarSesion/error");
            die("Too Many Requests");
        }


        $this->partes = explode("/", $this->url);
        if (strpos($this->url, ".php") !== false) {
            header("location: /IniciarSesion");
            exit;
        }

        $this->controlador = ucfirst($this->partes[0] ?? '');
        $metodo = $this->partes[1] ?? '';
        $parametro = "";
        // La administración de permisos forma parte del módulo Roles.
        $modulo = $this->controlador === 'Permisos' ? 'Roles' : $this->controlador;


        if (isset($this->partes[2])) {
            for ($i = 2; $i < count($this->partes); $i++) {
                $parametro .= $this->partes[$i] . ",";
            }
            $parametro = trim($parametro, ",");
            $parametro = explode(",", $parametro);
        }

        $this->controlador = "Controller" . $this->controlador;
        $apiCitas = $this->controlador === 'ControllerCitas'
            && !in_array($metodo, ['citas', 'citasHoy', 'citasRealizadas'], true);

        $directorio = __DIR__ . "/../../src/controllers/" . $this->controlador . ".php";
        if (!file_exists($directorio)) {
            header("location: /IniciarSesion/mostrarIniciarSesion");
            die("Directorio no encontrado");
        }

        require_once $directorio;

        if (!function_exists($metodo)) {
            if ($apiCitas) {
                $this->responderErrorApiCitas(404, 'La ruta solicitada no existe.');
            }
            header("location: /IniciarSesion/mostrarIniciarSesion");
            die("Método no encontrado");
        }

        // La ejecución de los métodos del controlador se valida más abajo.

        if (in_array($this->controlador, ["ControllerIniciarSesion", "ControllerRecuperarContr"])) {
            call_user_func($metodo, $parametro ?? []);
            return;
        }

        // APP MÓVIL (INTERCEPTOR JWT)............................
        $headers = apache_request_headers();
        // Captura el header sin importar si viene como Authorization, authorization o por las variables globales de servidor
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;

        // Detecta si la ruta solicitada es un endpoint pensado para la app móvil
        $esRutaMovil = str_ends_with($metodo, 'Apk');

        if (isset($authHeader)) {
            // Un JWT solo puede acceder a endpoints explícitamente móviles.
            if (!$esRutaMovil) {
                if (ob_get_length()) ob_clean();
                header("Content-Type: application/json; charset=utf-8");
                http_response_code(401);
                echo json_encode([
                    'ok' => false,
                    'error' => 'El token móvil no es válido para esta ruta.'
                ]);
                exit;
            }

            $token = str_replace('Bearer ', '', $authHeader);

            try {
                // HS256
                $secrtJWT = $_ENV['JWT_SECRET'];
                $datosToken = \Firebase\JWT\JWT::decode($token, new Key($secrtJWT, 'HS256'));

                $_SESSION['id_usuario'] = $datosToken->id_usuario;
                //  Asegurar mapeo correcto del ID de Rol desde el objeto JWT
                $_SESSION['id_rol'] = $datosToken->id_rol ?? ($datosToken->rol ?? null);
                // Datos del personal para saber si el usuario es doctor y limitar
                // sus consultas a su propia agenda (misma logica que la web).
                $_SESSION['id_personal'] = $datosToken->id_personal ?? null;
                $_SESSION['rol'] = $datosToken->rol ?? null;
                $_SESSION['nombre'] = $datosToken->nombre ?? null;
                $_SESSION['apellido'] = $datosToken->apellido ?? null;
                $_SESSION['usuario'] = $datosToken->usuario ?? null;
            } catch (\Exception $e) {
                if (ob_get_length()) ob_clean();
                header("Content-Type: application/json; charset=utf-8");
                http_response_code(401);
                echo json_encode([
                    'ok' => false,
                    'error' => 'Sesión móvil expirada o inválida. Por favor, vuelva a ingresar sus credenciales en la App.'
                ]);
                exit;
            }

            // Auditoría móvil centralizada: una fila por llamada autenticada.
            $this->registrarBitacoraMovil($metodo);

            // Misma validación de permisos que usa la web (ModeloPermisos).
            $this->validarPermisoMovil($this->controlador, $metodo);

            call_user_func($metodo, $parametro ?? []);
            exit;
        } elseif ($esRutaMovil) {
            // Ruta pensada para la app móvil, pero llegó sin ningún token, responde JSON, no HTML
            if (ob_get_length()) ob_clean();
            header("Content-Type: application/json; charset=utf-8");
            http_response_code(401);
            echo json_encode([
                'ok' => false,
                'error' => 'No autenticado. Por favor, inicie sesión en la App.'
            ]);
            exit;
        }
        // VISTAS WEB............. 
        // Corregida sintaxis de validación de sesión activa
        // if (session_status() !== PHP_SESSION_ACTIVE) {
        //     echo "Session no iniciada";
        //     return;
        // } Otra vez, esto esta en el construct, por Dios


        $sessionId = session_id();
        $this->rateLimit->setSessionId($sessionId);

        if (!$file && $this->rateLimit->evaluar_rate_limit_by_user()) {
            $segmentosRuta = explode('/', trim((string)$this->url, '/'));
            $rutaApiCitas = isset($segmentosRuta[1])
                && ucfirst($segmentosRuta[0]) === 'Citas'
                && !in_array($segmentosRuta[1], ['citas', 'citasHoy', 'citasRealizadas'], true);
            if ($rutaApiCitas) {
                $this->responderErrorApiCitas(429, 'Demasiadas peticiones. Por favor, intente más tarde.');
            }
            http_response_code(429);
            echo json_encode(['error' => 'Demasiadas peticiones. Por favor, intente más tarde.']);
            exit;
        }

        if (isset($_SESSION["id_usuario"]) && $_SESSION["id_usuario"] != '') {
            $modelo_u = new ModeloUsuarios(true);
            $modelo_u->setIdUsuario((int)$_SESSION["id_usuario"]);
            $us = $modelo_u->datosSesionWeb();

            $tokenSesion = (string)($_SESSION["token_de_session"] ?? '');
            $tokenBd     = is_array($us) ? (string)($us["token"] ?? '') : '';

            // Usuario inactivo/bloqueado, sin token o con un token distinto:
            // la sesión ya no sirve. Se destruye y se detiene la ejecución para
            // que el controlador no llegue a ejecutarse.
            if (
                !is_array($us)
                || $tokenBd === ''
                || $tokenSesion === ''
                || !hash_equals($tokenBd, $tokenSesion)
            ) {
                $this->invalidarSesionWeb('token inválido o usuario sin acceso', $apiCitas);
            }

            // El rol puede haber cambiado desde el inicio de sesión: se
            // refresca en cada petición para que los permisos sean los actuales.
            if (!empty($us["id_rol"])) {
                $_SESSION["id_rol"] = $us["id_rol"];
            }
            if (!empty($us["rol"])) {
                $_SESSION["rol"] = $us["rol"];
            }
        }
        if ($this->controlador == "ControllerInicio" || $this->controlador == "ControllerPerfil" || $this->controlador == "ControllerApi" || $this->controlador == "ControllerBitacora" || $this->controlador == "ControllerChat") {
            call_user_func($metodo, $parametro ?? []);
            return;
        }

        if (empty($_SESSION['id_rol'])) {
            $this->invalidarSesionWeb('sesión sin rol asignado', $apiCitas);
        }

        $permiso = $this->equivalentes[$metodo] ?? $metodo;
        $this->modelo->setIdRol($_SESSION['id_rol']);
        $this->modelo->setPermiso($permiso);
        $this->modelo->setModulo($modulo);

        $id_modulo = $this->modelo->returnIdModule();

        if (!$id_modulo) {
            if ($apiCitas) {
                $this->responderErrorApiCitas(403, 'No tiene permiso para esta función.');
            }
            header("location:  /Inicio/inicio/permiso");
            die("Módulo no encontrado");
        }

        $this->modelo->setIdModulo($id_modulo);

        $permitido = $this->modelo->gestionarPermisos();

        if (!$permitido) {
            if ($apiCitas) {
                $this->responderErrorApiCitas(403, 'No tiene permiso para esta función.');
            }
            header("location:  /Inicio/inicio/permiso");
            die("Permiso denegado");
        }

        //  Ejecución final para peticiones web tradicionales
        call_user_func($metodo, $parametro ?? []);
    }

    /**
     * Destruye la sesión web actual, borra la cookie y redirige al inicio.
     * Siempre termina la petición para que el controlador no se ejecute.
     */
    private function invalidarSesionWeb(string $motivo = '', bool $responderJson = false): void
    {
        if ($motivo !== '') {
            error_log('Sesión web invalidada: ' . $motivo);
        }

        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    [
                        'expires'  => time() - 42000,
                        'path'     => $params['path'] ?? '/',
                        'domain'   => $params['domain'] ?? '',
                        'secure'   => (bool)($params['secure'] ?? false),
                        'httponly' => (bool)($params['httponly'] ?? true),
                        'samesite' => $params['samesite'] ?? 'Strict',
                    ]
                );
            }
            session_destroy();
        }

        if ($responderJson) {
            $this->responderErrorApiCitas(401, 'La sesión expiró. Inicie sesión nuevamente.');
        }

        header('Location: /');
        exit;
    }

    private function responderErrorApiCitas(int $status, string $mensaje): void
    {
        if (ob_get_length()) {
            ob_clean();
        }

        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        echo json_encode(['ok' => false, 'data' => null, 'error' => $mensaje]);
        exit;
    }

    /**
     * Registra una llamada móvil autenticada en segurity.bitacora.
     * Los datos nuevos (endpoint, IP, User-Agent y usuario) se guardan dentro
     * del campo existente `actividad`; no se modifica el esquema SQL.
     */
    private function registrarBitacoraMovil(string $metodo): void
    {
        try {
            $idUsuario = (int)($_SESSION['id_usuario'] ?? 0);
            if ($idUsuario <= 0) {
                return;
            }

            $tabla = preg_replace('/^Controller/', '', $this->controlador) ?: 'api_movil';
            $tabla = substr($tabla, 0, 30);

            $endpoint = '/' . ltrim((string)$this->url, '/');
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
            $usuario = (string)($_SESSION['usuario'] ?? '');

            $actividad = sprintf(
                'Acceso móvil | endpoint=%s | ip=%s | ua=%s | usuario=%s | metodo=%s',
                $endpoint,
                $ip,
                $ua,
                $usuario,
                $metodo
            );

            $bitacora = new ModeloBitacora();
            $bitacora->setId_usuario($idUsuario);
            $bitacora->setTabla($tabla);
            $bitacora->setActividad($actividad);
            $bitacora->insertarBitacora($idUsuario);
        } catch (\Throwable $e) {
            error_log('No se pudo registrar la bitácora móvil: ' . $e->getMessage());
        }
    }

    /**
     * Aplica a las rutas móviles la misma validación de rol/módulo/permiso
     * que la web hace con ModeloPermisos.
     */
    private function validarPermisoMovil(string $controlador, string $metodo): void
    {
        $modulo = $this->moduloPermisoMovil($controlador, $metodo);
        if ($modulo === null) {
            // Inicio, Perfil, Api, Bitacora y Chat no exigen permiso de módulo
            // en la web. Permisos/permisosApk tampoco: es el bootstrap que
            // entrega al usuario los permisos de su propio rol.
            return;
        }

        if (empty($_SESSION['id_rol'])) {
            $this->denegarPermisoMovil('Sesión sin rol asignado.');
        }

        try {
            $this->modelo->setIdRol((string)$_SESSION['id_rol']);
            $this->modelo->setPermiso($this->permisoMovil($metodo));
            $this->modelo->setModulo($modulo);

            $idModulo = $this->modelo->returnIdModule();
            if (!$idModulo) {
                $this->denegarPermisoMovil('Módulo no encontrado.');
            }

            $this->modelo->setIdModulo($idModulo);
            $permitido = $this->modelo->gestionarPermisos();
        } catch (\Throwable $e) {
            // Ante datos de rol inválidos o fallo de consulta se niega el acceso.
            $permitido = false;
        }

        if (!$permitido) {
            $this->denegarPermisoMovil('No tiene permiso para esta función.');
        }
    }

    /**
     * Módulo cuyo permiso protege cada endpoint móvil. Null = sin restricción
     * de módulo, igual que en la web.
     */
    private function moduloPermisoMovil(string $controlador, string $metodo): ?string
    {
        if ($controlador === 'ControllerCitas') {
            return 'Citas';
        }

        if ($controlador === 'ControllerHospitalizacion') {
            return 'Hospitalizacion';
        }

        if (
            $controlador === 'ControllerInicio'
            && in_array($metodo, ['especialidadesApk', 'sintomasApk'], true)
        ) {
            return 'Estadisticas';
        }

        return null;
    }

    /**
     * Permiso requerido por el método móvil. Los endpoints móviles con módulo
     * son de solo lectura, así que el valor por defecto es `consultar`; si
     * algún método se declara en equivalencias.php, se respeta ese valor.
     */
    private function permisoMovil(string $metodo): string
    {
        $validos = ['consultar', 'guardar', 'editar', 'eliminar'];
        $equivalente = $this->equivalentes[$metodo] ?? null;

        return in_array($equivalente, $validos, true) ? $equivalente : 'consultar';
    }

    private function denegarPermisoMovil(string $mensaje): void
    {
        if (ob_get_length()) ob_clean();
        header("Content-Type: application/json; charset=utf-8");
        http_response_code(403);
        echo json_encode(Cifrado::cifrarRespuesta([
            'ok' => false,
            'error' => $mensaje,
        ]));
        exit;
    }
}



/*
 * Modo de desarrollo vs producción.
 *
 * Con display_errors=1 cualquier excepción no controlada muestra la traza
 * completa al usuario, incluyendo rutas de archivos y estructura interna. En el
 * módulo de facturación los errores se manejan con try/catch y responden JSON,
 * por lo que solo se registra en el log del servidor.
 *
 * Para depurar en local: APP_ENV=local en el archivo .env.
 */
$esProduccion = (($_ENV['APP_ENV'] ?? 'production') !== 'local');

ini_set('display_errors', $esProduccion ? '0' : '1');
ini_set('display_startup_errors', $esProduccion ? '0' : '1');
error_reporting(E_ALL);
ini_set('log_errors', 1);
