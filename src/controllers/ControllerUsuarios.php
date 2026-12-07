<?php

use App\modelos\ModeloUsuarios;
use App\modelos\ModeloDoctores;
use App\modelos\ModeloBitacora;
use App\modelos\ModeloInicioSesion;
use App\modelos\ModeloRecuperarContr;
use App\modelos\ModeloSanetizarJSON;
use App\modelos\ModeloRoles;



/**
 * Devuelve los datos básicos (incluido el rol) de un usuario por id.
 * Se usa para aplicar las guardas de rol antes de editar o bloquear.
 */
function usuariosDatosObjetivo(int $idUsuario): array
{
    $modelo = new ModeloUsuarios();
    $modelo->setIdUsuario($idUsuario);
    $datos = $modelo->buscar_por_id();

    return is_array($datos) ? $datos : [];
}

/**
 * Lee el rol enviado por POST y lo deshashea.
 * Devuelve null cuando no se envió rol (edición sin cambio de rol).
 */
function usuariosRolDesdePost(): ?int
{
    if (!isset($_POST['id_rol']) || $_POST['id_rol'] === '') {
        return null;
    }

    if (!is_string($_POST['id_rol'])) {
        throw new \InvalidArgumentException('El rol seleccionado no es válido.');
    }

    return (int)unhashId($_POST['id_rol']);
}

/**
 * Valida que el rol destino exista, esté activo y que el actor pueda asignarlo.
 * Solo un Superadmin puede crear o promover a otro Superadmin.
 * Devuelve el rol actual del objetivo (0 cuando se está creando).
 */
function usuariosValidarAsignacionRol(?int $idObjetivo, int $nuevoRol): int
{
    if ($nuevoRol <= 0) {
        throw new \InvalidArgumentException('Debe seleccionar un rol válido.');
    }

    $modeloRoles = new ModeloRoles();
    if (!$modeloRoles->rolActivo($nuevoRol)) {
        throw new \InvalidArgumentException('El rol seleccionado no existe o está inactivo.');
    }

    if ($modeloRoles->esSuperadmin($nuevoRol) && !$modeloRoles->esSuperadmin((int)($_SESSION['id_rol'] ?? 0))) {
        throw new \InvalidArgumentException('Solo un Superadmin puede asignar el rol Superadmin.');
    }

    if ($idObjetivo === null) {
        return 0;
    }

    $datosObjetivo = usuariosDatosObjetivo($idObjetivo);
    $rolActual = (int)($datosObjetivo['id_rol'] ?? 0);

    if ($idObjetivo === (int)($_SESSION['id_usuario'] ?? 0) && $nuevoRol !== $rolActual) {
        throw new \InvalidArgumentException('No puede modificar su propio rol. Solicite el cambio a otro administrador.');
    }

    if ($modeloRoles->esSuperadmin($rolActual) && $nuevoRol !== $rolActual) {
        throw new \InvalidArgumentException('El rol de un Superadmin no se puede modificar.');
    }

    return $rolActual;
}

/**
 * Impide que un usuario cambie su propio rol o el de un Superadmin.
 * Devuelve el rol que tenía el objetivo antes del cambio.
 */
function usuariosValidarCambioRol(int $idObjetivo, ?int $nuevoRol): int
{
    if ($nuevoRol === null) {
        return (int)(usuariosDatosObjetivo($idObjetivo)['id_rol'] ?? 0);
    }

    return usuariosValidarAsignacionRol($idObjetivo, $nuevoRol);
}

/**
 * Nombre visible del rol para la bitácora.
 */
function usuariosNombreRol(int $idRol): string
{
    $modeloRoles = new ModeloRoles();
    return $modeloRoles->nombreRol($idRol);
}

