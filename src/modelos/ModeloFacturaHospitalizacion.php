<?php

namespace App\modelos;

use App\modelos\ModelBase;

//registra los consumos de insumos de una hospitalización.
class ModeloFacturaHospitalizacion extends ModelBase
{
	private $idH, $idInsumo, $cantidad;

	public function __construct($dbSystem = true)
	{
		parent::__construct($dbSystem);
	}

	//verifica los lotes registrados al cerrar; el stock ya se descontó al agregar cada insumo.
	public function registrarConsumo($idUsuario = null)
	{
		$transaccionActiva = false;
		try {
			if (session_status() !== PHP_SESSION_ACTIVE) {
				session_start();
			}
			if (!isset($_SESSION['id_usuario']) && $idUsuario === null) {
				throw new \Exception('No hay sesión activa o usuario no autenticado.');
			}

			$this->beginTransaction();
			$transaccionActiva = true;

			// Bloquea la hospitalización y exige que siga pendiente. Antes, un
			// segundo cierre entraba, no encontraba consumos pendientes y
			// respondía "éxito" sin haber hecho nada.
			$this->setSQL("SELECT estado FROM hospitalizacion
                            WHERE id_hospitalizacion = :idH
                            FOR UPDATE");
			$hospitalizacion = $this->search(['idH' => $this->getIdH()], false);

			if (!$hospitalizacion) {
				throw new \DomainException("La hospitalización indicada no existe.");
			}
			if (($hospitalizacion['estado'] ?? '') !== 'Pendiente') {
				throw new \DomainException("La hospitalización ya fue cerrada o facturada.");
			}

			// El stock ya se descontó al agregar cada insumo a la hospitalización.
			// Al cerrar solo se verifican los lotes registrados: volver a
			// descontar aquí duplicaba la salida y podía tocar lotes vencidos.
			$this->setSQL("SELECT ih.id_entradaDeInsumo, ih.cantidad,
                                  inv.id_insumo, inv.fechaDeVencimiento,
                                  e.estado AS estado_entrada, i.estado AS estado_insumo
                            FROM insumodehospitalizacion ih
                            INNER JOIN hospitalizacion h ON h.id_hospitalizacion = ih.id_hospitalizacion
                            INNER JOIN entrada_insumo inv ON inv.id_entradaDeInsumo = ih.id_entradaDeInsumo
                            INNER JOIN entrada e ON e.id_entrada = inv.id_entrada
                            INNER JOIN insumo i ON i.id_insumo = inv.id_insumo
                            WHERE h.id_hospitalizacion = :idH AND h.estado = 'Pendiente'
                            FOR UPDATE");

			$consumos = $this->search(['idH' => $this->getIdH()]);

			foreach ($consumos as $consumo) {
				$cantidad = (int)$consumo['cantidad'];

				if ($cantidad <= 0) {
					throw new \DomainException("Cantidad de insumo inválida en la hospitalización.");
				}

				// Si el lote quedó inactivo o vencido después del consumo, se
				// registra para revisión, pero no se bloquea el cierre.
				if (($consumo['estado_entrada'] ?? '') !== 'ACT' || ($consumo['estado_insumo'] ?? '') !== 'ACT') {
					error_log("Consumo de hospitalizacion {$this->getIdH()} con lote {$consumo['id_entradaDeInsumo']} de entrada/insumo inactivo.");
				} elseif (strtotime((string)$consumo['fechaDeVencimiento']) <= strtotime(date('Y-m-d'))) {
					error_log("Consumo de hospitalizacion {$this->getIdH()} con lote {$consumo['id_entradaDeInsumo']} vencido.");
				}
			}

			$this->commit();
			return ['exito' => true, 'error' => null];
		} catch (\Throwable $e) {
			if ($transaccionActiva) {
				$this->rollBack();
			}
			error_log("Error registrando consumo de hospitalizacion: " . $e->getMessage());
			return ['exito' => false, 'error' => $e->getMessage()];
		}
	}

	public function setIdH($idH)
	{
		if (!preg_match("/^[0-9]+$/", (string)$idH)) {
			throw new \InvalidArgumentException("El identificador de hospitalización no es válido.");
		}
		$this->idH = (int)$idH;
	}

	public function getIdH()
	{
		return $this->idH;
	}
	public function getIdInsumo()
	{
		return $this->idInsumo;
	}
	public function getCantidad()
	{
		return $this->cantidad;
	}
}