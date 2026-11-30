<?php

declare(strict_types=1);

namespace Sgtu\Tests\Integracion;

use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;
use Sgtu\Infraestructura\RepositorioTurnosSQLite;

final class RepositorioTurnosSQLiteTest extends TestCase
{
    private string $ruta;

    protected function setUp(): void
    {
        $this->ruta = sys_get_temp_dir() . '/sgtu-sqlite-' . bin2hex(random_bytes(8)) . '.sqlite';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->ruta . '*') as $archivo) {
            unlink($archivo);
        }
    }

    public function testRecuperaCuatroEstadosYContinuaLaSecuenciaAlReabrir(): void
    {
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $turnos = new ServicioTurnos($repositorio);
        $ventanillas = new ServicioVentanillas($repositorio);
        self::assertSame([], $turnos->consultarHistorial());
        for ($i = 0; $i < 4; $i++) {
            $turnos->registrarTurno();
        }
        $ventanillas->asignarSiguienteTurno('V02');
        $ventanillas->finalizarAtencion('V02');
        $ventanillas->asignarSiguienteTurno('V03');
        $turnos->cancelarTurno('T03');
        $antes = $turnos->consultarHistorial();
        unset($turnos, $ventanillas, $repositorio);

        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $turnos = new ServicioTurnos($repositorio);
        $ventanillas = new ServicioVentanillas($repositorio);
        self::assertEquals($antes, $turnos->consultarHistorial());
        self::assertSame(
            [EstadoTurno::Atendido, EstadoTurno::EnAtencion, EstadoTurno::Cancelado, EstadoTurno::EnEspera],
            array_column($turnos->consultarHistorial(), 'estado')
        );
        self::assertSame('V02', $turnos->consultarHistorial()[0]->ventanillaAsignada);
        self::assertSame('T02', $ventanillas->consultarVentanillas()[2]->turnoActual->id);
        self::assertSame(['T04'], array_column($turnos->consultarFila(), 'id'));
        self::assertSame('T05', $turnos->registrarTurno()->id);
        self::assertSame([1, 2, 3, 4, 5], array_column($turnos->consultarHistorial(), 'secuencia'));
    }

    public function testOrdenaNumericamenteYPreservaMicrosegundosYZonaHoraria(): void
    {
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $fecha = new DateTimeImmutable('2026-11-29T10:12:13.123456-06:00');
        foreach ([100, 99, 98] as $secuencia) {
            $repositorio->guardar(new Turno(sprintf('T%02d', $secuencia), $secuencia, $fecha, EstadoTurno::EnEspera));
        }
        unset($repositorio);
        $recuperados = (new RepositorioTurnosSQLite($this->ruta))->listar();
        self::assertSame(['T98', 'T99', 'T100'], array_column($recuperados, 'id'));
        self::assertSame(
            $fecha->format('Y-m-d\TH:i:s.uP'),
            $recuperados[0]->fechaHoraRegistro->format('Y-m-d\TH:i:s.uP')
        );
    }

    public function testNoReutilizaIdCuandoTodosLosTurnosSonTerminales(): void
    {
        $turnos = new ServicioTurnos(new RepositorioTurnosSQLite($this->ruta));
        $turnos->registrarTurno();
        $turnos->cancelarTurno('T01');
        unset($turnos);
        $turnos = new ServicioTurnos(new RepositorioTurnosSQLite($this->ruta));
        self::assertSame([], $turnos->consultarFila());
        self::assertSame('T02', $turnos->registrarTurno()->id);
    }

    public function testUnaVentanillaNoAdmiteDosAtencionesYSuRechazoEsAtomico(): void
    {
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $turnos = new ServicioTurnos($repositorio);
        $turnos->registrarTurno();
        $segundo = $turnos->registrarTurno();
        (new ServicioVentanillas($repositorio))->asignarSiguienteTurno('V01');
        $antes = $repositorio->listar();
        try {
            $repositorio->guardar(new Turno(
                $segundo->id,
                $segundo->secuencia,
                $segundo->fechaHoraRegistro,
                EstadoTurno::EnAtencion,
                'V01'
            ));
            self::fail('Debía rechazarse la segunda atención en V01.');
        } catch (RuntimeException $error) {
            self::assertSame('No se pudo guardar el turno. No se confirmó el cambio.', $error->getMessage());
        }
        self::assertEquals($antes, (new RepositorioTurnosSQLite($this->ruta))->listar());
    }

    public function testNoPermiteModificarLaFechaOriginal(): void
    {
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $original = (new ServicioTurnos($repositorio))->registrarTurno();
        try {
            $repositorio->guardar(new Turno('T01', 1, new DateTimeImmutable('2000-01-01'), EstadoTurno::Cancelado));
            self::fail('Debía conservarse la fecha original.');
        } catch (RuntimeException) {
            self::assertEquals([$original], $repositorio->listar());
        }
    }

    public function testRegistroFallidoNoConfirmaNiConsumeUnIdentificador(): void
    {
        $turnos = new ServicioTurnos(new RepositorioTurnosSQLite($this->ruta));
        $conexion = new PDO('sqlite:' . $this->ruta);
        $conexion->exec("CREATE TRIGGER fallo BEFORE INSERT ON turnos BEGIN
            SELECT RAISE(FAIL, 'fallo controlado'); END");
        try {
            $turnos->registrarTurno();
            self::fail('No debe retornar un turno que no se guardó.');
        } catch (RuntimeException) {
            self::assertSame([], $turnos->consultarHistorial());
        }
        $conexion->exec('DROP TRIGGER fallo');
        self::assertSame('T01', $turnos->registrarTurno()->id);
    }

    public function testFalloRealDeEscrituraRevierteInclusoUnCambioParcial(): void
    {
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $turnos = new ServicioTurnos($repositorio);
        $turnos->registrarTurno();
        $turnos->registrarTurno();
        $antes = $repositorio->listar();
        $conexion = new PDO('sqlite:' . $this->ruta);
        // FAIL conserva los cambios anteriores de la sentencia; el repositorio debe revertir la transacción.
        $conexion->exec("CREATE TRIGGER fallo BEFORE UPDATE ON turnos BEGIN
            UPDATE turnos SET estado = 'Cancelado' WHERE id = 'T02';
            SELECT RAISE(FAIL, 'detalle interno de escritura'); END");
        try {
            (new ServicioVentanillas($repositorio))->asignarSiguienteTurno('V02');
            self::fail('El servicio no debe retornar éxito si no se guarda.');
        } catch (RuntimeException $error) {
            self::assertStringNotContainsString('detalle interno', $error->getMessage());
        }
        self::assertEquals($antes, (new RepositorioTurnosSQLite($this->ruta))->listar());
        self::assertNull((new ServicioVentanillas($repositorio))->consultarVentanillas()[1]->turnoActual);
        $conexion->exec('DROP TRIGGER fallo');
        self::assertSame('T01', (new ServicioVentanillas($repositorio))->asignarSiguienteTurno('V02')->id);
    }

    #[DataProvider('datosInvalidos')]
    public function testRechazaDatosInvalidosSinAlterarElArchivo(string $sql): void
    {
        $turnos = new ServicioTurnos(new RepositorioTurnosSQLite($this->ruta));
        $turnos->registrarTurno();
        $turnos->registrarTurno();
        unset($turnos);
        $conexion = new PDO('sqlite:' . $this->ruta);
        $conexion->exec('PRAGMA ignore_check_constraints = ON');
        $conexion->exec($sql);
        unset($conexion);
        $antes = hash_file('sha256', $this->ruta);
        try {
            new RepositorioTurnosSQLite($this->ruta);
            self::fail('No se debe abrir una base incoherente.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('No se pudo abrir', $error->getMessage());
        }
        self::assertSame($antes, hash_file('sha256', $this->ruta));
    }

    public static function datosInvalidos(): array
    {
        return [
            'estado desconocido' => ["UPDATE turnos SET estado = 'Otro' WHERE id = 'T01'"],
            'fecha imposible' => ["UPDATE turnos SET fecha_hora_registro = '2026-02-30T10:00:00.000000-06:00'"],
            'ID incoherente' => ["UPDATE turnos SET id = 'T99' WHERE id = 'T01'"],
            'ocupacion sin ventanilla' => ["UPDATE turnos SET estado = 'En atención' WHERE id = 'T01'"],
            'ventanilla inexistente' => ["UPDATE turnos SET estado = 'Atendido', ventanilla_asignada = 'V04'"],
            'doble ocupacion' => ["DROP INDEX una_atencion_por_ventanilla;
                UPDATE turnos SET estado = 'En atención', ventanilla_asignada = 'V01'"],
            'version incompatible' => ['PRAGMA user_version = 99'],
        ];
    }

    #[DataProvider('archivosInvalidos')]
    public function testNoReinicializaArchivosIlegiblesOExistentesVacios(string $contenido): void
    {
        file_put_contents($this->ruta, $contenido);
        try {
            new RepositorioTurnosSQLite($this->ruta);
            self::fail('No se debe reemplazar el archivo existente.');
        } catch (RuntimeException) {
            self::assertSame($contenido, file_get_contents($this->ruta));
        }
    }

    public static function archivosInvalidos(): array
    {
        return ['corrupto' => ['Esto no es SQLite'], 'vacío existente' => ['']];
    }
}
