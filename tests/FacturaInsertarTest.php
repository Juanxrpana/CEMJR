<?php

use PHPUnit\Framework\TestCase;
use App\modelos\ModeloFactura;
use App\modelos\Db;

class FacturaInsertarTest extends TestCase
{
    use Tests\TestHelpers;

    private $modelo;
    private $db;
    private $idFactura = null;
    private $tasaPrevia = null;

    protected function setUp(): void
    {
        $this->modelo = new ModeloFactura();
        $this->db = (new Db())->connectionSistema();
        $this->iniciarSesionDePrueba();
        // La tasa oficial ahora vive en BD, no en la sesión.
        $this->tasaPrevia = $this->fijarTasaOficialPrueba(40.00);
    }

    protected function tearDown(): void
    {
        $this->restaurarTasaOficialPrueba($this->tasaPrevia);

        if ($this->idFactura !== null) {
            $this->db->exec("DELETE FROM bd.pagodefactura WHERE id_factura = " . (int)$this->idFactura);
            $this->db->exec("DELETE FROM bd.detalle_factura WHERE id_factura = " . (int)$this->idFactura);
            $this->borrarRegistro('bd', 'factura', 'id_factura', $this->idFactura);
        }
        $this->cerrarSesionDePrueba();
    }

    public function testInsertarFactura()
    {
        // Se fija la tasa en sesión para no depender de la API externa
        $tasa = 40.00;
        $_SESSION['dolar'] = $tasa;
        $_SESSION['dolar_fecha'] = date("Y-m-d");

        // Se toma el precio real del servicio para no depender de un valor
        // fijo que cambia con los datos de la instalación.
        $precioServicio = (float)$this->db
            ->query("SELECT precio FROM bd.serviciomedico WHERE id_servicioMedico = 23")
            ->fetchColumn();
        $this->assertGreaterThan(0, $precioServicio, 'El servicio 23 debe existir y tener precio.');
        $total = round($precioServicio * $tasa, 2);

        $this->modelo->setIdCliente(5);
        $this->modelo->setFecha(date("Y-m-d"));
        $this->modelo->setTipoCambio($tasa);
        $this->modelo->setServicios([23]);
        $this->modelo->setDoctores([21]);
        $this->modelo->setFormasDePago([5]); // 5 = Efectivo
        $this->modelo->setMontosPago([$total]);
        $this->modelo->setReferencia("0");
        $this->modelo->setTotal($total);

        $resultado = $this->modelo->guardarFactura(1);

        if (!empty($resultado['id_factura'])) {
            $this->idFactura = (int)$resultado['id_factura'];
        }

        $this->assertTrue($resultado['exito'], "La factura no se guardó: " . ($resultado['error'] ?? ''));
    }

    public function testRechazaTasaManipulada()
    {
        // La tasa oficial es 40.00 (fijada en setUp). Un cliente que intente
        // facturar con 1.00 Bs/USD se rechaza antes de insertar la factura.
        $this->modelo->setIdCliente(5);
        $this->modelo->setFecha(date("Y-m-d"));
        $this->modelo->setTipoCambio(1.00);
        $this->modelo->setServicios([23]);
        $this->modelo->setDoctores([21]);
        $this->modelo->setFormasDePago([5]);
        $this->modelo->setMontosPago([15.00]);
        $this->modelo->setReferencia("0");
        $this->modelo->setTotal(15.00);

        $resultado = $this->modelo->guardarFactura(1);

        $this->assertFalse($resultado['exito'], 'La factura con tasa manipulada no debe guardarse.');
        $this->assertStringContainsString(
            'no coincide con la oficial',
            (string)($resultado['error'] ?? '')
        );
    }
}
