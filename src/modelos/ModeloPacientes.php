<?php

namespace App\modelos;

use App\modelos\ModelBase;

class ModeloPacientes extends ModelBase
{
	private $id_paciente, $nacionalidad, $cedula, $cedulaRegistrada, $nombre, $apellido, $telefono, $direccion, $fn, $genero;
	// lista blanca de columnas permitidas
	private $columnasPermitidas = ['id_paciente', 'cedula', 'nombre', 'apellido', 'telefono', 'direccion'];
	private $columnasPermitidasHistorial = ['id_control', 'cedula', 'nombre_paciente', 'fecha_control', 'diagnostico', 'severidad', 'doctor_nombre'];
	private $ordenesPermitidos = ['ASC', 'DESC'];

	public function __construct($dbSystem = true)
	{
		parent::__construct($dbSystem);
	}


	public function index($inicio = 0, $limite = 10, $buscar = '', $ordenColumna = 'id_paciente', $ordenDir = 'DESC', $idUsuario = null, $idPersonal = null)
	{
		try {
			
			$sql = "SELECT id_paciente, nacionalidad, cedula, nombre, apellido, telefono, direccion, fn, genero, estado_salud 
                FROM paciente 
                WHERE estado = 'ACT'";

			$data = [];

			if (!empty($buscar)) {
				$sql .= " AND (cedula LIKE :buscar OR nombre LIKE :buscar OR apellido LIKE :buscar)";
				$data['buscar'] = "%$buscar%";
			}

			$filtroMios = $this->condicionMisPacientes($idUsuario, $idPersonal, $data);
			if ($filtroMios !== '') {
				$sql .= " AND ({$filtroMios})";
			}

			$ordenColumna = in_array($ordenColumna, $this->columnasPermitidas) ? $ordenColumna : 'id_paciente';
			$ordenDir = in_array(strtoupper($ordenDir), $this->ordenesPermitidos) ? $ordenDir : 'DESC';
			
			$sql .= " ORDER BY {$ordenColumna} {$ordenDir} LIMIT :inicio, :limite";

			$this->setSQL($sql);

			$data['inicio'] = (int)$inicio;
			$data['limite'] = (int)$limite;
			return $this->search($data);
		} catch (\Exception $e) {
			return $e->getMessage();
		}
	}


	public function indexHistorial($inicio = 0, $limite = 10, $buscar = '', $ordenColumna = 'id_control', $ordenDir = 'DESC')
	{
		try {
			$sql = "SELECT 
                        c.id_control,
                        c.id_paciente,
                        p.cedula,
                        p.nacionalidad,
                        CONCAT(p.nombre,' ',p.apellido) AS nombre_paciente,
                        p.estado_salud,
                        c.fecha_control,
                        c.fechaRegreso,
                        c.severidad,
                        c.diagnostico,
                        c.historiaclinica,
                        c.medicamentosRecetados,
                        TRIM(CONCAT(COALESCE(pe.nombre,''), ' ', COALESCE(pe.apellido,''))) AS doctor_nombre
                    FROM control c
                    INNER JOIN paciente p ON c.id_paciente = p.id_paciente
                    LEFT JOIN personal pe ON pe.usuario = c.id_usuario
                    WHERE c.estado = 'ACT'";
			$data = [];
			if (!empty($buscar)) {
				$sql .= " AND (p.cedula LIKE :buscar OR p.nombre LIKE :buscar OR p.apellido LIKE :buscar)";
				$data['buscar'] = "%$buscar%";
			}
			$ordenColumna = in_array($ordenColumna, $this->columnasPermitidasHistorial) ? $ordenColumna : 'id_control';
			$ordenDir = in_array(strtoupper($ordenDir), $this->ordenesPermitidos) ? $ordenDir : 'DESC';
			$sql .= " ORDER BY {$ordenColumna} {$ordenDir} LIMIT :inicio, :limite";

			$this->setSQL($sql);
			$data['inicio'] = (int)$inicio;
			$data['limite'] = (int)$limite;

			return $this->search($data);
		} catch (\Exception $e) {
			return [];
		}
	}

