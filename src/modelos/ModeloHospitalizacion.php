<?php

namespace App\modelos;

use App\modelos\ModelBase;
use Exception;

class ModeloHospitalizacion extends ModelBase
{

    private $idH, $fechaHora, $idInsumo, $nombreInsumo, $cantidadIns, $idServicio, $fechaControl, $idInsH, $idInsElim, $idInsumosA, $cantidadE, $cantidadA, $fechaHoraFinal, $monto, $montoME, $total, $totalME, $tarifaHora, $tarifaHoraME, $patologiasId, $sintomasId, $cantidadSer, $severidad, $nota, $fechaRegreso, $diagnostico, $historial, $indicaciones, $cedula, $id_paciente, $id_doctor, $idServiceElim;

    // lista blanca de columnas permitidas
    private $columnasPermitidas = ['cedula', 'nombre', 'apellido', 'diagnostico', 'nombredoc', 'fecha_hora_inicio', 'total'];
    private $ordenesPermitidos = ['ASC', 'DESC'];

    public function __construct($dbSystem = true)
    {
        parent::__construct($dbSystem);
    }

    public function index()
    {
        try {
            $sql = "SELECT * FROM paciente WHERE estado = 'ACT'";
            $this->setSQL($sql);
            $consulta = $this->read();
            return !empty($consulta) ? $consulta : false;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }


    //     public function selectsH()
    // {
    //     try {
    //         $sql = "SELECT h.id_hospitalizacion, h.fecha_hora_inicio, h.precio_horas, h.fecha_hora_final, h.total, con.id_control, con.diagnostico, con.historiaclinica, pac.id_paciente, pac.nacionalidad, pac.cedula, pac.nombre, pac.apellido, u.id_usuario, pe.nombre AS nombredoc, pe.apellido AS apellidodoc FROM hospitalizacion h INNER JOIN paciente pac ON h.id_paciente = pac.id_paciente INNER JOIN control con ON con.id_control = (
    //                     SELECT con2.id_control FROM control con2 
    //                     WHERE con2.id_paciente = pac.id_paciente 
    //                     AND con2.estado = 'DES' 
    //                     ORDER BY con2.id_control DESC LIMIT 1
    //                 ) 
    //                 INNER JOIN segurity.usuario u ON con.id_usuario = u.id_usuario INNER JOIN personal pe ON pe.usuario = u.id_usuario WHERE u.estado = 'ACT' AND h.estado = 'Pendiente' GROUP BY h.id_hospitalizacion;";

    //         $this->setSQL($sql);
    //         $consulta = $this->read();
    //         return !empty($consulta) ? $consulta : false;
    //     } catch (\Exception $e) {
    //         return $e->getMessage();
    //     }
    // }

    public function mostrarHospitalizacionesApk($idDoctor = null, $limite = 200, $offset = 0)
    {
        try {
            $data = [];
            $sql = "SELECT h.id_hospitalizacion, h.fecha_hora_inicio, h.fecha_hora_final, h.precio_horas, h.total, h.estado AS estado_h, p.id_paciente, p.nombre AS nombre_p, p.apellido AS apellido_p, p.cedula, p.nacionalidad, TIMESTAMPDIFF(YEAR, p.fn, CURDATE()) AS edad, pe.nombre AS nombre_d, pe.apellido AS apellido_d, u.id_usuario, con.id_control, con.diagnostico, con.historiaclinica, con.severidad FROM hospitalizacion h
                INNER JOIN paciente p
                    ON p.id_paciente = h.id_paciente
                    AND p.estado = 'ACT'
                INNER JOIN control con
                    ON con.id_control = (
                        SELECT con2.id_control
                        FROM control con2
                        WHERE con2.id_paciente = p.id_paciente
                          AND con2.estado = 'DES'
                        ORDER BY con2.id_control DESC
                        LIMIT 1
                    )
                INNER JOIN segurity.usuario u
                    ON u.id_usuario = con.id_usuario
                    AND u.estado = 'ACT'
                INNER JOIN personal pe
                    ON pe.usuario = u.id_usuario
                WHERE h.estado = 'Pendiente'";

            // Si el usuario es doctor, solo se devuelven sus hospitalizaciones.
            if ($idDoctor !== null && (int)$idDoctor > 0) {
                $sql .= " AND h.personal_id_personal = :id_doctor";
                $data['id_doctor'] = (int)$idDoctor;
            }

            $sql .= " GROUP BY h.id_hospitalizacion
                ORDER BY h.fecha_hora_inicio ASC";
            $limite = max(1, min(500, (int)$limite));
            $offset = max(0, (int)$offset);
            $sql .= " LIMIT {$limite} OFFSET {$offset}";
            $this->setSQL($sql);
            return $this->search($data);
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    public function contarAltasHoy($fecha, $idDoctor = null)
    {
        try {
            $data = ['fecha' => $fecha];
            $sql = "SELECT COUNT(*) AS total FROM hospitalizacion WHERE estado = 'Realizada' AND DATE(fecha_hora_final) = :fecha";
            if ($idDoctor !== null && (int)$idDoctor > 0) {
                $sql .= " AND personal_id_personal = :id_doctor";
                $data['id_doctor'] = (int)$idDoctor;
            }
            $this->setSQL($sql);
            $result = $this->search($data, false);
            return (int)($result['total'] ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }















    // selecciono las hospitalizaciones pendientes con paginación, búsqueda y orden para DataTable
    public function selectsH($inicio = 0, $limite = 10, $buscar = '', $ordenColumna = 'id_hospitalizacion', $ordenDir = 'DESC')
    {
        try {
            $sql = "SELECT * FROM view_paciente_hospitalizado WHERE estado_hospitalizacion = 'Pendiente'";

            $data = [];

            if (!empty($buscar)) {
                $sql .= " AND (cedula LIKE :buscar OR nombre LIKE :buscar OR apellido LIKE :buscar)";
                $data['buscar'] = "%$buscar%";
            }

            $ordenColumna = in_array($ordenColumna, $this->columnasPermitidas) ? $ordenColumna : 'id_hospitalizacion';
            $ordenDir = in_array(strtoupper($ordenDir), $this->ordenesPermitidos) ? $ordenDir : 'DESC';

            $sql .= " GROUP BY id_hospitalizacion ORDER BY {$ordenColumna} {$ordenDir} LIMIT :inicio, :limite";

            $this->setSQL($sql);

            $data['inicio'] = (int)$inicio;
            $data['limite'] = (int)$limite;

            return $this->search($data);
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    // selecciono las hospitalizaciones realizadas con paginación, búsqueda y orden para DataTable
    public function selectsHR($inicio = 0, $limite = 10, $buscar = '', $ordenColumna = 'id_hospitalizacion', $ordenDir = 'DESC')
    {
        try {
            $sql = "SELECT * FROM view_paciente_hospitalizado 
                WHERE estado_hospitalizacion = 'Realizada'";

            $data = [];

            if (!empty($buscar)) {
                $sql .= " AND (cedula LIKE :buscar OR nombre LIKE :buscar OR apellido LIKE :buscar)";
                $data['buscar'] = "%$buscar%";
            }

            $ordenColumna = in_array($ordenColumna, $this->columnasPermitidas) ? $ordenColumna : 'id_hospitalizacion';
            $ordenDir = in_array(strtoupper($ordenDir), $this->ordenesPermitidos) ? $ordenDir : 'DESC';

            $sql .= " GROUP BY id_hospitalizacion ORDER BY {$ordenColumna} {$ordenDir} LIMIT :inicio, :limite";

            $this->setSQL($sql);

            $data['inicio'] = (int)$inicio;
            $data['limite'] = (int)$limite;

            $consulta = $this->search($data);
            return !empty($consulta) ? $consulta : false;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    // cuenta el total de hospitalizaciones según el estado (para recordsTotal/recordsFiltered de DataTable)
    public function contarTotalH($estadoHosp= 'Pendiente', $buscar = '')
    {
        $data = [
            'estadoHosp' => $estadoHosp
        ];

        // Debe contar exactamente lo mismo que lista selectsH(). Antes se
        // añadía "estado_usuario = 'ACT'" y, si el doctor estaba inactivo,
        // DataTables recibía 0 registros aunque mostrara la fila; eso rompía
        // la tabla (la primera celda quedaba con colspan).
        $sql = "SELECT COUNT(*) as total FROM view_paciente_hospitalizado 
            WHERE estado_hospitalizacion = :estadoHosp";

        if (!empty($buscar)) {
            $sql .= " AND (cedula LIKE :buscar OR nombre LIKE :buscar OR apellido LIKE :buscar)";
            $data['buscar'] = "%$buscar%";
        }

        $this->setSQL($sql);
        $resultado = $this->search($data, false);

        return $resultado['total'] ?? 0;
    }





















    public function selectDoctores()
    {
        try {
            $sql = "SELECT DISTINCT p.nombre, p.apellido, p.id_personal FROM personal p
        JOIN segurity.usuario u ON u.id_usuario = p.usuario AND u.estado = 'ACT'
        JOIN personal_has_serviciomedico phs ON phs.personal_id_personal = p.id_personal
        JOIN horarioydoctor hd ON hd.id_personal = p.id_personal
        JOIN horario h ON h.id_horario = hd.id_horario
        JOIN serviciomedico sm ON sm.id_servicioMedico = phs.serviciomedico_id_servicioMedico
        WHERE sm.estado = 'ACT'
        AND (sm.tipo = 'Examenes' OR ( h.diaslaborables = (
                                            CASE DAYOFWEEK(CURDATE())
                                                WHEN 1 THEN 'domingo'
                                                WHEN 2 THEN 'lunes'
                                                WHEN 3 THEN 'martes'
                                                WHEN 4 THEN 'miércoles'
                                                WHEN 5 THEN 'jueves'
                                                WHEN 6 THEN 'viernes'
                                                WHEN 7 THEN 'sábado'
                                            END
                                        )
                                        AND CURTIME() BETWEEN hd.horaDeEntrada AND hd.horaDeSalida
                                    )
        );";

            $this->setSQL($sql);
            $consulta = $this->read();
            return !empty($consulta) ? $consulta : false;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    public function selectServiciosDH()
    {
        try {

            $sql = "SELECT sh.id_hospitalizacion, sh.cantidad,sm.id_servicioMedico, sm.precio, sm.tipo, cs.nombre as categoria FROM servicios_hospitalizacion  sh INNER JOIN serviciomedico sm on sm.id_servicioMedico = sh.id_servicioMedico INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria WHERE sh.id_hospitalizacion =:id_hospitalizacion";
            $this->setSQL($sql);

            $consulta = $this->search(['id_hospitalizacion' => $this->getIdH()], true);

            return !empty($consulta) ? $consulta : [];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }




    public function selectServiciosD()
    {
        try {
            $sql = "SELECT DISTINCT sm.tipo, sm.precio, cs.nombre AS categoria, p.nombre, p.apellido, sm.id_servicioMedico, sm.tipo FROM serviciomedico sm INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria INNER JOIN personal_has_serviciomedico phs ON phs.serviciomedico_id_servicioMedico = sm.id_servicioMedico INNER JOIN personal p ON p.id_personal = phs.personal_id_personal INNER JOIN horarioydoctor hd ON hd.id_personal = p.id_personal INNER JOIN horario h ON h.id_horario = hd.id_horario WHERE sm.estado = 'ACT'
        AND (sm.tipo = 'Examenes' OR (
                        h.diaslaborables = (
                            CASE DAYOFWEEK(CURDATE())
                                WHEN 1 THEN 'domingo'
                                WHEN 2 THEN 'lunes'
                                WHEN 3 THEN 'martes'
                                WHEN 4 THEN 'miércoles'
                                WHEN 5 THEN 'jueves'
                                WHEN 6 THEN 'viernes'
                                WHEN 7 THEN 'sábado'
                            END
                        )
                        AND CURTIME() BETWEEN hd.horaDeEntrada AND hd.horaDeSalida
                    )
            );";

            $this->setSQL($sql);
            $consulta = $this->read();
            return !empty($consulta) ? $consulta : false;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }



    // validamos si el paciente existe
    public function validarPacienteH()
    {
        try {

            $sql = "SELECT cedula, id_paciente, nombre, apellido FROM paciente WHERE cedula = :cedula AND estado= 'ACT'";
            $this->setSQL($sql);

            $consulta = $this->search(['cedula' => $this->getCedula()], false);

            return !empty($consulta) ? $consulta : 0;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    // selecciono 6 tablas de la base de datos con el INNER JOIN, uso solo los datos que necesito.
    // selecciono el control de un paciente.
    public function select()
    {
        try {

            $sql = "SELECT con.id_control, con.historiaclinica, con.diagnostico, pac.id_paciente, pac.cedula, pac.nombre, pac.apellido, u.id_usuario, pe.nombre AS nombredoc, pe.apellido AS apellidodoc FROM control con INNER JOIN paciente pac ON con.id_paciente = pac.id_paciente INNER JOIN segurity.usuario u ON con.id_usuario = u.id_usuario INNER JOIN personal pe ON pe.usuario = u.id_usuario INNER JOIN personal_has_serviciomedico psm ON psm.personal_id_personal = pe.id_personal INNER JOIN serviciomedico sm ON sm.id_servicioMedico = psm.serviciomedico_id_servicioMedico WHERE pac.cedula = :cedula AND con.estado = 'ACT' AND sm.estado = 'ACT' AND u.estado = 'ACT' ORDER by con.id_control DESC LIMIT 1";
            $this->setSQL($sql);

            $consulta = $this->search(['cedula' => $this->getCedula()], false);

            return !empty($consulta) ? $consulta : 0;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    // selecciono todos los insumos
    public function selectsInsumos()
    {
        try {
            $sql = "SELECT ins.*, SUM(inv.cantidad_disponible) AS cantidad_disponible
                    FROM insumo ins
                    INNER JOIN entrada_insumo inv ON inv.id_insumo = ins.id_insumo
                    INNER JOIN entrada e ON e.id_entrada = inv.id_entrada
                    WHERE ins.estado = 'ACT' AND e.estado = 'ACT'
                        AND inv.fechaDeVencimiento > CURDATE()
                        AND inv.cantidad_disponible > 0
                    GROUP BY ins.id_insumo";

            $this->setSQL($sql);
            $consulta = $this->read();
            return !empty($consulta) ? $consulta : [];
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }



    // buscar insumos por nombre
    public function buscarInsumos()
    {
        try {

            $sql = "SELECT ins.*, en_in.*
                    FROM insumo ins
                    INNER JOIN entrada_insumo en_in ON en_in.id_insumo = ins.id_insumo
                    INNER JOIN entrada e ON e.id_entrada = en_in.id_entrada
                    WHERE ins.estado = 'ACT' AND e.estado = 'ACT'
                        AND en_in.fechaDeVencimiento > CURDATE()
                        AND en_in.cantidad_disponible > 0 AND ins.nombre LIKE :nombre";
            $this->setSQL($sql);

            $consulta = $this->search(['nombre' => "%" . $this->getNombreInsumo() . "%"], true);

            return !empty($consulta) ? $consulta : false;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    public function buscarUnInsumo()
    {
        try {

            $sql = "SELECT ins.id_insumo, inv.id_entradaDeInsumo, ins.nombre, ins.precio,
                        SUM(inv.cantidad_disponible) AS limite_insumo
                    FROM insumo ins
                    INNER JOIN entrada_insumo inv ON inv.id_insumo = ins.id_insumo
                    INNER JOIN entrada e ON e.id_entrada = inv.id_entrada
                    WHERE ins.estado = 'ACT' AND e.estado = 'ACT'
                        AND inv.fechaDeVencimiento > CURDATE()
                        AND inv.cantidad_disponible > 0 AND ins.id_insumo = :id
                    GROUP BY ins.id_insumo";
            $this->setSQL($sql);

            $idInsumo = $this->getIdInsumo();
            $id = is_array($idInsumo) ? $idInsumo[0] : $idInsumo;
            $consulta = $this->search(['id' => $id], false);

            return !empty($consulta) ? $consulta : false;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    // verifica si la hospitalización existe
    public function verificaHA()
    {
        try {

            $sql = "SELECT id_hospitalizacion FROM hospitalizacion WHERE id_paciente = :id_paciente AND estado = 'Pendiente' LIMIT 1;";
            $this->setSQL($sql);
            $consulta = $this->search(['id_paciente' => $this->getIdPaciente()], false);

            return !empty($consulta) ? true : false;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }


    public function insertarH()
    {

        try {
            $this->beginTransaction();

            $this->setSQL("SELECT id_paciente FROM paciente WHERE id_paciente = :id_paciente AND estado = 'ACT' FOR UPDATE");
            if (!$this->search(['id_paciente' => $this->getIdPaciente()], false)) {
                throw new \DomainException("El paciente no está activo o no existe.");
            }

            $this->setSQL("SELECT id_hospitalizacion FROM hospitalizacion WHERE id_paciente = :id_paciente AND estado = 'Pendiente' LIMIT 1 FOR UPDATE");
            if ($this->search(['id_paciente' => $this->getIdPaciente()], false)) {
                throw new \DomainException("El paciente ya tiene una hospitalización activa.");
            }

            $this->setSQL("SELECT COUNT(*) AS cantidad FROM hospitalizacion WHERE estado = 'Pendiente'");
            $activas = $this->search([], false);
            if ((int)($activas['cantidad'] ?? 0) >= 2) {
                throw new \DomainException("No hay camillas disponibles. El límite simultáneo es 2.");
            }

            $this->setSQL("SELECT p.id_personal FROM personal p
                           INNER JOIN segurity.usuario u ON u.id_usuario = p.usuario
                           WHERE p.id_personal = :id_personal AND u.estado = 'ACT'");
            if (!$this->search(['id_personal' => $this->getIdDoctor()], false)) {
                throw new \DomainException("El doctor seleccionado no está activo.");
            }

            $dataH = [
                'fecha_hora_inicio' => $this->getFechaHora(),
                'id_paciente' => $this->getIdPaciente(),
                'id_personal' => $this->getIdDoctor()
            ];

            $sql = "INSERT INTO hospitalizacion (fecha_hora_inicio, precio_horas, precio_horas_MoEx, total, total_MoEx, id_paciente, fecha_hora_final, estado, personal_id_personal)  VALUES (:fecha_hora_inicio, 0.00, 0.00, 0.00, 0.00, :id_paciente, '0000-00-00 00:00:00', 'Pendiente', :id_personal);";
            $this->setSQL($sql);
            //devuelve el id de la hospitalización.
            $idH = $this->create($dataH);
            $idHospitalizacion = $idH;
            $idInsumos = $this->getIdInsumo();
            // si hay un id del insumo devuelve verdadero si no, devuelve falso
            if ($idInsumos) {

                $cantidad = $this->getCantidadIns();
                $contadorC = 0;

                foreach ($idInsumos as $idI) {

                    $lotes = $this->descontarLotesDisponibles(
                        $idI,
                        (int)$cantidad[$contadorC]
                    );
                    $this->registrarInsumosHospitalizacion($idHospitalizacion, $lotes);
                    $contadorC++;
                }
            }

            $idServicio = $this->getIdServicio();
            // si hay un id del servicio devuelve verdadero si no, devuelve falso
            if ($idServicio) {

                $cantidadS =  $this->getCantidadSer();
                $contador = 0;
                foreach ($idServicio as $idS) {

                    // insertar servicio de la hospitalización
                    $sql = "INSERT INTO servicios_hospitalizacion(id_hospitalizacion, id_servicioMedico, cantidad) VALUES (:id_hospitalizacion, :id_servicioMedico, :cantidad)";
                    $this->setSQL($sql);
                    $data = [
                        'id_hospitalizacion' => $idHospitalizacion,
                        'id_servicioMedico' => $idS,
                        'cantidad' => $cantidadS[$contador]
                    ];
                    //devuelve el id de la hospitalización.
                    $this->create($data);

                    $contador++;
                }
            }

            // seleccionamos el id del
            $sql = "SELECT u.id_usuario FROM segurity.usuario u JOIN bd.personal p ON p.usuario = u.id_usuario WHERE p.id_personal = :id_personal LIMIT 1;";
            $this->setSQL($sql);
            $data = [
                'id_personal' => $this->getIdDoctor()
            ];
            $consulta = $this->search($data, false);

            $idUsuario = !empty($consulta) ? $consulta : false;

            // insertar control
            $sql = "INSERT INTO control (id_paciente, id_usuario, diagnostico, medicamentosRecetados, fecha_control, fechaRegreso, nota, historiaclinica, estado, severidad) VALUES (:id_paciente, :id_usuario, :diagnostico, '', :fecha_control, '0000-00-00', '', :historial, 'DES', :severidad);";
            $this->setSQL($sql);
            $data = [
                'id_paciente' => $this->getIdPaciente(),
                'id_usuario' => $idUsuario["id_usuario"],
                'diagnostico' => $this->getDiagnostico(),
                'fecha_control' => $this->getFechaControl(),
                'historial' => $this->getHistorial(),
                'severidad' => $this->getSeveridad(),
            ];
            $idControlHospitalizacion = (int)$this->create($data);

            if ($idControlHospitalizacion <= 0) {
                throw new \DomainException("No se pudo crear el control de la hospitalización.");
            }

            // Guardar la relación directa hospitalización -> control.
            $this->setSQL("UPDATE hospitalizacion SET control_id_control = :control_id_control WHERE id_hospitalizacion = :id");
            $this->update(
                ['control_id_control' => $idControlHospitalizacion],
                $idHospitalizacion
            );


            $sql = "SELECT * from hospitalizacion where id_hospitalizacion=:id_hospitalizacion";
            $this->setSQL($sql);
            $data = $this->search(['id_hospitalizacion' => $idHospitalizacion], false);

            $this->commit();
            return ["exito", $data];
        } catch (\DomainException $e) {
            $this->rollBack();
            return $e->getMessage();
        } catch (\Throwable $e) {
            $this->rollBack();
            error_log('Fallo al crear hospitalización: ' . $e->getMessage());
            return 'No se pudo guardar la hospitalización. Verifique el stock vigente y los datos ingresados.';
        }
    }


    // traer insumos por el id de la hospitalización
    public function EInsumosM()
    {

        $sql = "SELECT h.id_hospitalizacion, t.id_insumoDeHospitalizacion, ins.id_insumo, t.cantidad, ins.nombre, ins.precio, h.fecha_hora_inicio, COALESCE(stock.limite_insumo, 0) AS limite_insumo, ins.medida
                FROM hospitalizacion h
                INNER JOIN paciente pac ON h.id_paciente = pac.id_paciente
                INNER JOIN control con ON con.id_paciente = pac.id_paciente
                INNER JOIN segurity.usuario u ON con.id_usuario = u.id_usuario
                INNER JOIN personal pe ON pe.usuario = u.id_usuario
                INNER JOIN personal_has_serviciomedico psm ON psm.personal_id_personal = pe.id_personal
                INNER JOIN serviciomedico sm ON sm.id_servicioMedico = psm.serviciomedico_id_servicioMedico
                INNER JOIN (
                    SELECT idh.id_hospitalizacion, inv2.id_insumo,
                           SUM(idh.cantidad) AS cantidad,
                           MIN(idh.id_insumoDeHospitalizacion) AS id_insumoDeHospitalizacion
                    FROM insumodehospitalizacion idh
                    INNER JOIN entrada_insumo inv2 ON idh.id_entradaDeInsumo = inv2.id_entradaDeInsumo
                    GROUP BY idh.id_hospitalizacion, inv2.id_insumo
                ) t ON t.id_hospitalizacion = h.id_hospitalizacion
                INNER JOIN insumo ins ON ins.id_insumo = t.id_insumo
                LEFT JOIN (
                    SELECT ei.id_insumo, SUM(ei.cantidad_disponible) AS limite_insumo
                    FROM entrada_insumo ei
                    INNER JOIN entrada e ON e.id_entrada = ei.id_entrada
                    WHERE ei.fechaDeVencimiento > CURDATE() AND e.estado = 'ACT'
                    GROUP BY ei.id_insumo
                ) stock ON stock.id_insumo = t.id_insumo
                WHERE con.estado = 'DES' AND u.estado = 'ACT' AND ins.estado = 'ACT' AND h.id_hospitalizacion = :id
                GROUP BY h.id_hospitalizacion, t.id_insumoDeHospitalizacion, ins.id_insumo, t.cantidad, ins.nombre, ins.precio, h.fecha_hora_inicio, stock.limite_insumo, ins.medida;";
        $this->setSQL($sql);
        $data = [
            'id' => $this->getIdH(),
        ];
        return $this->search($data, true);
    }

    public function datosControl()
    {
        // 1. Relación directa: hospitalizaciones nuevas.
        $sql = "SELECT con.id_control, con.id_paciente
                FROM hospitalizacion h
                INNER JOIN control con ON con.id_control = h.control_id_control
                WHERE h.id_hospitalizacion = :idHosp
                LIMIT 1";
        $this->setSQL($sql);
        $control = $this->search(['idHosp' => $this->getIdH()], false);

        if (!empty($control['id_control'])) {
            return $control;
        }

        // 2. Fallback para hospitalizaciones antiguas sin relación directa.
        $sql = "SELECT con.id_control, con.id_paciente
                FROM control con
                INNER JOIN hospitalizacion h ON h.id_paciente = con.id_paciente
                WHERE h.id_hospitalizacion = :idHosp
                ORDER BY con.id_control DESC
                LIMIT 1";
        $this->setSQL($sql);
        return $this->search(['idHosp' => $this->getIdH()], false);
    }


    public function editarH()
    {
        try {
            $this->beginTransaction();
            $huboCambios = false;
            // consulta el id del control
            $sql = "SELECT * from hospitalizacion where id_hospitalizacion=:id_hospitalizacion";
            $this->setSQL($sql);
            $data = [
                'id_hospitalizacion' => $this->getIdH(),
            ];
            $validar = $this->search($data, false);
            if ($validar == []) {
                throw new \DomainException("La hospitalización no existe.");
            }

            // consulta el id del control
            $idControl = $this->datosControl();

            if (empty($idControl['id_control'])) {
                throw new \DomainException("No se encontró el control asociado a la hospitalización.");
            }

            // Datos clínicos actuales del control para detectar cambios reales.
            $this->setSQL("SELECT historiaclinica, diagnostico FROM control WHERE id_control = :id");
            $controlActual = $this->search(['id' => $idControl['id_control']], false);
            if (!is_array($controlActual)) {
                $controlActual = [];
            }

            $huboCambios = (string)($controlActual['historiaclinica'] ?? '') !== (string)$this->getHistorial()
                || (string)($controlActual['diagnostico'] ?? '') !== (string)$this->getDiagnostico();

            // editar control
            $sql = "UPDATE control SET historiaclinica = :historial, diagnostico = :diagnostico WHERE id_control = :id ;";
            $this->setSQL($sql);
            $data = [
                "historial" => $this->getHistorial(),
                "diagnostico" => $this->getDiagnostico(),
            ];

            $this->update($data, $idControl["id_control"]);

            // es para a editar insumos
            // si hay un id del insumo de hospitalización devuelve verdadero si no, devuelve falso
            $cantidadE = $this->getCantidadE();
            $idIDH = $this->getIdInsH();
            if ($idIDH) {

                $contador = 0;

                foreach ($idIDH as $idInDHos) {

                    // Fila representativa del insumo (puede haber varias por multi-lote).
                    $sql = 'SELECT idh.id_insumoDeHospitalizacion, inv.id_insumo
                            FROM insumodehospitalizacion idh
                            INNER JOIN entrada_insumo inv ON idh.id_entradaDeInsumo = inv.id_entradaDeInsumo
                            WHERE idh.id_insumoDeHospitalizacion = :id
                            FOR UPDATE';
                    $this->setSQL($sql);
                    $fila = $this->search(['id' => $idInDHos], false);

                    if (!is_array($fila) || empty($fila['id_insumo'])) {
                        $contador++;
                        continue;
                    }

                    $idInsumo = (int)$fila['id_insumo'];

                    // Todas las filas del mismo insumo en esta hospitalización.
                    $sql = 'SELECT idh.id_insumoDeHospitalizacion, idh.id_entradaDeInsumo, idh.cantidad
                            FROM insumodehospitalizacion idh
                            INNER JOIN entrada_insumo inv ON idh.id_entradaDeInsumo = inv.id_entradaDeInsumo
                            WHERE idh.id_hospitalizacion = :id_hospitalizacion
                              AND inv.id_insumo = :id_insumo
                            FOR UPDATE';
                    $this->setSQL($sql);
                    $filas = $this->search([
                        'id_hospitalizacion' => $this->getIdH(),
                        'id_insumo' => $idInsumo,
                    ]);
                    if (!is_array($filas)) {
                        $filas = [];
                    }

                    $cantidadActual = 0;
                    foreach ($filas as $filaInsumo) {
                        $cantidadActual += (int)$filaInsumo['cantidad'];
                    }

                    $cantidadNueva = (int)$cantidadE[$contador];
                    if ($cantidadNueva !== $cantidadActual) {
                        $huboCambios = true;
                    }

                    if ($cantidadNueva > $cantidadActual) {
                        $lotes = $this->descontarLotesDisponibles($idInsumo, $cantidadNueva - $cantidadActual);
                        $this->registrarInsumosHospitalizacion($this->getIdH(), $lotes);
                    } elseif ($cantidadNueva < $cantidadActual) {
                        $this->devolverCantidadInsumoHospitalizacion($filas, $cantidadActual - $cantidadNueva);
                    }

                    $contador++;
                }
            }

            // es para agregar insumos
            // si hay un id del insumo devuelve verdadero si no, devuelve falso
            $idInsumosA = $this->getIdInsumosA();
            $cantidadA = $this->getCantidadA();
            if ($idInsumosA) {

                $contadorC = 0;

                foreach ($idInsumosA as $idIA) {

                    $lotes = $this->descontarLotesDisponibles(
                        $idIA,
                        (int)$cantidadA[$contadorC]
                    );
                    $this->registrarInsumosHospitalizacion($this->getIdH(), $lotes);
                    $huboCambios = true;

                    $contadorC++;
                }
            }

            // es para eliminar insumos
            // si hay un id del insumo eliminado devuelve verdadero si no, devuelve falso
            $idInsElim = $this->getIdInsElim();
            if ($idInsElim) {

                $contador = 0;
                foreach ($idInsElim as $idIAEl) {

                    // selecciono la cantidad del insumo existente de la hospitalización
                    $consulta = 'SELECT idh.id_insumoDeHospitalizacion, inv.id_insumo
                                 FROM insumodehospitalizacion idh
                                 INNER JOIN entrada_insumo inv ON idh.id_entradaDeInsumo = inv.id_entradaDeInsumo
                                 WHERE idh.id_insumoDeHospitalizacion = :id
                                 FOR UPDATE';
                    $this->setSQL($consulta);
                    $referencia = $this->search(['id' => $idIAEl], false);
                    if (!is_array($referencia) || empty($referencia['id_insumo'])) {
                        $contador++;
                        continue;
                    }

                    $consulta = 'SELECT idh.id_insumoDeHospitalizacion, idh.cantidad, idh.id_entradaDeInsumo
                                 FROM insumodehospitalizacion idh
                                 INNER JOIN entrada_insumo inv ON idh.id_entradaDeInsumo = inv.id_entradaDeInsumo
                                 WHERE idh.id_hospitalizacion = :id_hospitalizacion
                                   AND inv.id_insumo = :id_insumo
                                 FOR UPDATE';
                    $this->setSQL($consulta);
                    $filas = $this->search([
                        'id_hospitalizacion' => $this->getIdH(),
                        'id_insumo' => (int)$referencia['id_insumo'],
                    ]);

                    if (!is_array($filas) || empty($filas)) {
                        $contador++;
                        continue;
                    }

                    foreach ($filas as $fila) {
                        $this->devolverLoteHospitalizacion(
                            (int)$fila['id_entradaDeInsumo'],
                            (int)$fila['cantidad']
                        );

                        $sql = 'DELETE FROM insumodehospitalizacion WHERE id_insumoDeHospitalizacion = :id_insumo_eliminado';
                        $this->setSQL($sql);
                        $this->delete(['id_insumo_eliminado' => $fila['id_insumoDeHospitalizacion']]);
                        $huboCambios = true;
                    }

                    $contador++;
                }
            }

            // servicios
            $datosSHBD = $this->selectServiciosDH($this->getIdH());
            if (!$datosSHBD) {
                $datosSHBD = [];
            }
            $servAnterioresIdC = [];
            $idsServAnteriores = [];
            foreach ($datosSHBD as $i => $datos) {
                $id = (int)$datos['id_servicioMedico'];
                // sirve como los ... en php en un array , array vacio
                $idsServAnteriores[$i] = $id;
                $servAnterioresIdC[$id] = (int)$datos['cantidad'];
            }
            $idServicio = $this->getIdServicio();
            $cantidadS = $this->getCantidadSer();
            // devuelve el valor del array en int y si no tiene nada devuelve un array vacío
            $idsServNuevos = array_map('intval', $idServicio ?? []);
            $cantServNuevas = $cantidadS ?? [];

            $servIdCNuevas = [];
            // se hace un mapeo, es como un obj con propiedades
            foreach ($idsServNuevos as $contador => $id) {
                // valida si alguno no tiene cantidad
                $servIdCNuevas[$id] = isset($cantServNuevas[$contador]) ? (int)$cantServNuevas[$contador] : 1;
            }
            // trae los elementos que estan en el (primer) array pero no en el (segundo)
            $servEliminados = array_diff($idsServAnteriores, $idsServNuevos);
            $servAgregados  = array_diff($idsServNuevos, $idsServAnteriores);
            // trae los elementos que estan en ambos 
            $servIguales    = array_intersect($idsServNuevos, $idsServAnteriores);

            // Eliminar servicios
            if ($servEliminados != null || $servEliminados != []) {
                $huboCambios = true;
                foreach ($servEliminados as $idSE) {

                    $sql = 'DELETE FROM servicios_hospitalizacion WHERE id_hospitalizacion = :id_hospitalizacion AND id_servicioMedico = :id_servicioMedico';
                    $this->setSQL($sql);
                    $this->delete([
                        'id_hospitalizacion' => $this->getIdH(),
                        'id_servicioMedico' => $idSE
                    ]);
                }
            }
            // Insertar servicios
            if ($servAgregados != null || $servAgregados != []) {
                $huboCambios = true;
                foreach ($servAgregados as $idSA) {
                    $sql = 'INSERT INTO servicios_hospitalizacion (id_hospitalizacion, id_servicioMedico, cantidad) VALUES (:id_hospitalizacion, :id_servicioMedico, :cantidad)';
                    $this->setSQL($sql);
                    $this->create([
                        'id_hospitalizacion' => $this->getIdH(),
                        'id_servicioMedico' => $idSA,
                        'cantidad' => $servIdCNuevas[$idSA]
                    ]);
                }
            }


            // Actualizar cantidades de servicios
            if (!empty($servIguales)) {
                foreach ($servIguales as $idS) {
                    if (($servAnterioresIdC[$idS] ?? null) !== ($servIdCNuevas[$idS] ?? null)) {
                        $huboCambios = true;
                    }
                    $sql = 'UPDATE servicios_hospitalizacion SET cantidad = :cantidad WHERE id_servicioMedico = :id_servicioMedico AND id_hospitalizacion = :id';
                    $this->setSQL($sql);
                    $this->update([
                        'id_servicioMedico' => $idS,
                        'cantidad' => $servIdCNuevas[$idS]
                    ], $this->getIdH());
                }
            }
            // $consulta->bindValue(":cantidad", (int)$servIdCNuevas[$idSA], PDO::PARAM_INT);


            $this->commit();
            return $huboCambios ? ["exito"] : ["sin_cambios"];
        } catch (\Throwable $e) {
            $this->rollBack();
            return $e->getMessage();
        }
    }

    // eliminación lógica
    public function eliminaLogicoPrivada()
    {
        try {
            $this->beginTransaction();

            $sql = "SELECT * from hospitalizacion where id_hospitalizacion=:id_hospitalizacion";
            $this->setSQL($sql);
            $validar = $this->search(['id_hospitalizacion' => $this->getIdH()], false);
            if (empty($validar)) {
                throw new \Exception("La hospitalización no existe.");
            }
            $this->setSQL("SELECT id_entradaDeInsumo, cantidad
                           FROM insumodehospitalizacion
                           WHERE id_hospitalizacion = :id");
            $datosIDH = $this->search(['id' => $this->getIdH()]);
            foreach ($datosIDH as $value) {
                $this->devolverLoteHospitalizacion(
                    $value['id_entradaDeInsumo'],
                    $value['cantidad']
                );
            }

            // Borrado lógico: la hospitalización deja de aparecer en pendientes.
            $this->setSQL("UPDATE hospitalizacion SET estado = 'DES' WHERE id_hospitalizacion = :id");
            $this->update_logic($this->getIdH());

            $this->commit();
            return ["exito"];
        } catch (\Exception $e) {
            $this->rollBack();
            return $e->getMessage();
        }
    }


    // buscar insumos de las hospitalizaciones existentes 
    public function buscarIEH()
    {
        $sql = "SELECT h.id_hospitalizacion, idh.id_insumoDeHospitalizacion, ins.id_insumo, idh.cantidad, ins.nombre, inv.cantidad_disponible AS cantidadEx, ins.precio, h.fecha_hora_inicio FROM hospitalizacion h INNER JOIN paciente pac ON h.id_paciente = pac.id_paciente INNER JOIN control con ON con.id_paciente = pac.id_paciente INNER JOIN segurity.usuario u ON con.id_usuario = u.id_usuario INNER JOIN personal pe ON pe.usuario = u.id_usuario INNER JOIN personal_has_serviciomedico psm ON psm.personal_id_personal = pe.id_personal INNER JOIN serviciomedico sm ON sm.id_servicioMedico = psm.serviciomedico_id_servicioMedico INNER JOIN insumodehospitalizacion idh ON h.id_hospitalizacion = idh.id_hospitalizacion INNER JOIN entrada_insumo inv ON idh.id_entradaDeInsumo = inv.id_entradaDeInsumo INNER JOIN insumo ins ON inv.id_insumo = ins.id_insumo WHERE con.estado = 'DES' AND sm.estado = 'ACT' AND u.estado = 'ACT' AND ins.estado = 'ACT' AND h.estado = 'Pendiente';";

        $this->setSQL($sql);
        return $this->read();
    }

    public function facturarH()
    {
        try {
            $this->beginTransaction();

            $this->setSQL("SELECT fecha_hora_inicio, estado
                           FROM hospitalizacion
                           WHERE id_hospitalizacion = :id FOR UPDATE");
            $hospitalizacion = $this->search(['id' => $this->getIdH()], false);
            if (!$hospitalizacion || $hospitalizacion['estado'] !== 'Pendiente') {
                throw new \DomainException("La hospitalización no existe o ya fue cerrada.");
            }

            $zona = new \DateTimeZone('America/Caracas');
            $inicio = new \DateTimeImmutable($hospitalizacion['fecha_hora_inicio'], $zona);
            $fin = new \DateTimeImmutable($this->getFechaHoraFinal(), $zona);
            $segundos = $fin->getTimestamp() - $inicio->getTimestamp();
            if ($segundos <= 0) {
                throw new \DomainException("La fecha de inicio de la hospitalización no es válida.");
            }

            $horas = $segundos / 3600;

            $tasa = (float)tasaCambioActual();
            if (!is_finite($tasa) || $tasa <= 0) {
                // Si la sesión/API no tienen tasa, usamos la relación entre
                // las tarifas que el usuario ya configuró (Bs / USD).
                $tarifaBsFallback = (float)$this->getTarifaHora();
                $tarifaMEFallback = (float)$this->getTarifaHoraME();
                if ($tarifaBsFallback > 0 && $tarifaMEFallback > 0) {
                    $tasa = $tarifaBsFallback / $tarifaMEFallback;
                    error_log('Tasa de cambio: se usó la tarifa configurada (' . $tasa . ')');
                }
            }
            if (!is_finite($tasa) || $tasa <= 0) {
                throw new \DomainException("No se pudo obtener una tasa de cambio válida. Recargue la página e intente nuevamente.");
            }

            $tarifaME = (float)$this->getTarifaHoraME();
            if (!is_finite($tarifaME) || $tarifaME <= 0) {
                throw new \DomainException("La tarifa por hora en USD no es válida.");
            }

            // La tarifa en Bs se deriva de la tarifa USD y la tasa oficial.
            $tarifaBs = $tarifaME * $tasa;
            $monto = round($horas * $tarifaBs, 2);
            $montoME = round($horas * $tarifaME, 2);

            $this->setSQL("SELECT COALESCE(SUM(i.precio * ih.cantidad), 0) AS total_insumos
                           FROM insumodehospitalizacion ih
                           INNER JOIN entrada_insumo ei ON ei.id_entradaDeInsumo = ih.id_entradaDeInsumo
                           INNER JOIN insumo i ON i.id_insumo = ei.id_insumo
                           WHERE ih.id_hospitalizacion = :id");
            $insumos = $this->search(['id' => $this->getIdH()], false);
            $totalInsumosME = round((float)($insumos['total_insumos'] ?? 0), 2);

            $total = round($monto + ($totalInsumosME * $tasa), 2);
            $totalME = round($montoME + $totalInsumosME, 2);

            $sql = "UPDATE hospitalizacion SET precio_horas = :precio_horas ,precio_horas_MoEx = :precio_horas_me ,total= :total ,total_MoEx = :total_me ,fecha_hora_final = :fecha_hora_final WHERE id_hospitalizacion = :id";
            $this->setSQL($sql);
            $data = [
                'precio_horas' => $monto,
                'precio_horas_me' => $montoME,
                'total' => $total,
                'total_me' => $totalME,
                'fecha_hora_final' => $this->getFechaHoraFinal(),
            ];
            if (!$this->update($data, $this->getIdH())) {
                throw new \RuntimeException("No se pudieron guardar los importes de la hospitalización.");
            }

            $datosControl = $this->datosControl();

            if (empty($datosControl['id_control'])) {
                throw new \DomainException("No se encontró el control asociado a la hospitalización.");
            }

            $sql = 'UPDATE control SET medicamentosRecetados = :indicaciones, historiaclinica = :historial, diagnostico = :diagnostico, fechaRegreso = :fechaRegreso, nota = :nota, severidad = :severidad WHERE id_control = :id;';
            $this->setSQL($sql);
            $data = [
                "indicaciones" => $this->getIndicaciones(),
                "historial" => $this->getHistorial(),
                "diagnostico" => $this->getDiagnostico(),
                "fechaRegreso" => $this->getFechaDeRegreso(),
                "nota" => $this->getNota(),
                "severidad" => $this->getSeveridad(),
            ];
            $this->update($data, $datosControl["id_control"]);

            $patologias = array_values(array_unique(array_filter(
                (array)$this->getPatologiasId(),
                fn($p) => $p !== null && $p !== ''
            )));
            if ($patologias) {

                // primero se registra la patologia del paciente
                foreach ($patologias as $patologia) {

                    $sql = "INSERT INTO patologiadepaciente(id_paciente, id_control, id_patologia, fecha_registro) VALUES (:id_paciente, :id_control, :id_patologia, NOW()) ON DUPLICATE KEY UPDATE fecha_registro = VALUES(fecha_registro)";
                    $this->setSQL($sql);
                    $data = [
                        'id_paciente' => $datosControl["id_paciente"],
                        'id_control' => $datosControl["id_control"],
                        'id_patologia' => $patologia
                    ];
                    $this->create($data);
                }
            }
            // agrega el síntoma 
            $sintomas = is_array($this->getSintomasId()) ? $this->getSintomasId() : [];
            foreach ($sintomas as $sintoma) {
                $sql = "INSERT INTO sintomas_control(id_sintomas, id_control) VALUES (:sintoma,:idControl);";
                $this->setSQL($sql);
                $data = [
                    "sintoma" => $sintoma,
                    "idControl" => $datosControl["id_control"]
                ];
                $this->create($data);
            }

            $this->commit();
            return ["exito"];
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
    public function semaforo()
    {
        try {

            // verifica cuantas hospitalizaciones hay pendiente
            $sql = "SELECT COUNT(*) as cantidadP FROM hospitalizacion WHERE estado = 'Pendiente';";
            $this->setSQL($sql);
            $consulta = $this->read();

            return $consulta;
        } catch (\Exception $e) {
            print_r("ocurrio un error en hospitalización, intente mas tarde");
        }
    }

    // funciones reutilizables 
    private function validarSesion($idUsuario): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION['id_usuario']) && $idUsuario === null) {
            throw new \Exception('No hay sesión activa o usuario no autenticado.');
        }
    }

    private function descontarLotesDisponibles($idInsumo, $cantidad): array
    {
        $cantidad = (int)$cantidad;
        if ($cantidad <= 0) {
            throw new \InvalidArgumentException("La cantidad debe ser mayor que cero.");
        }

        $this->setSQL("SELECT ei.id_entradaDeInsumo, ei.cantidad_disponible
                       FROM entrada_insumo ei
                       INNER JOIN entrada e ON e.id_entrada = ei.id_entrada
                       INNER JOIN insumo i ON i.id_insumo = ei.id_insumo
                       WHERE ei.id_insumo = :id_insumo
                         AND ei.cantidad_disponible > 0
                         AND ei.fechaDeVencimiento > CURDATE()
                         AND e.estado = 'ACT' AND i.estado = 'ACT'
                       ORDER BY e.fechaDeIngreso ASC, ei.id_entradaDeInsumo ASC
                       FOR UPDATE");
        $lotes = $this->search(['id_insumo' => (int)$idInsumo]);

        if (!is_array($lotes) || empty($lotes)) {
            throw new \DomainException("No hay stock vigente suficiente para el insumo seleccionado.");
        }

        $disponible = 0;
        foreach ($lotes as $lote) {
            $disponible += (int)$lote['cantidad_disponible'];
        }

        if ($disponible < $cantidad) {
            throw new \DomainException(
                "No hay stock vigente suficiente para el insumo seleccionado. Disponible: $disponible, solicitado: $cantidad."
            );
        }

        $restante = $cantidad;
        $usados = [];
        foreach ($lotes as $lote) {
            if ($restante <= 0) {
                break;
            }

            $usar = min((int)$lote['cantidad_disponible'], $restante);
            if ($usar <= 0) {
                continue;
            }

            $this->setSQL("UPDATE entrada_insumo ei
                           INNER JOIN entrada e ON e.id_entrada = ei.id_entrada
                           INNER JOIN insumo i ON i.id_insumo = ei.id_insumo
                           SET ei.cantidad_disponible = ei.cantidad_disponible - :cantidad
                           WHERE ei.id_entradaDeInsumo = :id
                             AND ei.cantidad_disponible >= :minimo
                             AND ei.fechaDeVencimiento > CURDATE()
                             AND e.estado = 'ACT' AND i.estado = 'ACT'");
            if ($this->updateAffectedRows([
                'cantidad' => $usar,
                'minimo' => $usar,
            ], $lote['id_entradaDeInsumo']) !== 1) {
                throw new \DomainException("El stock cambió durante la operación. Intente nuevamente.");
            }

            $usados[] = [
                'id_entradaDeInsumo' => (int)$lote['id_entradaDeInsumo'],
                'cantidad' => $usar,
            ];
            $restante -= $usar;
        }

        if ($restante > 0) {
            throw new \DomainException("No hay stock vigente suficiente para el insumo seleccionado.");
        }

        return $usados;
    }

    private function registrarInsumosHospitalizacion($idHospitalizacion, array $lotes): void
    {
        foreach ($lotes as $lote) {
            $this->setSQL('INSERT INTO insumodehospitalizacion(id_hospitalizacion, id_entradaDeInsumo, cantidad) VALUES (:id_hospitalizacion, :id_entradaDeInsumo, :cantidad)');
            $insertado = $this->create([
                'id_hospitalizacion' => (int)$idHospitalizacion,
                'id_entradaDeInsumo' => (int)$lote['id_entradaDeInsumo'],
                'cantidad' => (int)$lote['cantidad'],
            ]);

            if (!$insertado) {
                throw new \RuntimeException("No se pudo registrar el insumo de la hospitalización.");
            }
        }
    }

    private function devolverCantidadInsumoHospitalizacion(array $filas, int $cantidad): void
    {
        $restante = $cantidad;
        foreach (array_reverse($filas) as $fila) {
            if ($restante <= 0) {
                break;
            }

            $cantidadFila = (int)$fila['cantidad'];
            if ($cantidadFila <= 0) {
                continue;
            }

            $devolver = min($cantidadFila, $restante);
            $this->devolverLoteHospitalizacion((int)$fila['id_entradaDeInsumo'], $devolver);

            $nuevaCantidad = $cantidadFila - $devolver;
            if ($nuevaCantidad > 0) {
                $this->setSQL('UPDATE insumodehospitalizacion SET cantidad = :cantidad WHERE id_insumoDeHospitalizacion = :id');
                $this->update(['cantidad' => $nuevaCantidad], $fila['id_insumoDeHospitalizacion']);
            } else {
                $this->setSQL('DELETE FROM insumodehospitalizacion WHERE id_insumoDeHospitalizacion = :id');
                $this->delete(['id' => $fila['id_insumoDeHospitalizacion']]);
            }

            $restante -= $devolver;
        }

        if ($restante > 0) {
            throw new \RuntimeException("No se pudo devolver la cantidad solicitada al inventario.");
        }
    }

    private function devolverLoteHospitalizacion($idEntrada, $cantidad): void
    {
        $this->setSQL("UPDATE entrada_insumo
                       SET cantidad_disponible = cantidad_disponible + :cantidad
                       WHERE id_entradaDeInsumo = :id");
        if ($this->updateAffectedRows([
            'cantidad' => (int)$cantidad,
        ], $idEntrada) !== 1) {
            throw new \DomainException("No se pudo devolver el insumo al lote de origen.");
        }
    }

    private function validarCamposObligatorios(array $campos): void
    {
        foreach ($campos as $campo) {
            if (empty($campo)) {
                throw new \Exception('No se permiten campos vacíos.');
            }
        }
    }


    //  funciones filtro 

    public function eliminaLogico($idUsuario)
    {
        $this->validarSesion($idUsuario);

        $this->validarCamposObligatorios([$this->idH]);
        return $this->eliminaLogicoPrivada();
    }






    // getter y setter.............
    // setter
    public function setIdH($idH)
    {
        if (!preg_match('/^[0-9]+$/', $idH)) {
            throw new \InvalidArgumentException('El ID no es válido.');
        }
        if ((int)$idH <= 0) {
            throw new \InvalidArgumentException('El ID debe ser mayor que cero.');
        }
        $this->idH = (int)$idH;
    }

    public function setIdInsumosA($idInsumosA)
    {
        // no hay id seleccionado
        if (empty($idInsumosA)) {
            $this->idInsumosA = null;
            return;
        }
        foreach ($idInsumosA as $id) {
            if (!preg_match('/^[0-9]+$/', $id)) {
                throw new \InvalidArgumentException('El ID no es válido.');
            }
            if ((int)$id <= 0) {
                throw new \InvalidArgumentException('El ID debe ser mayor que cero.');
            }
        }
        $this->idInsumosA = $idInsumosA;
    }

    public function setIdInsumo($idInsumo)
    {
        if (empty($idInsumo)) {
            $this->idInsumo = null;
            return;
        }
        // Si viene como string/int, convertir a array
        if (!is_array($idInsumo)) {
            $idInsumo = [$idInsumo];
        }
        foreach ($idInsumo as $id) {
            if (!preg_match('/^[0-9]+$/', $id)) {
                throw new \InvalidArgumentException('El ID del insumo no es válido.');
            }
            if ((int)$id <= 0) {
                throw new \InvalidArgumentException('El ID del insumo debe ser mayor que cero.');
            }
        }
        $this->idInsumo = $idInsumo;
    }

    public function setIdServicio($idServicio)
    {
        // no hay id seleccionado
        if (empty($idServicio)) {
            $this->idServicio = null;
            return;
        }

        foreach ($idServicio as $id) {
            if (!preg_match('/^[0-9]+$/', $id)) {
                throw new \InvalidArgumentException('El ID del servicio no es válido.');
            }
            if ((int)$id <= 0) {
                throw new \InvalidArgumentException('El ID del servicio debe ser mayor que cero.');
            }
        }
        $this->idServicio = $idServicio;
    }

    public function setNombreInsumo($nombreInsumo)
    {
        if (!preg_match("/^[A-Za-zÁÉÍÓÚáéíóúÑñ0-9\s\-\%]{3,50}$/", $nombreInsumo)) {
            throw new \InvalidArgumentException("El nombre del insumo no es válido.");
        }

        $this->nombreInsumo = $nombreInsumo;
    }

    public function setFechaHora($fechaHora)
    {
        // $d = new \DateTime($fechaHora);
        // $hoy = new \DateTime();
        // if ($d > $hoy) {
        //     throw new \InvalidArgumentException("La fecha no puede ser futura");
        // }
        $this->fechaHora = $fechaHora;
    }
    public function setFechaHoraFinal($fechaHoraFinal)
    {
        // $d = new \DateTime($fechaHoraFinal);
        // $hoy = new \DateTime();
        // if ($d > $hoy) {
        //     throw new \InvalidArgumentException("La fecha no puede ser futura");
        // }
        $this->fechaHoraFinal = $fechaHoraFinal;
    }

    public function setCantidadIns($cantidadIns)
    {
        if (empty($cantidadIns)) {
            $this->cantidadIns = null;
            return;
        }
        foreach ($cantidadIns as $cantidad) {
            if (!preg_match('/^[0-9]+$/', $cantidad)) {
                throw new \InvalidArgumentException('La cantidad no es válida.');
            }
            if ((int)$cantidad <= 0) {
                throw new \InvalidArgumentException('La cantidad debe ser mayor que cero.');
            }
        }
        $this->cantidadIns = $cantidadIns;
    }

    public function setCantidadSer($cantidadSer)
    {
        if (empty($cantidadSer)) {
            $this->cantidadSer = null;
            return;
        }
        foreach ($cantidadSer as $cantidad) {
            if (!preg_match('/^[0-9]+$/', $cantidad)) {
                throw new \InvalidArgumentException('La cantidad no es válida.');
            }
            if ((int)$cantidad <= 0) {
                throw new \InvalidArgumentException('La cantidad debe ser mayor que cero.');
            }
        }
        $this->cantidadSer = $cantidadSer;
    }

    public function setIdServiceElim($idServiceElim)
    {
        // Si está vacío, asignar null
        if (empty($idServiceElim)) {
            $this->idServiceElim = null;
            return;
        }

        // 🔥 Si es string, intentar decodificar JSON (viene de JavaScript)
        if (is_string($idServiceElim)) {
            $decodificado = json_decode($idServiceElim, true);
            if (is_array($decodificado) && !empty($decodificado)) {
                $idServiceElim = $decodificado;
            } else {
                // Si no es JSON válido, podría ser "123,456,789"
                $idServiceElim = array_map('trim', explode(',', $idServiceElim));
                $idServiceElim = array_filter($idServiceElim, 'strlen');
            }
        }

        // Si no es array, convertirlo a array
        if (!is_array($idServiceElim)) {
            $idServiceElim = [$idServiceElim];
        }

        // 🔥 Recorrer y validar cada ID
        $idsValidos = [];
        foreach ($idServiceElim as $id) {
            // Si el elemento es un array (por si vino anidado), extraer el ID
            if (is_array($id)) {
                $id = $id['id_detalle'] ?? $id['id'] ?? reset($id);
            }

            // Validar que sea numérico positivo
            if (is_numeric($id) && (int)$id > 0) {
                $idsValidos[] = (int)$id;
            }
        }

        // Si no hay IDs válidos, asignar null
        if (empty($idsValidos)) {
            $this->idServiceElim = null;
            return;
        }

        // Asignar el array de IDs válidos
        $this->idServiceElim = $idsValidos;
    }

    public function setIdInsH($idInsH)
    {
        // no hay insumo seleccionado
        if (empty($idInsH)) {
            $this->idInsH = null;
            return;
        }
        foreach ($idInsH as $id) {
            if (!preg_match('/^[0-9]+$/', $id)) {
                throw new \InvalidArgumentException('El ID no es válido.');
            }
            if ((int)$id <= 0) {
                throw new \InvalidArgumentException('El ID debe ser mayor que cero.');
            }
        }
        $this->idInsH = $idInsH;
    }

    public function setIdInsElim($idInsElim)
    {
        // Si está vacío, asignar null
        if (empty($idInsElim)) {
            $this->idInsElim = null;
            return;
        }

        // 🔥 Si es string, intentar decodificar JSON (viene de JavaScript)
        if (is_string($idInsElim)) {
            $decodificado = json_decode($idInsElim, true);
            if (is_array($decodificado) && !empty($decodificado)) {
                $idInsElim = $decodificado;
            } else {
                // Si no es JSON válido, podría ser "123,456,789"
                $idInsElim = array_map('trim', explode(',', $idInsElim));
                $idInsElim = array_filter($idInsElim, 'strlen');
            }
        }

        // Si no es array, convertirlo a array
        if (!is_array($idInsElim)) {
            $idInsElim = [$idInsElim];
        }

        // 🔥 Recorrer y validar cada ID
        $idsValidos = [];
        foreach ($idInsElim as $id) {
            // Si el elemento es un array (por si vino anidado), extraer el ID
            if (is_array($id)) {
                $id = $id['id_insumoDeHospitalizacion'] ?? $id['id'] ?? reset($id);
            }

            // Validar que sea numérico positivo
            if (is_numeric($id) && (int)$id > 0) {
                $idsValidos[] = (int)$id;
            }
        }

        // Si no hay IDs válidos, asignar null
        if (empty($idsValidos)) {
            $this->idInsElim = null;
            return;
        }

        // Asignar el array de IDs válidos
        $this->idInsElim = $idsValidos;
    }

    public function setCantidadE($cantidadE)
    {
        // no hay id seleccionado
        if (empty($cantidadE)) {
            $this->cantidadE = null;
            return;
        }
        foreach ($cantidadE as $cantidad) {
            if (!preg_match('/^[0-9]+$/', $cantidad)) {
                throw new \InvalidArgumentException('La cantidad no es válida.');
            }
            if ((int)$cantidad <= 0) {
                throw new \InvalidArgumentException('La cantidad debe ser mayor que cero.');
            }
        }
        $this->cantidadE = $cantidadE;
    }

    public function setCantidadA($cantidadA)
    {
        // no hay cantidad seleccionada
        if (empty($cantidadA)) {
            $this->cantidadA = null;
            return;
        }
        foreach ($cantidadA as $cantidad) {
            if (!preg_match('/^[0-9]+$/', $cantidad)) {
                throw new \InvalidArgumentException('La cantidad no es válida.');
            }
            if ((int)$cantidad <= 0) {
                throw new \InvalidArgumentException('La cantidad debe ser mayor que cero.');
            }
        }
        $this->cantidadA = $cantidadA;
    }

    public function setFechaControl($fechaControl)
    {
        $this->fechaControl = $fechaControl;
    }

    public function setMonto($monto)
    {
        $this->monto = $this->validarImporte($monto, 'El monto');
    }

    public function setMontoME($montoME)
    {
        $this->montoME = $this->validarImporte($montoME, 'El monto');
    }

    public function setTotal($total)
    {
        $this->total = $this->validarImporte($total, 'El total');
    }

    public function setTotalME($totalME)
    {
        $this->totalME = $this->validarImporte($totalME, 'El total');
    }

    private function validarImporte($valor, string $campo): float
    {
        if (!is_scalar($valor) || !preg_match('/^\d+(?:[.,]\d{1,2})?$/', (string)$valor)) {
            throw new \InvalidArgumentException("$campo no es válido.");
        }
        $importe = (float)str_replace(',', '.', (string)$valor);
        if (!is_finite($importe) || $importe <= 0 || $importe > 9999999999.99) {
            throw new \InvalidArgumentException("$campo debe ser positivo y no exceder el límite permitido.");
        }
        return round($importe, 2);
    }

    public function setTarifaHora($tarifa): void
    {
        $this->tarifaHora = $this->validarTarifa($tarifa);
    }

    public function setTarifaHoraME($tarifa): void
    {
        $this->tarifaHoraME = $this->validarTarifa($tarifa);
    }

    private function validarTarifa($valor): float
    {
        if (!is_scalar($valor) || !preg_match('/^\d+(?:[.,]\d{1,6})?$/', (string)$valor)) {
            throw new \InvalidArgumentException("La tarifa por hora no es válida.");
        }
        $tarifa = (float)str_replace(',', '.', (string)$valor);
        if (!is_finite($tarifa) || $tarifa <= 0 || $tarifa > 9999999999.99) {
            throw new \InvalidArgumentException("La tarifa por hora debe ser positiva y válida.");
        }
        return $tarifa;
    }

    public function getTarifaHora(): float
    {
        return $this->tarifaHora;
    }

    public function getTarifaHoraME(): float
    {
        return $this->tarifaHoraME;
    }
    public function setPatologiasId($patologias)
    {
        // no hay id seleccionado
        if (empty($patologias)) {
            $this->patologiasId = null;
            return;
        }
        foreach ($patologias as $patologia) {
            if (!preg_match('/^[0-9]+$/', $patologia)) {
                throw new \InvalidArgumentException('El ID no es válido.');
            }
            if ((int)$patologia <= 0) {
                throw new \InvalidArgumentException('El ID debe ser mayor que cero.');
            }
        }
        $this->patologiasId = $patologias;
    }
    public function setSintomasId($sintomasId)
    {
        // no hay id seleccionado
        if (empty($sintomasId)) {
            $this->sintomasId = null;
            return;
        }
        foreach ($sintomasId as $sintoma) {
            if (!preg_match('/^[0-9]+$/', $sintoma)) {
                throw new \InvalidArgumentException('El ID no es válido.');
            }
            if ((int)$sintoma <= 0) {
                throw new \InvalidArgumentException('El ID debe ser mayor que cero.');
            }
        }
        $this->sintomasId = $sintomasId;
    }

    public function setSeveridad($severidad)
    {
        $this->severidad = $severidad;
    }

    public function setNota($nota)
    {
        $this->nota = $nota;
    }

    public function setFechaRegreso($fechaRegreso)
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $fechaRegreso);
        $fechaHoy = date("Y-m-d");

        if (!$dt || $dt->format('Y-m-d') !== $fechaRegreso) {
            throw new \InvalidArgumentException("La fecha debe tener el formato YYYY-MM-DD.");
        }
        if ($fechaRegreso <= $fechaHoy) {
            throw new \InvalidArgumentException("La fecha no puede ser del pasado.");
        }

        $this->fechaRegreso = $fechaRegreso;
    }

    public function setDiagnostico($diagnostico)
    {
        if (!preg_match("~^[A-Za-z0-9áéíóúÁÉÍÓÚñÑ\s.,;:()/%°#\-¿?¡!\"'\n\r]{8,}$~u", (string)$diagnostico)) {
            throw new \InvalidArgumentException("el diagnostico debe estar completa y detallada.");
        }

        $this->diagnostico = $diagnostico;
    }


    public function setHistorial($historial)
    {
        if (!preg_match("~^[A-Za-z0-9áéíóúÁÉÍÓÚñÑ\s.,;:()/%°#\-¿?¡!\"'\n\r]{8,}$~u", (string)$historial)) {
            throw new \InvalidArgumentException("El historial debe estar completa y detallada.");
        }

        $this->historial = $historial;
    }

    public function setIndicaciones($indicaciones)
    {

        if (!preg_match("~^[A-Za-z0-9áéíóúÁÉÍÓÚñÑ\s.,;:()/%°#\-¿?¡!\"'\n\r]{8,}$~u", (string)$indicaciones)) {
            throw new \InvalidArgumentException("lasindicaciones debe estar completa y detallada.");
        }
        $this->indicaciones  = $indicaciones;
    }

    public function setCedula($cedula)
    {
        if (!preg_match("/^[1-9][0-9]{6,7}(-R[0-9]{1,2})?$/", (string)$cedula)) {
            throw new \InvalidArgumentException("La cédula debe contener entre 7 y 8 dígitos.");
        }
        $this->cedula = $cedula;
    }

    public function setIdPaciente($id_paciente)
    {
        if (!preg_match("/^[0-9]+$/", $id_paciente)) {
            throw new \InvalidArgumentException("El ID del paciente debe ser un número entero positivo.");
        }

        if ((int)$id_paciente <= 0) {
            throw new \InvalidArgumentException("El ID del paciente debe ser mayor que cero.");
        }

        $this->id_paciente = (int)$id_paciente;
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



    // getters
    public function getIdDoctor()
    {
        return $this->id_doctor;
    }

    public function getIdPaciente()
    {
        return $this->id_paciente;
    }

    public function getCedula()
    {
        return $this->cedula;
    }

    public function getIndicaciones()
    {
        return $this->indicaciones;
    }

    public function getHistorial()
    {
        return $this->historial;
    }

    public function getDiagnostico()
    {
        return $this->diagnostico;
    }

    public function getFechaDeRegreso()
    {
        return $this->fechaRegreso;
    }

    public function getNota()
    {
        return $this->nota;
    }

    public function getSeveridad()
    {
        return $this->severidad;
    }

    public function getPatologiasId()
    {
        return $this->patologiasId;
    }
    public function getSintomasId()
    {
        return $this->sintomasId;
    }

    public function getTotal()
    {
        return $this->total;
    }

    public function getTotalME()
    {
        return $this->totalME;
    }

    public function getMonto()
    {
        return $this->monto;
    }

    public function getMontoME()
    {
        return $this->montoME;
    }

    public function getFechaHoraFinal()
    {
        return $this->fechaHoraFinal;
    }

    public function getIdInsumosA()
    {
        return $this->idInsumosA;
    }

    public function getCantidadE()
    {
        return $this->cantidadE;
    }
    public function getCantidadA()
    {
        return $this->cantidadA;
    }

    public function getIdInsElim()
    {
        if (empty($this->idInsElim)) {
            return null;
        }
        if (!is_array($this->idInsElim)) {
            return [$this->idInsElim];
        }
        return $this->idInsElim;
    }

    public function getIdInsH()
    {
        return $this->idInsH;
    }

    public function getFechaControl()
    {
        return $this->fechaControl;
    }

    public function getIdServicio()
    {
        return $this->idServicio;
    }

    public function getIdInsumo()
    {
        return $this->idInsumo;
    }

    public function getIdH()
    {
        return $this->idH;
    }

    public function getNombreInsumo()
    {
        return $this->nombreInsumo;
    }

    public function getFechaHora()
    {
        return $this->fechaHora;
    }

    public function getCantidadIns()
    {
        return $this->cantidadIns;
    }

    public function getCantidadSer()
    {
        return $this->cantidadSer;
    }

    
}
