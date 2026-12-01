<?php

namespace App\modelos;

use App\modelos\ModelBase;
use App\modelos\ModeloDoctores;
use App\modelos\ModeloCategoria;

class ModeloServicios extends ModelBase
{

    private $id_servicioMedico, $precio, $tipo, $id_doctor, $idCategoria;
    private $columnasPermitidasServicios = ['categoria', 'precio_bolivar', 'precio_dolar', 'tipo', 'id_servicioMedico'];
    private $ordenesPermitidosServicios = ['ASC', 'DESC'];

    public function __construct($dbSystem = true)
    {
        parent::__construct($dbSystem);
    }

    // ── READ ────────────────────────────────────────────────

    public function mostrarDoctores()
    {
        try {
            $sql =  "SELECT doctor.nombre, doctor.apellido, doctor.id_personal FROM segurity.usuario u INNER JOIN bd.personal doctor on u.id_usuario = doctor.usuario INNER JOIN segurity.rol r ON r.id_rol = u.id_rol WHERE u.estado = 'ACT' AND doctor.id_especialidad IS NOT null";

            $this->setSQL($sql);
            return $this->read();
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    public function mostrarServicios($inicio = 0, $limite = 10, $buscar = '', $ordenColumna = 'id_servicioMedico', $ordenDir = 'DESC')
    {
        try {

            $sql = "SELECT sm.id_servicioMedico,sm.id_categoria,sm.precio,sm.tipo,cs.nombre as categoria 
                FROM serviciomedico sm 
                INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria 
                WHERE cs.estado = 'ACT' AND sm.estado = 'ACT'";

            $data = [];
            if (!empty($buscar)) {
                $sql .= " AND ( cs.nombre LIKE :buscar OR CAST(sm.precio AS CHAR) LIKE :buscar OR sm.tipo LIKE :buscar)";
                $data['buscar'] = "%$buscar%";
            }

            [$ordenColumna, $ordenDir] = $this->resolverOrdenServicio($ordenColumna, $ordenDir);
            $sql .= " ORDER BY {$ordenColumna} {$ordenDir} LIMIT :inicio, :limite";
            $this->setSQL($sql);

            $data['inicio'] = (int)$inicio;
            $data['limite'] = (int)$limite;

            $resultado = $this->search($data);
            return is_array($resultado) ? $resultado : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Devuelve todos los servicios activos con los datos mínimos para
     * asignarlos a un doctor. Usado por el select del modal de doctores.
     */
    public function seleccionarServicios()
    {
        try {
            $sql = "SELECT sm.id_servicioMedico, sm.id_categoria, sm.precio, sm.tipo, cs.nombre AS categoria
                    FROM serviciomedico sm
                    INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria
                    WHERE sm.estado = 'ACT' AND cs.estado = 'ACT'
                    ORDER BY cs.nombre ASC, sm.tipo ASC";
            $this->setSQL($sql);
            return $this->read();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Traduce las columnas que envía DataTables a columnas reales de SQL.
     * El precio se muestra en Bs y USD, pero físicamente solo existe
     * serviciomedico.precio (siempre en USD).
     */
    private function resolverOrdenServicio($ordenColumna, $ordenDir): array
    {
        $mapa = [
            'categoria' => 'cs.nombre',
            'precio_bolivar' => 'sm.precio',
            'precio_dolar' => 'sm.precio',
            'tipo' => 'sm.tipo',
            'id_servicioMedico' => 'sm.id_servicioMedico',
        ];

        $columna = $mapa[$ordenColumna] ?? 'sm.id_servicioMedico';
        $direccion = in_array(strtoupper((string)$ordenDir), $this->ordenesPermitidosServicios, true)
            ? strtoupper((string)$ordenDir)
            : 'DESC';

        return [$columna, $direccion];
    }

    public function contarTotalServicios($estado, $buscar = '')
    {
        try {
            $data = ['estado' => $estado];
            $sql = "SELECT COUNT(*) as total  FROM serviciomedico sm INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria WHERE cs.estado = 'ACT' AND sm.estado =:estado ";

            if (!empty($buscar)) {
                $sql .= " AND (cs.nombre LIKE :buscar OR CAST(sm.precio AS CHAR) LIKE :buscar OR sm.tipo LIKE :buscar OR sm.estado LIKE :buscar)";
                $data['buscar'] = "%$buscar%";
            }

            $this->setSQL($sql);
            $resultado = $this->search($data, false);

            if (is_array($resultado) && isset($resultado['total'])) {
                return (int)$resultado['total'];
            }
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Relación doctor-servicio. La asignación vive en
     * bd.personal_has_serviciomedico (no en serviciomedico).
     * Consulta equivalente para depurar:
     * SELECT * FROM personal_has_serviciomedico
     * WHERE serviciomedico_id_servicioMedico = ?;
     *
     * Nota: el precio pertenece a serviciomedico (USD), no al doctor.
     * No se debe "casar" un precio distinto por doctor sin crear antes
     * una tabla de precios por doctor.
     */
    public function mostrarServiciosDoctor()
    {
        try {


            $sql = "SELECT categoria_nombre.nombre as categoria, serviciomedico.id_servicioMedico, serviciomedico.tipo, p.nombre AS nombre_personal, p.apellido AS apellido_personal, p.id_personal AS id_personal, serviciomedico.precio, e.nombre AS nombre_especialidad, categoria_nombre.nombre AS nombre_categoria FROM bd.personal p INNER JOIN bd.personal_has_serviciomedico ps ON ps.personal_id_personal = p.id_personal INNER JOIN
            bd.serviciomedico ON ps.serviciomedico_id_servicioMedico = serviciomedico.id_servicioMedico INNER JOIN bd.especialidad e ON e.id_especialidad = p.id_especialidad INNER JOIN bd.categoria_servicio categoria_nombre ON categoria_nombre.id_categoria = serviciomedico.id_categoria  WHERE  categoria_nombre.estado = 'ACT' AND serviciomedico.estado = 'ACT' ";
            $this->setSQL($sql);
            return $this->read();
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }


    public function mostrarServiciosDes($inicio = 0, $limite = 10, $buscar = '', $ordenColumna = 'id_servicioMedico', $ordenDir = 'DESC')
    {
        try {
            $sql =  "SELECT sm.id_servicioMedico,sm.id_categoria,sm.precio,sm.tipo,cs.nombre as categoria FROM serviciomedico sm INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria WHERE cs.estado = 'ACT' AND sm.estado = 'DES'";

            $data = [];
            if (!empty($buscar)) {
                $sql .= " AND ( cs.nombre LIKE :buscar OR CAST(sm.precio AS CHAR) LIKE :buscar OR sm.tipo LIKE :buscar)";
                $data['buscar'] = "%$buscar%";
            }

            [$ordenColumna, $ordenDir] = $this->resolverOrdenServicio($ordenColumna, $ordenDir);
            $sql .= " ORDER BY {$ordenColumna} {$ordenDir} LIMIT :inicio, :limite";
            $this->setSQL($sql);

            $data['inicio'] = (int)$inicio;
            $data['limite'] = (int)$limite;

            $resultado = $this->search($data);
            return is_array($resultado) ? $resultado : [];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    //traer datos del doctor
    public function especialidadDoctor()
    {
        try {
            $data = [
                'id_doctor' => $this->getIdDoctor()
            ];

            $sql = "SELECT e.nombre FROM personal d INNER JOIN especialidad e ON e.id_especialidad = d.id_especialidad WHERE d.id_personal = :id_doctor ";
            $this->setSQL($sql);

            return $this->search($data);
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * Indica si ya existe un servicio activo con la misma categoría y tipo.
     * La regla de negocio actual es (id_categoria, tipo); el precio es un
     * atributo del servicio, no parte de su identidad.
     */
    public function nombreServicio($editar = false): bool
    {
        $data = [
            'id_categoria' => $this->getIdCategoria(),
            'tipo' => $this->getTipo(),
            'estado' => 'ACT'
        ];

        $sql = "SELECT sm.id_servicioMedico,sm.id_categoria,sm.precio,sm.tipo,cs.nombre as categoria  FROM serviciomedico sm INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria WHERE cs.id_categoria = :id_categoria AND sm.estado =:estado AND sm.tipo = :tipo";

        if ($editar) {
            $sql .= " AND sm.id_servicioMedico != :id_servicioMedico";
            $data['id_servicioMedico'] = $this->getIdServicioMedico();
        }

        $this->setSQL($sql);
        $listData = $this->search($data, false);
        return !empty($listData);
    }

    //Validdar que un doctor no tenga el mismo servicio
    public function validarServicioDoctor($data)
    {
        try {
            $sql = "SELECT sm.id_servicioMedico,sm.id_categoria,sm.precio,sm.tipo,cs.nombre as categoria  FROM serviciomedico sm INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria INNER JOIN  personal_has_serviciomedico ps ON ps.serviciomedico_id_servicioMedico = sm.id_servicioMedico INNER JOIN personal p ON p.id_personal = ps.personal_id_personal WHERE sm.id_servicioMedico =:id_servicioMedico AND p.id_personal = :id_doctor";
            $this->setSQL($sql);
            $listData = $this->search($data, false);

            return !empty($listData) ? 1 : 0;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    // ── PRIVADOS─────────────────────────────────────────


    private function validarSesion($idUsuario): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION['id_usuario']) && $idUsuario === null) {
            throw new \Exception('No hay sesión activa o usuario no autenticado.');
        }
    }

    private function validarCamposObligatorios(array $campos, string $contexto = ''): void
    {
        foreach ($campos as $campo) {
            if (empty($campo)) {
                throw new \Exception("No se permiten campos vacíos{$contexto}.");
            }
        }
    }

    private function insertarSevicio()
    {
        try {

            $sql = "SELECT id_categoria,nombre FROM categoria_servicio WHERE id_categoria=:id_categoria AND estado = 'ACT'";
            $this->setSQL($sql);
            $data = ['id_categoria' => $this->getIdCategoria()];

            $validar = $this->search($data);

            if ($validar == []) {
                throw new \Exception("El id de la categoría no existe o está desactivada.");
            }

            if ($this->nombreServicio()) {
                throw new \Exception("Ya existe un servicio con esa categoría y tipo.");
            }


            $sql = "INSERT INTO serviciomedico (id_categoria, precio, estado, tipo) VALUES (:id_categoria, :precio, :estado, :tipo)";

            $this->setSQL($sql);
            $data = [
                'id_categoria' => $this->getIdCategoria(),
                'precio' => $this->getPrecio(),
                'estado' => 'ACT',
                'tipo' => $this->getTipo()
            ];
            $this->create($data);

            return ["exito", $data];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    private function insertarDoctorServicio()
    {
        try {
            $dataServicio = ['id_servicioMedico' => $this->getIdServicioMedico()];
            $dataDoctor   = ['id_personal' => $this->getIdDoctor()];

            $sql = "SELECT id_servicioMedico FROM serviciomedico WHERE id_servicioMedico = :id_servicioMedico AND estado = 'ACT'";
            $this->setSQL($sql);
            $servicio = $this->search($dataServicio, false);

            if (empty($servicio)) {
                throw new \Exception("El id del servicio no existe o está desactivado.");
            }

            $sql = "SELECT id_personal FROM personal WHERE id_personal = :id_personal";
            $this->setSQL($sql);
            $doctor = $this->search($dataDoctor, false);

            if (empty($doctor)) {
                throw new \Exception("El id del doctor no existe");
            }

            $data = [
                'id_doctor' => $this->getIdDoctor(),
                'id_servicioMedico' => $this->getIdServicioMedico(),
            ];

            if ($this->validarServicioDoctor($data)) {
                throw new \Exception("El servicio ya está asignado a este doctor");
            }

            $sql = "INSERT INTO personal_has_serviciomedico (personal_id_personal, serviciomedico_id_servicioMedico) VALUES (:id_doctor, :id_servicioMedico)";
            $this->setSQL($sql);
            $this->create($data);

            return ["exito"];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * Un servicio activo no puede quedar huérfano: si está asignado a un
     * doctor o tiene citas futuras, se bloquea la eliminación lógica.
     */
    private function validarServicioSinRelaciones(): void
    {
        $data = ['id_servicioMedico' => $this->getIdServicioMedico()];

        $this->setSQL("SELECT COUNT(*) AS total FROM personal_has_serviciomedico WHERE serviciomedico_id_servicioMedico = :id_servicioMedico");
        $asignaciones = $this->search($data, false);
        if ((int)($asignaciones['total'] ?? 0) > 0) {
            throw new \DomainException("No se puede eliminar el servicio porque está asignado a uno o más doctores. Quite la asignación primero.");
        }

        $this->setSQL("SELECT COUNT(*) AS total FROM cita WHERE serviciomedico_id_servicioMedico = :id_servicioMedico AND fecha >= CURDATE()");
        $citasFuturas = $this->search($data, false);
        if ((int)($citasFuturas['total'] ?? 0) > 0) {
            throw new \DomainException("No se puede eliminar el servicio porque tiene citas futuras asociadas.");
        }
    }

    private function eliminar()
    {
        try {
            $data = [
                'id_servicioMedico' => $this->getIdServicioMedico()
            ];

            $sql = "SELECT id_servicioMedico, estado FROM serviciomedico where id_servicioMedico=:id_servicioMedico";
            $this->setSQL($sql);

            $validar  = $this->search($data, false);

            if ($validar == []) {
                throw new \Exception("El id del servicio no existe");
            }

            if (($validar['estado'] ?? '') === 'ACT') {
                $this->validarServicioSinRelaciones();
            }

            $sql = "UPDATE serviciomedico SET estado = 'DES' WHERE id_servicioMedico =:id";
            $this->setSQL($sql);

            $this->update_logic($data['id_servicioMedico']);
            return ["exito"];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
    private function restablecerServ()
    {
        try {
            $data = [
                'id_servicioMedico' => $this->getIdServicioMedico()
            ];

            $sql = "SELECT id_servicioMedico, id_categoria, tipo, estado FROM serviciomedico where id_servicioMedico=:id_servicioMedico";
            $this->setSQL($sql);

            $validar  = $this->search($data, false);

            if ($validar == []) {
                throw new \Exception("El id del servicio no existe");
            }

            // No reactivar si ya hay otro servicio activo con la misma
            // categoría y tipo (evita duplicados por la papelera).
            if (($validar['estado'] ?? '') !== 'ACT') {
                $this->setSQL("SELECT id_servicioMedico FROM serviciomedico WHERE id_categoria = :id_categoria AND tipo = :tipo AND estado = 'ACT' AND id_servicioMedico != :id_servicioMedico");
                $duplicado = $this->search([
                    'id_categoria' => $validar['id_categoria'],
                    'tipo' => $validar['tipo'],
                    'id_servicioMedico' => $validar['id_servicioMedico'],
                ], false);
                if (!empty($duplicado)) {
                    throw new \DomainException("Ya existe un servicio activo con esa categoría y tipo. No se puede restablecer.");
                }
            }

            $sql = "UPDATE serviciomedico SET estado = 'ACT' WHERE id_servicioMedico =:id";
            $this->setSQL($sql);

            $this->update_logic($data['id_servicioMedico']);
            return ["exito"];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    private function editar()
    {
        try {


            $sql = "SELECT id_servicioMedico from serviciomedico where id_servicioMedico=:id_servicioMedico";
            $this->setSQL($sql);

            $data2 = [
                'id_servicioMedico' => $this->getIdServicioMedico()
            ];
            $validar  = $this->search($data2, false);

            if ($validar == []) {
                throw new \Exception("El id del servicio no existe");
            }
            if ($this->nombreServicio(true)) {
                throw new \Exception("El tipo de servicio, ya existe");
            }

            $sql = "UPDATE serviciomedico SET precio = :precio, tipo= :tipo WHERE id_servicioMedico = :id";
            $this->setSQL($sql);

            $data1 = [
                'precio' => $this->getPrecio(),
                'tipo' => $this->getTipo(),
            ];
            $this->update($data1, $this->getIdServicioMedico());
            return ["exito"];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }



    // publicas que llama a las privadas

    public function guardarServicio($idUsuario = null)
    {
        $this->validarSesion($idUsuario);
        $this->validarCamposObligatorios([
            $this->idCategoria,
            $this->precio,
            $this->tipo,
        ], ' al registrar un servicio');
        return $this->insertarSevicio();
    }


    public function asignarServicioDoctor($idUsuario = null)
    {
        $this->validarSesion($idUsuario);
        $this->validarCamposObligatorios([
            $this->id_servicioMedico,
            $this->id_doctor,
        ], ' al asignar un servicio');
        return $this->insertarDoctorServicio();
    }

    public function eliminarServicio($idUsuario = null)
    {
        $this->validarSesion($idUsuario);
        $this->validarCamposObligatorios([
            $this->id_servicioMedico
        ], ' al eliminar un servicio');
        return $this->eliminar();
    }

    public function restablecerServicio($idUsuario = null)
    {
        $this->validarSesion($idUsuario);
        $this->validarCamposObligatorios([
            $this->id_servicioMedico
        ], ' al restablecer un servicio');
        return $this->restablecerServ();
    }

    public function editarServicio($idUsuario = null)
    {
        $this->validarSesion($idUsuario);
        $this->validarCamposObligatorios([
            $this->id_servicioMedico,
            $this->precio,
            $this->tipo,
        ], ' al editar un servicio');
        return $this->editar();
    }


    //// GETTERS AND SETTERS
    public function getIdServicioMedico()
    {

        return $this->id_servicioMedico;
    }
    public function getPrecio()
    {
        return $this->precio;
    }
    public function getTipo()
    {
        return $this->tipo;
    }

    public function getIdDoctor()
    {
        return $this->id_doctor;
    }

    public function getIdCategoria()
    {
        return $this->idCategoria;
    }




    public function setIdCategoria($idCategoria)
    {
        if (!preg_match("/^[0-9]+$/", $idCategoria)) {
            throw new \InvalidArgumentException("El ID del doctor debe ser un número entero positivo.");
        }

        if ((int)$idCategoria <= 0) {
            throw new \InvalidArgumentException("El ID del doctor debe ser mayor que cero.");
        }
        $this->idCategoria = $idCategoria;
    }

    public function setIdDoctor($id_doctor)
    {
        if (!preg_match("/^[0-9]+$/", $id_doctor)) {
            throw new \InvalidArgumentException("El ID del doctor debe ser un número entero positivo.");
        }

        if ((int)$id_doctor <= 0) {
            throw new \InvalidArgumentException("El ID del doctor debe ser mayor que cero.");
        }
        $this->id_doctor = $id_doctor;
    }

    public function setIdServicioMedico($id_servicioMedico)
    {
        if (!preg_match("/^[0-9]+$/", $id_servicioMedico)) {
            throw new \InvalidArgumentException("El ID del servicio debe ser un número entero positivo.");
        }

        if ((int)$id_servicioMedico <= 0) {
            throw new \InvalidArgumentException("El ID del servicio debe ser mayor que cero.");
        }

        $this->id_servicioMedico = $id_servicioMedico;
    }
    public function setPrecio($precio)
    {
        if (!preg_match("/^(?!0$)(?!1$)\d+([.,]\d+)?$/", $precio)) {
            throw new \InvalidArgumentException("El precio esta mal." . $precio);
        }

        $this->precio  = $precio;
    }
    public function setTipo($tipo)
    {
        if (!preg_match('/^Examenes|Cita$/', $tipo)) {
            throw new \InvalidArgumentException("El tipo esta mal.");
        }

        $this->tipo = $tipo;
    }
}