	public function indexPapelera($inicio = 0, $limite = 10, $buscar = '', $ordenColumna = 'id_paciente', $ordenDir = 'DESC')
	{
		try {

			$sql = "SELECT id_paciente, nacionalidad, cedula, nombre, apellido, telefono, direccion, fn, genero, estado_salud 
                FROM paciente 
                WHERE estado = 'DES'";

			$data = [];

			if (!empty($buscar)) {
				$sql .= " AND (cedula LIKE :buscar OR nombre LIKE :buscar OR apellido LIKE :buscar)";
				$data['buscar'] = "%$buscar%";
			}

			$ordenColumna = in_array($ordenColumna, $this->columnasPermitidas) ? $ordenColumna : 'id_paciente';
			$ordenDir = in_array(strtoupper($ordenDir), $this->ordenesPermitidos) ? $ordenDir : 'DESC';
			
			$sql .= " ORDER BY {$ordenColumna} {$ordenDir} LIMIT :inicio, :limite";

			$this->setSQL($sql);

			$data['inicio'] = (int)$inicio;
			$data['limite'] = (int)$limite;
			return $this->search($data);
		} catch (\Exception $e) {
			return $e->getMessage();
		}
	}

	//nuevo metodo para calcular el total de registros para mostrar en datatable
	public function contarTotalPacientes(string $estado, $buscar = '', $idUsuario = null, $idPersonal = null)
	{
		$data = [
			'estado' => $estado
		];
		$sql = "SELECT COUNT(*) as total FROM paciente WHERE estado =:estado";
		if (!empty($buscar)) {
			$sql .= " AND (cedula LIKE :buscar OR nombre LIKE :buscar OR apellido LIKE :buscar)";
			$data['buscar'] = "%$buscar%";
		}

		$filtroMios = $this->condicionMisPacientes($idUsuario, $idPersonal, $data);
		if ($filtroMios !== '') {
			$sql .= " AND ({$filtroMios})";
		}

		$this->setSQL($sql);
		$resultado = $this->search($data, false);

		return $resultado['total'] ?? 0;
	}

	/**
	 * Condición de "Mis pacientes": pacientes con un control activo del
	 * usuario o con una cita vigente/realizada del doctor.
	 * Agrega los parámetros de bind a $data y devuelve la condición SQL.
	 */
	private function condicionMisPacientes($idUsuario, $idPersonal, array &$data): string
	{
		$condiciones = [];

		if ($idUsuario !== null && (int)$idUsuario > 0) {
			$condiciones[] = "EXISTS (SELECT 1 FROM control c WHERE c.id_paciente = paciente.id_paciente AND c.id_usuario = :id_usuario_mios AND c.estado = 'ACT')";
			$data['id_usuario_mios'] = (int)$idUsuario;
		}

		if ($idPersonal !== null && (int)$idPersonal > 0) {
			$condiciones[] = "EXISTS (SELECT 1 FROM cita ci WHERE ci.paciente_id_paciente = paciente.id_paciente AND ci.doctor = :id_personal_mios AND ci.estado IN ('Pendiente','Reservado','Realizadas'))";
			$data['id_personal_mios'] = (int)$idPersonal;
		}

		return implode(' OR ', $condiciones);
	}

	//nuevo metodo para calcular el total de registros para mostrar en datatable
	public function contarTotalHistorial($buscar = '')
	{
		$data = [];
		$sql = "SELECT COUNT(*) as total
                FROM control c
                INNER JOIN paciente p ON c.id_paciente = p.id_paciente
                WHERE c.estado = 'ACT'";
		if (!empty($buscar)) {
			$sql .= " AND (p.cedula LIKE :buscar OR p.nombre LIKE :buscar OR p.apellido LIKE :buscar)";
			$data['buscar'] = "%$buscar%";
		}

		$this->setSQL($sql);
		$resultado = $this->search($data, false);

		return $resultado['total'] ?? 0;
	}

