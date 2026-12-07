<?php

namespace App\modelos;

//consulta datos clínicos de pacientes para el componente FastAPI.
class ModeloApi extends ModelBase
{
    public function __construct(bool $dbSystem = true)
    {
        parent::__construct($dbSystem);
    }

    //comprueba si el usuario pertenece al personal del centro.
    public function esPersonalDelCentro(int $idUsuario): bool
    {
        $this->setSQL("SELECT 1 AS existe FROM personal WHERE usuario = :id_usuario LIMIT 1");
        $fila = $this->search(['id_usuario' => $idUsuario], false);

        return !empty($fila);
    }

    /**
     * Indica si el usuario tiene rol Administrador o Superadmin.
     * Se usa para permitir el alcance completo en la API.
     */
    public function esAdministrador(int $idUsuario): bool
    {
        $this->setSQL(
            "SELECT id_rol FROM segurity.usuario
             WHERE id_usuario = :id_usuario AND estado = 'ACT'
             LIMIT 1"
        );
        $fila = $this->search(['id_usuario' => $idUsuario], false);

        return !empty($fila) && in_array((int)$fila['id_rol'], [1, 10], true);
    }

    /**
     * Indica si el doctor tiene relación clínica con el paciente: un control
     * activo suyo o una cita vigente/realizada.
     */
    public function pacienteDelDoctor(int $idUsuario, int $idPaciente): bool
    {
        $this->setSQL(
            "SELECT 1 AS existe FROM control c
             WHERE c.id_usuario = :id_usuario
               AND c.id_paciente = :id_paciente
               AND c.estado = 'ACT'
             LIMIT 1"
        );
        $fila = $this->search(
            ['id_usuario' => $idUsuario, 'id_paciente' => $idPaciente],
            false
        );
        if (!empty($fila)) {
            return true;
        }

        $this->setSQL(
            "SELECT 1 AS existe FROM cita c
             INNER JOIN personal pe ON pe.id_personal = c.doctor
             WHERE pe.usuario = :id_usuario
               AND c.paciente_id_paciente = :id_paciente
               AND c.estado IN ('Pendiente', 'Reservado', 'Realizadas')
             LIMIT 1"
        );
        $fila = $this->search(
            ['id_usuario' => $idUsuario, 'id_paciente' => $idPaciente],
            false
        );

        return !empty($fila);
    }

    /**
     * Devuelve el paciente asociado al usuario por cédula, o null si no hay.
     */
    public function pacienteDeUsuario(int $idUsuario): ?array
    {
        $this->setSQL(
            "SELECT p.id_paciente, p.cedula, p.nombre, p.apellido, p.genero, p.fn, p.estado_salud
             FROM personal pe
             INNER JOIN paciente p ON p.cedula = pe.cedula
             WHERE pe.usuario = :id_usuario
             LIMIT 1"
        );

        $fila = $this->search(['id_usuario' => $idUsuario], false);
        return $fila ?: null;
    }

    //devuelve el historial de controles y síntomas de un paciente.
    public function historialDePaciente(int $idPaciente): array
    {
        $this->setSQL(
            "SELECT c.id_control, c.fecha_control, c.fechaRegreso, c.diagnostico,
                    c.historiaclinica, c.medicamentosRecetados, c.nota, c.severidad, c.estado,
                    GROUP_CONCAT(s.nombre SEPARATOR ', ') AS sintomas
             FROM control c
             LEFT JOIN sintomas_control sc ON sc.id_control = c.id_control
             LEFT JOIN sintomas s ON s.id_sintomas = sc.id_sintomas
             WHERE c.id_paciente = :id_paciente
             GROUP BY c.id_control
             ORDER BY c.fecha_control DESC"
        );

        return $this->search(['id_paciente' => $idPaciente]) ?: [];
    }