function usuarios($parametro)
{
    $modeloUsuarios = new ModeloUsuarios();
    $modeloRoles = new ModeloRoles();
    $sanetizacion = new ModeloSanetizarJSON();
    $sanetizacion->setHashKeys(['id_usuario', 'id_rol', 'id_personal']);
    $ayuda = "btnayudaUsuario";
    $datosU  = $sanetizacion->sanitizeRecursive($modeloUsuarios->select());
    $datosRoles = $sanetizacion->sanitizeRecursive($modeloRoles->roles());
    $vistaActiva = "usuarios";
    require_once './src/vistas/vistaUsuarios/vistaUsuarios.php';
}

function usuariosAjax()
{
    $modeloUsuarios = new ModeloUsuarios();
    $sanetizacion = new ModeloSanetizarJSON();
    $sanetizacion->setHashKeys(['id_usuario', 'id_rol', 'id_personal']);
    echo json_encode($sanetizacion->sanitizeRecursive($modeloUsuarios->select()));
}

function administradores($parametro)
{
    $modeloUsuarios = new ModeloUsuarios();
    $modeloRoles = new ModeloRoles();
    $sanetizacion = new ModeloSanetizarJSON();
    $sanetizacion->setHashKeys(['id_usuario', 'id_rol', 'id_personal']);

    $ayuda = "btnayudaUsuario";
    $datosU  = $sanetizacion->sanitizeRecursive($modeloUsuarios->selectAdmin());
    $vistaActiva = "administradores";
    $datosRoles = $sanetizacion->sanitizeRecursive($modeloRoles->roles());
    require_once './src/vistas/vistaUsuarios/vistaUsuarios.php';
}

function administradoresAjax()
{
    $modeloUsuarios = new ModeloUsuarios();
    $sanetizacion = new ModeloSanetizarJSON();
    $sanetizacion->setHashKeys(['id_usuario', 'id_rol', 'id_personal']);

    echo json_encode($sanetizacion->sanitizeRecursive($modeloUsuarios->selectAdmin()));
}

/**
 * Administrador y Superadmin pueden administrar la lista negra.
 * Se comprueba por nombre de rol para no depender de un id fijo.
 */
function usuariosPuedeGestionarBlacklist(): bool
{
    $idRol = (int)($_SESSION['id_rol'] ?? 0);
    if ($idRol <= 0) {
        return false;
    }

    $modeloRoles = new ModeloRoles();
    return $modeloRoles->puedeGestionarBlacklist($idRol);
}

function listaNegra()
{
    if (!usuariosPuedeGestionarBlacklist()) {
        header('location: /Inicio/inicio/permiso');
        exit;
    }

    $vistaActiva = "listaNegra";
    require_once './src/vistas/vistaUsuarios/vistaListaNegra.php';
}

function listaNegraAjax()
{
    if (empty($_GET)) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => "Error al realizar la petición :("]);
        exit;
    }

    $draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 1;
    $inicio = isset($_GET['start']) ? (int)$_GET['start'] : 0;
    $limite = isset($_GET['length']) ? (int)$_GET['length'] : 10;
    $buscar = isset($_GET['search']['value']) ? $_GET['search']['value'] : '';


    $columnasMapeadas = ['cedula', 'nombre', 'apellido', 'telefono', 'correo', 'user'];

    $colIndex = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 0;

    $ordenDir = isset($_GET['order'][0]['dir']) && in_array(strtoupper($_GET['order'][0]['dir']), ['ASC', 'DESC']) ? strtoupper($_GET['order'][0]['dir']) : 'DESC';

    $ordenColumna = isset($columnasMapeadas[$colIndex]) ? $columnasMapeadas[$colIndex] : 'id_usuario';

    if (!preg_match('/^[a-zA-Z_]+$/', $ordenColumna)) {
        $ordenColumna = 'id_usuario';
    }

    $modeloUsuarios = new ModeloUsuarios();
    $sanetizacion = new ModeloSanetizarJSON();
    $sanetizacion->setHashKeys(['id_usuario', 'id_rol', 'id_personal']);
    $usuarios = $sanetizacion->sanitizeRecursive($modeloUsuarios->selectUserInBlackList($inicio, $limite, $buscar, $ordenColumna, $ordenDir));

    $totalRegistros = $modeloUsuarios->contarTotalUsuariosBlackList();
    $totalFiltrados = !empty($buscar) ? $modeloUsuarios->contarTotalUsuariosBlackList($buscar) : $totalRegistros;

    //datos que se le envia al js (esto es estandar de datatable)
    $response = [
        "draw" => $draw,
        "recordsTotal" => $totalRegistros,
        "recordsFiltered" => $totalFiltrados,
        "data" => is_array($usuarios) ? $usuarios : []
    ];

    echo json_encode($response);
    exit;
}