	// ── PRIVADOS (lógica pura de BD) ─────────────────────────────────────────

	private function insertar()
	{
		try {
			$data = [
				'nacionalidad' => $this->getNacionalidad(),
				'cedula'       => $this->getCedula(),
				'nombre'       => $this->getNombre(),
				'apellido'     => $this->getApellido(),
				'telefono'     => $this->getTelefono(),
				'direccion'    => $this->getDireccion(),
				'fn'           => $this->getFn(),
				'genero'       => $this->getGenero(),
				'estado'       => 'ACT'
			];

			if ($this->validarCedula(['cedula' => $this->getCedula()])) {
				throw new \Exception("La cédula ya está registrada.");
			}

			$sql = "INSERT INTO paciente 
                        (nacionalidad, cedula, nombre, apellido, telefono, direccion, fn, genero, estado)
                    VALUES 
                        (:nacionalidad, :cedula, :nombre, :apellido, :telefono, :direccion, :fn, :genero, :estado)";
			$this->setSQL($sql);
			$this->create($data);

			return ['exito', $data];
		} catch (\PDOException $e) {
			error_log("Error SQL al guardar paciente: " . $e->getMessage());
			return 'Error al guardar el paciente.';
		} catch (\Exception $e) {
			return $e->getMessage();
		}
	}

	private function update_paciente()
	{
		try {
			$data  = [
				'nacionalidad' => $this->getNacionalidad(),
				'cedula'       => $this->getCedula(),
				'nombre'       => $this->getNombre(),
				'apellido'     => $this->getApellido(),
				'telefono'     => $this->getTelefono(),
				'direccion'    => $this->getDireccion(),
				'fn'           => $this->getFn(),
				'genero'       => $this->getGenero()
			];
			$data2 = ['id_paciente' => $this->getIdPaciente()];

			$sql = "SELECT id_paciente FROM paciente WHERE id_paciente = :id_paciente";
			$this->setSQL($sql);
			if ($this->search($data2, false) == []) {
				throw new \Exception("El id del paciente no existe.");
			}

			$cedulaEnBD = $this->validarCedula(['cedula' => $this->getCedula()], true);

			// Si la cédula no cambió, actualiza directo; si cambió, verifica duplicado
			if ($this->getCedulaRegistrada() !== $cedulaEnBD) {
				if ($this->validarCedula(['cedula' => $this->getCedula()])) {
					throw new \Exception("La cédula ya está registrada.");
				}
			}

			$sql = "UPDATE paciente 
                    SET nacionalidad=:nacionalidad, cedula=:cedula, nombre=:nombre,
                        apellido=:apellido, telefono=:telefono, direccion=:direccion,
                        fn=:fn, genero=:genero
                    WHERE id_paciente = :id";
			$this->setSQL($sql);
			$this->update($data, $this->getIdPaciente());

			return ["exito"];
		} catch (\PDOException $e) {
			error_log("Error SQL al actualizar paciente: " . $e->getMessage());
			return 'No se pudo actualizar el paciente.';
		} catch (\Exception $e) {
			return $e->getMessage();
		}
	}

	private function delete_paciente($estado = 'DES')
	{
		try {
			$data = ['id_paciente' => $this->getIdPaciente()];

			$sql = "SELECT id_paciente FROM paciente WHERE id_paciente = :id_paciente";
			$this->setSQL($sql);
			if ($this->search($data, false) == []) {
				throw new \Exception("El id del paciente no existe.");
			}

			$sql = "UPDATE paciente SET estado = :estado WHERE id_paciente = :id";
			$this->setSQL($sql);
			$this->update(['estado'=>$estado],$data['id_paciente']);

			return ["exito"];
		} catch (\Exception $e) {
			return $e->getMessage();
		}
	}