    /**
     * Citas del paciente (con la categoría/servicio).
     */
    public function citasDePaciente(int $idPaciente): array
    {
        $this->setSQL(
            "SELECT c.id_cita, c.fecha, c.hora, c.estado, cs.nombre AS categoria
             FROM cita c
             INNER JOIN serviciomedico sm ON sm.id_servicioMedico = c.serviciomedico_id_servicioMedico
             INNER JOIN categoria_servicio cs ON cs.id_categoria = sm.id_categoria
             WHERE c.paciente_id_paciente = :id_paciente
             ORDER BY c.fecha DESC, c.hora DESC"
        );

        return $this->search(['id_paciente' => $idPaciente]) ?: [];
    }

    /**
     * Hospitalizaciones del paciente.
     */
    public function hospitalizacionesDePaciente(int $idPaciente): array
    {
        $this->setSQL(
            "SELECT id_hospitalizacion, fecha_hora_inicio, fecha_hora_final, estado, total
             FROM hospitalizacion
             WHERE id_paciente = :id_paciente
             ORDER BY fecha_hora_inicio DESC"
        );

        return $this->search(['id_paciente' => $idPaciente]) ?: [];
    }

    /**
     * Busca pacientes por cédula, nombre o apellido (máximo 10 resultados).
     */
    public function buscarPacientes(string $q): array
    {
        $buscar = '%' . $q . '%';
        $this->setSQL(
            "SELECT id_paciente, nacionalidad, cedula, nombre, apellido
             FROM paciente
             WHERE estado = 'ACT'
               AND (cedula LIKE :buscar OR nombre LIKE :buscar OR apellido LIKE :buscar)
             ORDER BY nombre, apellido
             LIMIT 10"
        );

        return $this->search(['buscar' => $buscar]) ?: [];
    }

    //devuelve controles recientes del paciente y sus síntomas.
    public function controlesRecientes(int $idPaciente, int $meses = 6): array
    {
        $meses = max(1, min($meses, 24));

        $this->setSQL(
            "SELECT c.id_control, c.fecha_control, c.diagnostico, c.historiaclinica,
                    c.medicamentosRecetados, c.nota, c.severidad,
                    GROUP_CONCAT(s.nombre SEPARATOR ', ') AS sintomas
             FROM control c
             LEFT JOIN sintomas_control sc ON sc.id_control = c.id_control
             LEFT JOIN sintomas s ON s.id_sintomas = sc.id_sintomas
             WHERE c.id_paciente = :id_paciente
               AND c.fecha_control >= (NOW() - INTERVAL {$meses} MONTH)
             GROUP BY c.id_control
             ORDER BY c.fecha_control DESC
             LIMIT 20"
        );

        $recientes = $this->search(['id_paciente' => $idPaciente]) ?: [];
        if ($recientes) {
            return $recientes;
        }

        $this->setSQL(
            "SELECT c.id_control, c.fecha_control, c.diagnostico, c.historiaclinica,
                    c.medicamentosRecetados, c.nota, c.severidad,
                    GROUP_CONCAT(s.nombre SEPARATOR ', ') AS sintomas
             FROM control c
             LEFT JOIN sintomas_control sc ON sc.id_control = c.id_control
             LEFT JOIN sintomas s ON s.id_sintomas = sc.id_sintomas
             WHERE c.id_paciente = :id_paciente
             GROUP BY c.id_control
             ORDER BY c.fecha_control DESC
             LIMIT 5"
        );

        return $this->search(['id_paciente' => $idPaciente]) ?: [];
    }

    /**
     * Patologías diagnosticadas al paciente (con fecha de registro).
     */
    public function patologiasDePaciente(int $idPaciente): array
    {
        $this->setSQL(
            "SELECT p.nombre_patologia, pd.fecha_registro
             FROM patologiadepaciente pd
             INNER JOIN patologia p ON p.id_patologia = pd.id_patologia
             WHERE pd.id_paciente = :id_paciente
             ORDER BY pd.fecha_registro DESC"
        );

        return $this->search(['id_paciente' => $idPaciente]) ?: [];
    }
}