function listaUserAjax()
{
    $modeloUsuarios = new ModeloUsuarios();
    $sanetizacion = new ModeloSanetizarJSON();
    $sanetizacion->setHashKeys(['id_usuario', 'id_rol', 'id_personal']);
    echo json_encode($sanetizacion->sanitizeRecursive($modeloUsuarios->selectAllUser()));
}

// editar usuario
function addUserBlackList()
{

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

        if (!usuariosPuedeGestionarBlacklist()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Solo el Administrador o Superadmin puede agregar usuarios a la lista negra.']);
            exit;
        }

        $modeloUsuarios = new ModeloUsuarios();
        $modeloBitacora = new ModeloBitacora();
        $modeloRoles = new ModeloRoles();

        $idObjetivo = (int)unhashId($_POST["id_personal"]);
        if ($idObjetivo === (int)$idUsuario) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'No puede agregarse a sí mismo a la lista negra.']);
            exit;
        }

        $datosObjetivo = usuariosDatosObjetivo($idObjetivo);
        if ($modeloRoles->esSuperadmin((int)($datosObjetivo['id_rol'] ?? 0))) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'El Superadmin no puede ser agregado a la lista negra.']);
            exit;
        }

        $modeloUsuarios->setIdUsuario($idObjetivo);
        $add = $modeloUsuarios->addUserBlackList($idUsuario);

        if (is_array($add) && $add[0] === "exito") {
            $modeloBitacora->setTabla("usuario");
            $modeloBitacora->setActividad("Ha agregado a la lista negra a un usuario");
            $modeloBitacora->setId_usuario($idUsuario);
            $modeloBitacora->insertarBitacora();
            echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $add]);
        } else {
            if (is_string($add)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => $add]);
            } else {
                http_response_code(409);
                error_log("Error en addUseBlackList: " . print_r($add, true));
                echo json_encode(['ok' => false, 'error' => 'Error al agregar el usuario en la lista negra.']);
                exit;
            }
            exit;
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// quitar el usuario de la blackList
function removeBlackList()
{
    if (empty($_GET)) {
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

        if (!usuariosPuedeGestionarBlacklist()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Solo el Administrador o Superadmin puede quitar usuarios de la lista negra.']);
            exit;
        }

        $modeloUsuarios = new ModeloUsuarios();
        $modeloBitacora = new ModeloBitacora();

        $input = json_decode(file_get_contents("php://input"), true);
        $id = $input["id"] ?? null;

        $modeloUsuarios->setIdUsuario(unhashId($id));
        $remove = $modeloUsuarios->removeUserBlackList($idUsuario);

        if (is_array($remove) && $remove[0] === "exito") {
            $modeloBitacora->setTabla("usuario");
            $modeloBitacora->setActividad("Ha quitado un  usuario de la lista negra");
            $modeloBitacora->setId_usuario($idUsuario);
            $modeloBitacora->insertarBitacora();
            echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
        } else {
            if (is_string($remove)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => $remove]);
            } else {
                http_response_code(409);
                error_log("Error en removeBlackList: " . print_r($remove, true));
                echo json_encode(['ok' => false, 'error' => 'Error al remover el usuario de la lista negra.']);
                exit;
            }
            exit;
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}