	/**
	 * Genera una cédula de referencia para un menor a partir de la cédula del
	 * representante: 12345678-R1, 12345678-R2, etc. La parte numérica permite
	 * localizar al representante en la tabla cliente al facturar.
	 */
	public function generarCedulaMenor($cedulaRepresentante)
	{
		$cedulaRepresentante = trim((string)$cedulaRepresentante);
		if (!preg_match("/^[1-9][0-9]{6,7}$/", $cedulaRepresentante)) {
			throw new \InvalidArgumentException("La cédula del representante debe tener entre 7 y 8 dígitos.");
		}

		for ($i = 1; $i <= 99; $i++) {
			$candidata = $cedulaRepresentante . '-R' . $i;
			$this->setSQL("SELECT cedula FROM paciente WHERE cedula = :cedula");
			$existe = $this->search(['cedula' => $candidata], false);
			if (empty($existe)) {
				return $candidata;
			}
		}

		throw new \InvalidArgumentException("No se pudo generar una cédula única para el menor. Verifique las cédulas existentes.");
	}

	/**
	 * Devuelve el paciente activo con la cédula indicada, o null.
	 */
	public function buscarPorCedula($cedula)
	{
		$cedula = trim((string) $cedula);
		if ($cedula === '') {
			return null;
		}

		try {
			$sql = "SELECT id_paciente, nacionalidad, cedula, nombre, apellido, telefono, direccion, fn, genero
			        FROM paciente
			        WHERE cedula = :cedula AND estado = 'ACT'
			        LIMIT 1";
			$this->setSQL($sql);
			$fila = $this->search(['cedula' => $cedula], false);

			return is_array($fila) && !empty($fila) ? $fila : null;
		} catch (\Exception $e) {
			return null;
		}
	}

	private function validarCedula($data, $returnCedula = false)
	{
		try {
			$sql = "SELECT cedula FROM paciente WHERE cedula = :cedula";
			$this->setSQL($sql);
			$listData = $this->search($data, false);

			if ($returnCedula) {
				return !empty($listData) ? $listData['cedula'] : 0;
			}
			return !empty($listData) ? 1 : 0;
		} catch (\Exception $e) {
			return $e->getMessage();
		}
	}

	// ── PÚBLICOS con seguridad (INSERT / UPDATE / DELETE) ────────────────────

