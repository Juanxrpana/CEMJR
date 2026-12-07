<?php

use PHPUnit\Framework\TestCase;
use App\modelos\ModeloSintomas;
use App\modelos\Db;

class SintomasInsertarTest extends TestCase
{
    use Tests\TestHelpers;

    private $modelo;
    private $db;
    private $idCreado = null;

    protected function setUp(): void
    {
        $this->modelo = new ModeloSintomas();
        $this->db = (new Db())->connectionSistema();
        $this->iniciarSesionDePrueba();
    }

    protected function tearDown(): void
    {
        if ($this->idCreado !== null) {
            $this->borrarRegistro('bd', 'sintomas', 'id_sintomas', $this->idCreado);
        }
        $this->cerrarSesionDePrueba();
    }

    public function testInsertarSintomas()
    {
        $this->modelo->setNombre("Sintoma" . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4));
        $resultado = $this->modelo->insertar();
        $this->idCreado = $this->ultimoIdGenerado('bd', 'sintomas', 'id_sintomas');

        $this->assertEquals("exito", $resultado[0]);
    }

    public function testRechazaNombresDuplicados(): void
    {
        $nombre = 'Duplicado' . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4);
        $this->modelo->setNombre($nombre);
        $resultado = $this->modelo->insertar();
        $this->assertSame('exito', $resultado[0]);
        $this->idCreado = $this->ultimoIdGenerado('bd', 'sintomas', 'id_sintomas');

        $this->modelo->setNombre($nombre);
        $resultado = $this->modelo->insertar();

        $this->assertSame('El síntoma ya está registrado.', $resultado);
    }

    public function testRechazaNombresDeDosCaracteres(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->modelo->setNombre('Ab');
    }
}