// editar usuario
function editarUsuario()
{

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

        $modeloUsuarios = new ModeloUsuarios();
        $modeloBitacora = new ModeloBitacora();

        $hayImagen = isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE;
        $archivoImagen = $hayImagen ? $_FILES['imagen'] : null;
        if ($hayImagen) {
            $extensionImagen = $modeloUsuarios->validarImagen($archivoImagen);
            $archivoImagen['name'] = bin2hex(random_bytes(16)) . '.' . $extensionImagen;
        }

        $idObjetivo = (int)unhashId($_POST["id_usuario"]);
        $nuevoRol = usuariosRolDesdePost();
        $rolAnterior = usuariosValidarCambioRol($idObjetivo, $nuevoRol);

        $modeloUsuarios->setIdUsuario($idObjetivo);
        $modeloUsuarios->setUsuario($_POST["usuario"]);
        $modeloUsuarios->setUsuarioRegistrado($_POST['usuarioRegistrado']);
        $modeloUsuarios->setImagenTemporal($archivoImagen['tmp_name'] ?? '');
        $modeloUsuarios->setImagen($archivoImagen['name'] ?? null);
        if ($nuevoRol !== null) {
            $modeloUsuarios->setIdRol($nuevoRol);
        }

        $edicion = $modeloUsuarios->editarUsuario($idUsuario);


        if (is_array($edicion) && $edicion[0] === "exito") {
            $modeloBitacora->setTabla("usuario");
            $modeloBitacora->setActividad(sprintf(
                'Ha modificado un usuario (rol %s -> %s)',
                usuariosNombreRol($rolAnterior),
                usuariosNombreRol($nuevoRol ?? $rolAnterior)
            ));
            $modeloBitacora->setId_usuario($idUsuario);
            $modeloBitacora->insertarBitacora();
            echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $edicion]);
        } else {
            if (is_string($edicion)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => $edicion]);
            } else {
                http_response_code(409);
                error_log("Error en editarUsuario: " . print_r($edicion, true));
                echo json_encode(['ok' => false, 'error' => 'Error al modificar usuario.']);
                exit;
            }
            exit;
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// eliminación lógica de usuario
function borrarUsuario()
{
    try {

        // $headers = getallheaders();
        $csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;


        if (empty($_SESSION['csrf_token']) || empty($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
            exit;
        }

        $idUsuario = $_SESSION['id_usuario'];

        $modeloUsuarios = new ModeloUsuarios();
        $modeloBitacora = new ModeloBitacora();

        $input = json_decode(file_get_contents("php://input"), true);
        $id = $input["id"] ?? null;
        if (empty($id)) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'Debe indicar el usuario que desea eliminar.']);
            exit;
        }

        $idObjetivo = (int)unhashId($id);
        if ($idObjetivo === (int)$idUsuario) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'No puede eliminar su propio usuario.']);
            exit;
        }

        $datosObjetivo = usuariosDatosObjetivo($idObjetivo);
        $modeloRoles = new ModeloRoles();
        if ($modeloRoles->esSuperadmin((int)($datosObjetivo['id_rol'] ?? 0))) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'El Superadmin no se puede eliminar.']);
            exit;
        }

        $modeloUsuarios->setIdUsuario($idObjetivo);

        $eliminacion = $modeloUsuarios->eliminarUsuario($idUsuario);

        if (is_array($eliminacion) && $eliminacion[0] === "exito") {
            $modeloBitacora->setTabla("usuario");
            $modeloBitacora->setActividad("Ha eliminado un  usuario");
            $modeloBitacora->setId_usuario($idUsuario);
            $modeloBitacora->insertarBitacora();
            echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
        } else {
            if (is_string($eliminacion)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => $eliminacion]);
            } else {
                http_response_code(409);
                error_log("Error en borrarUsuario: " . print_r($eliminacion, true));
                echo json_encode(['ok' => false, 'error' => 'Error al eliminar el usuario.']);
                exit;
            }
            exit;
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}
function registrarAdmin()
{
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
        $modeloUsuarios = new ModeloUsuarios();
        $modeloDoctores = new ModeloDoctores();
        $modeloBitacora = new ModeloBitacora();

        // Generamos la contraseña encriptada de la contraseña ingresada
        $passwordEncrip = password_hash($_POST["password"], PASSWORD_BCRYPT);

        $hayImagen = isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE;
        $archivoImagen = $hayImagen ? $_FILES['imagen'] : null;
        if ($hayImagen) {
            $extensionImagen = $modeloUsuarios->validarImagen($archivoImagen);
            $archivoImagen['name'] = bin2hex(random_bytes(16)) . '.' . $extensionImagen;
        }

        // Validar la ficha de personal antes de crear el usuario, para no
        // dejar usuarios huérfanos si un dato es inválido.
        $modeloDoctores->setNacionalidad($_POST["nacionalidad"]);
        $modeloDoctores->setCedula($_POST["cedula"]);
        $modeloDoctores->setNombre($_POST["nombre"]);
        $modeloDoctores->setApellido($_POST["apellido"]);
        $modeloDoctores->setTelefono($_POST["telefono"]);
        $modeloDoctores->validarDatosAdmin();

        // La cédula se consulta antes de crear el usuario: si ya existe, no se
        // inserta nada y no queda un usuario sin ficha de personal.
        if ($modeloDoctores->cedulaRegistrada($_POST["cedula"])) {
            throw new \InvalidArgumentException('La cédula ya está registrada.');
        }

        $modeloUsuarios->setUsuario($_POST["usuario"]);
        $modeloUsuarios->setPassword($passwordEncrip);
        $modeloUsuarios->setCorreo($_POST["correo"]);
        $nuevoRol = usuariosRolDesdePost();
        if ($nuevoRol === null) {
            throw new \InvalidArgumentException('Debe seleccionar un rol válido.');
        }
        usuariosValidarAsignacionRol(null, $nuevoRol);
        $modeloUsuarios->setIdRol($nuevoRol);
        $modeloUsuarios->setImagen($archivoImagen);

        $id_usuario = $modeloUsuarios->agregarUsuario($idUsuario);

        // agregarUsuario() devuelve el mensaje de error si el INSERT falla.
        // Antes ese texto se pasaba a setIdUsuario() y se mostraba como
        // "El ID del usuario debe ser un número entero positivo".
        $idValido = is_int($id_usuario)
            ? $id_usuario > 0
            : is_string($id_usuario)
                && ctype_digit($id_usuario)
                && filter_var($id_usuario, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
        if (!$idValido) {
            throw new \InvalidArgumentException(
                is_string($id_usuario) && !ctype_digit($id_usuario)
                    ? $id_usuario
                    : 'No se pudo crear el usuario.'
            );
        }

        $modeloDoctores->setIdUsuario((int)$id_usuario);
        $insercion = $modeloDoctores->registrarAdmin();

        if (is_string($insercion)) {
            // La ficha de personal no se creó: deshacer el usuario recién creado.
            $modeloUsuarios->eliminarUsuarioNuevo((int)$id_usuario);
            throw new \InvalidArgumentException($insercion);
        }

        if (is_array($insercion) && $insercion[0] === "exito") {
            $modeloBitacora->setTabla("usuario");
            $modeloBitacora->setActividad(sprintf(
                'Ha insertado un administrador (rol %s)',
                usuariosNombreRol($nuevoRol)
            ));
            $modeloBitacora->setId_usuario($idUsuario);
            $modeloBitacora->insertarBitacora();
            echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
        } else {
            if (is_string($insercion)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => $insercion]);
            } else {
                http_response_code(409);
                error_log("Error en registrarAdmin: " . print_r($insercion, true));
                echo json_encode(['ok' => false, 'error' => 'Error al guardar el administrador.']);
                exit;
            }
            exit;
        }
    } catch (InvalidArgumentException $e) {
        error_log('registrarAdmin: ' . $e->getMessage());
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    } catch (\Throwable $e) {
        error_log('registrarAdmin (inesperado): ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Error interno al registrar el administrador.']);
        exit;
    }
}


