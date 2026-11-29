<?php

use PHPUnit\Framework\TestCase;
use App\modelos\ModeloPacientes;
use App\modelos\Db;

class PacienteInsertarTest extends TestCase
{
    use Tests\TestHelpers;

    private $modelo;
    private $db;
    private $idCreado = null;

    protected function setUp(): void
    {
        $this->modelo = new ModeloPacientes();
        $this->db = (new Db())->connectionSistema();
        $this->iniciarSesionDePrueba();
    }

    protected function tearDown(): void
    {
        if ($this->idCreado !== null) {
            $this->borrarRegistro('bd', 'paciente', 'id_paciente', $this->idCreado);
        }
        $this->cerrarSesionDePrueba();
    }

    public function testInsertarPaciente()
    {
        $this->modelo->setNacionalidad("V");
        $this->modelo->setCedula("9912341");
        $this->modelo->setNombre("Pedro");
        $this->modelo->setApellido("Perez");
        $this->modelo->setTelefono("04123454327");
        $this->modelo->setDireccion("en su casa");
        $this->modelo->setFn("2002-02-20");
        $this->modelo->setGenero("Masculino");
        $resultado = $this->modelo->guardarPaciente(1);
        $this->idCreado = $this->ultimoIdGenerado('bd', 'paciente', 'id_paciente');

        $this->assertEquals("exito", $resultado[0]);
    }

    public function testDireccionDemasiadoLargaNoDevuelveErrorSQL(): void
    {
        $consulta = $this->db->prepare('SELECT 1 FROM bd.paciente WHERE cedula = :cedula');
        do {
            $cedula = (string)random_int(70000000, 79999999);
            $consulta->execute(['cedula' => $cedula]);
        } while ($consulta->fetchColumn() !== false);

        $this->modelo->setNacionalidad('V');
        $this->modelo->setCedula($cedula);
        $this->modelo->setNombre('Pedro');
        $this->modelo->setApellido('Perez');
        $this->modelo->setTelefono('04123454327');
        $this->modelo->setDireccion(str_repeat('A', 70000));
        $this->modelo->setFn('2002-02-20');
        $this->modelo->setGenero('Masculino');

        $resultado = $this->modelo->guardarPaciente(1);

        $this->assertSame('Error al guardar el paciente.', $resultado);
        $this->assertStringNotContainsString('SQLSTATE', $resultado);
    }
}