	private function validarSesion($idUsuario): void
	{
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}
		if (!isset($_SESSION['id_usuario']) && $idUsuario === null) {
			throw new \Exception('No hay sesión activa o usuario no autenticado.');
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

	public function guardarPaciente($idUsuario = null)
	{
		$this->validarSesion($idUsuario);

		$this->validarCamposObligatorios([
			$this->nacionalidad,
			$this->cedula,
			$this->nombre,
			$this->apellido,
			$this->telefono,
			$this->direccion,
			$this->fn,
			$this->genero
		]);

		return $this->insertar();
	}

	public function editarPaciente($idUsuario = null)
	{
		$this->validarSesion($idUsuario);

		$this->validarCamposObligatorios([
			$this->id_paciente,
			$this->nacionalidad,
			$this->cedula,
			$this->cedulaRegistrada,
			$this->nombre,
			$this->apellido,
			$this->telefono,
			$this->direccion,
			$this->fn,
			$this->genero
		]);

		return $this->update_paciente();
	}

	public function eliminarPaciente($idUsuario = null,$estado ='DES')
	{
		$this->validarSesion($idUsuario);

		$this->validarCamposObligatorios([$this->id_paciente]);

		return $this->delete_paciente($estado);
	}

	// ── Getters & Setters ────────────────────────────────────────────────────

	public function getIdPaciente()
	{
		return $this->id_paciente;
	}
	public function getNacionalidad()
	{
		return $this->nacionalidad;
	}
	public function getCedula()
	{
		return $this->cedula;
	}
	public function getCedulaRegistrada()
	{
		return $this->cedulaRegistrada;
	}
	public function getNombre()
	{
		return $this->nombre;
	}
	public function getApellido()
	{
		return $this->apellido;
	}
	public function getTelefono()
	{
		return $this->telefono;
	}
	public function getDireccion()
	{
		return $this->direccion;
	}
	public function getFn()
	{
		return $this->fn;
	}
	public function getGenero()
	{
		return $this->genero;
	}

	public function setIdPaciente($id_paciente)
	{
		if (!preg_match("/^[0-9]+$/", $id_paciente) || (int)$id_paciente <= 0) {
			throw new \InvalidArgumentException("El ID del paciente debe ser un número entero positivo.");
		}
		$this->id_paciente = (int)$id_paciente;
	}

	public function setNacionalidad($nacionalidad)
	{
		// ✅ Bug corregido: era (!$nacionalidad == 'V' || ...)
		if ($nacionalidad !== 'V' && $nacionalidad !== 'E') {
			throw new \InvalidArgumentException("La nacionalidad debe ser V o E.");
		}
		$this->nacionalidad = $nacionalidad;
	}

	public function setCedula($cedula)
	{
		// Los menores de edad usan la cédula del representante con el sufijo -R
		// (por ejemplo 12345678-R1) para no duplicar la cédula del adulto.
		if (!preg_match("/^[1-9][0-9]{6,7}(-R[0-9]{1,2})?$/", (string)$cedula)) {
			throw new \InvalidArgumentException("La cédula debe contener entre 7 y 8 dígitos, con un sufijo -R para menores de edad.");
		}
		$this->cedula = $cedula;
	}

	public function setCedulaRegistrada($cedula)
	{
		if (!preg_match("/^[1-9][0-9]{6,7}(-R[0-9]{1,2})?$/", (string)$cedula)) {
			throw new \InvalidArgumentException("La cédula registrada debe contener entre 7 y 8 dígitos, con un sufijo -R para menores de edad.");
		}
		$this->cedulaRegistrada = $cedula;
	}

	public function setNombre($nombre)
	{
		$this->nombre = \App\config\ValidacionNombre::validar($nombre, 55, 'nombre');
	}

	public function setApellido($apellido)
	{
		$this->apellido = \App\config\ValidacionNombre::validar($apellido, 25, 'apellido');
	}

	public function setTelefono($telefono)
	{
		if (!preg_match("/^0(412|422|414|416|424|426)\d{7}$/", (string)$telefono)) {
			throw new \InvalidArgumentException("El teléfono debe comenzar con un código válido y contener solo números.");
		}
		$this->telefono = $telefono;
	}

	public function setDireccion($direccion)
	{
		if (!is_scalar($direccion) || !preg_match("/^([A-Za-z0-9\s\.,#-]{8,150})$/", (string)$direccion)) {
			throw new \InvalidArgumentException("La dirección debe estar completa, detallada y tener máximo 150 caracteres.");
		}
		$this->direccion = (string)$direccion;
	}

	public function setFn($fn)
	{
		$dt = \DateTime::createFromFormat('Y-m-d', $fn);
		if (!$dt || $dt->format('Y-m-d') !== $fn) {
			throw new \InvalidArgumentException("La fecha debe tener el formato YYYY-MM-DD.");
		}
		if ($fn >= date("Y-m-d")) {
			throw new \InvalidArgumentException("La fecha no puede ser del futuro.");
		}
		$this->fn = $fn;
	}

	public function setGenero($genero)
	{
		if (!preg_match("/^(Masculino|Femenino)$/", $genero)) {
			throw new \InvalidArgumentException("El género debe ser 'Masculino' o 'Femenino'.");
		}
		$this->genero = $genero;
	}
}