function editarAdministrador()
{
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

        $modeloUsuarios = new ModeloUsuarios();
        $modeloBitacora = new ModeloBitacora();

        $hayImagen = isset($_FILES['imagenUsuario']) && $_FILES['imagenUsuario']['error'] !== UPLOAD_ERR_NO_FILE;
        $archivoImagen = $hayImagen ? $_FILES['imagenUsuario'] : null;
        if ($hayImagen) {
            $extensionImagen = $modeloUsuarios->validarImagen($archivoImagen);
            $archivoImagen['name'] = bin2hex(random_bytes(16)) . '.' . $extensionImagen;
        }

        $idObjetivo = (int)unhashId($_POST["id_usuario"]);
        $nuevoRol = usuariosRolDesdePost();
        $rolAnterior = usuariosValidarCambioRol($idObjetivo, $nuevoRol);

        $modeloUsuarios->setIdUsuario($idObjetivo);
        $modeloUsuarios->setUsuario($_POST["usuario"]);
        $modeloUsuarios->setUsuarioRegistrado($_POST['usuarioRegistrado'] ?? $_POST['usuario']);
        $modeloUsuarios->setImagenTemporal($archivoImagen['tmp_name'] ?? '');
        $modeloUsuarios->setImagen($archivoImagen['name'] ?? null);
        if ($nuevoRol !== null) {
            $modeloUsuarios->setIdRol($nuevoRol);
        }

        $id_usuario = $modeloUsuarios->editarUsuario($idUsuario);

        if (is_array($id_usuario) && $id_usuario[0] === "exito") {
            $modeloBitacora->setTabla("usuario");
            $modeloBitacora->setActividad(sprintf(
                'Ha modificado un administrador (rol %s -> %s)',
                usuariosNombreRol($rolAnterior),
                usuariosNombreRol($nuevoRol ?? $rolAnterior)
            ));
            $modeloBitacora->setId_usuario($_POST['id_usuario_bitacora']);
            $modeloBitacora->insertarBitacora();

            echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito']);
        } else {
            if (is_string($id_usuario)) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'error' => $id_usuario]);
            } else {
                http_response_code(409);
                error_log("Error en editarAdministrador: " . print_r($id_usuario, true));
                echo json_encode(['ok' => false, 'error' => 'Error al editar el administrador.']);
                exit;
            }
            exit;
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}



function verificarPassw()
{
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

        $modeloInicioSesion = new ModeloInicioSesion();
        $modeloRecuperarContr = new ModeloRecuperarContr();
        $modeloUsuarios = new ModeloUsuarios();

        $modeloInicioSesion->setUsuario($_POST["usuario"]);
        $modeloInicioSesion->setPassword($_POST["password"]);

        $datosU = $modeloInicioSesion->validarIniciarSesion();
        $verificar = ($datosU) ? "existe" : false;


        if ($verificar == "existe") {
            // Generamos la contraseña encriptada de la contraseña ingresada
            $passwordEncrip = password_hash($_POST["passwordNew"], PASSWORD_BCRYPT);

            $modeloRecuperarContr->setIdUsuario($datosU["id_usuario"]);
            $modeloRecuperarContr->setPassword($passwordEncrip);

            $modeloRecuperarContr->updatePassword();
            echo json_encode(['ok' => true, 'message' => 'La operación se realizó con éxito', 'data' => $datosU]);
        } else {
            http_response_code(409);
            error_log("Error en verificarPassw: " . $verificar);
            echo json_encode(['ok' => false, 'error' => 'Error al verificar la contraseña.']);
            exit;
        }
    } catch (InvalidArgumentException $e) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}
