<?php

use App\modelos\Db;
use App\modelos\ModeloDoctores;
use App\modelos\ModeloUsuarios;
use PHPUnit\Framework\TestCase;

class AdminRegistrarTest extends TestCase
{
    private \PDO $db;
    private ?int $idUsuarioCreado = null;
    private string $usuario;

    protected function setUp(): void
    {
        if (getenv('RUN_ADMIN_REGISTRATION_DB_TESTS') !== '1') {
            $this->markTestSkipped('Requiere habilitar expresamente la base local de pruebas.');
        }

        class_exists(Db::class);
        if (
            !defined('host_cos')
            || !in_array(strtolower((string)host_cos), ['localhost', '127.0.0.1', '::1'], true)
        ) {
            $this->markTestSkipped('La prueba de registro de administrador solo permite MySQL local.');
        }

        if (!in_array('mysql', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('La extensión pdo_mysql no está disponible.');
        }

        $this->db = (new Db())->connectionSistema();
        $this->usuario = 'adminqa' . bin2hex(random_bytes(3));
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->idUsuarioCreado !== null) {
            $stmt = $this->db->prepare('DELETE FROM bd.personal WHERE usuario = :id_usuario');
            $stmt->execute(['id_usuario' => $this->idUsuarioCreado]);

            $stmt = $this->db->prepare('DELETE FROM segurity.usuario WHERE id_usuario = :id_usuario');
            $stmt->execute(['id_usuario' => $this->idUsuarioCreado]);
        }
    }

    public function testCreaCuentaYPersonalAdminSinEspecialidad(): void
    {
        $idRol = $this->db->query('SELECT id_rol FROM segurity.rol ORDER BY id_rol LIMIT 1')->fetchColumn();
        self::assertNotFalse($idRol, 'Se requiere un rol de prueba existente.');

        $usuarios = new ModeloUsuarios();
        $usuarios->setUsuario($this->usuario);
        $usuarios->setPassword(password_hash('AdminQA123!', PASSWORD_BCRYPT));
        $usuarios->setCorreo($this->usuario . '@example.test');
        $usuarios->setIdRol((int)$idRol);
        $usuarios->setImagen(null);

        $idUsuario = $usuarios->agregarUsuario(1);
        self::assertTrue(
            is_int($idUsuario) && $idUsuario > 0
                || is_string($idUsuario) && ctype_digit($idUsuario) && (int)$idUsuario > 0,
            is_string($idUsuario) ? $idUsuario : 'La cuenta no devolvió un ID positivo.'
        );
        $this->idUsuarioCreado = (int)$idUsuario;

        $doctores = new ModeloDoctores();
        $doctores->setNacionalidad('V');
        $doctores->setCedula((string)random_int(70000000, 79999999));
        $doctores->setNombre('Administrador QA');
        $doctores->setApellido('Prueba');
        $doctores->setTelefono('04123456789');
        $doctores->setIdUsuario($this->idUsuarioCreado);

        $resultado = $doctores->registrarAdmin(1);
        self::assertIsArray($resultado, is_string($resultado) ? $resultado : 'No se creó la ficha de personal.');
        self::assertSame('exito', $resultado[0]);

        $stmt = $this->db->prepare(
            'SELECT p.id_especialidad, u.token_session
             FROM bd.personal p
             INNER JOIN segurity.usuario u ON u.id_usuario = p.usuario
             WHERE p.usuario = :id_usuario'
        );
        $stmt->execute(['id_usuario' => $this->idUsuarioCreado]);
        $registro = $stmt->fetch(\PDO::FETCH_ASSOC);

        self::assertIsArray($registro);
        self::assertNull($registro['id_especialidad']);
        self::assertNull($registro['token_session']);
    }
}
