<?php

declare(strict_types=1);

namespace Sgtu\Tests\Unitarios;

use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sgtu\Aplicacion\RepositorioTurnos;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;
use Sgtu\Tests\Soporte\RepositorioTurnosEnMemoria;

final class CancelacionEHistorialTest extends TestCase
{
    private RepositorioTurnosEnMemoria $repositorio;
    private ServicioTurnos $turnos;
    private ServicioVentanillas $ventanillas;

    protected function setUp(): void
    {
        require_once __DIR__ . '/../Soporte/RepositorioTurnosEnMemoria.php';

        $this->repositorio = new RepositorioTurnosEnMemoria();
        $this->turnos = new ServicioTurnos($this->repositorio);
        $this->ventanillas = new ServicioVentanillas($this->repositorio);
    }

    public function testElHistorialEmpiezaVacio(): void
    {
        self::assertSame([], $this->turnos->consultarHistorial());
    }

    public function testCancelarElPrimeroLoConservaEnElHistorialYLaVentanillaAsignaElSegundo(): void
    {
        $primero = $this->turnos->registrarTurno();
        $segundo = $this->turnos->registrarTurno();

        $cancelado = $this->turnos->cancelarTurno($primero->id);

        self::assertSame($primero->id, $cancelado->id);
        self::assertSame($primero->secuencia, $cancelado->secuencia);
        self::assertSame($primero->fechaHoraRegistro, $cancelado->fechaHoraRegistro);
        self::assertSame(EstadoTurno::EnEspera, $primero->estado);
        self::assertSame(EstadoTurno::Cancelado, $cancelado->estado);
        self::assertNull($cancelado->ventanillaAsignada);
        self::assertSame([$segundo], $this->turnos->consultarFila());
        self::assertSame([$cancelado, $segundo], $this->turnos->consultarHistorial());

        $activo = $this->ventanillas->asignarSiguienteTurno('V01');
        self::assertSame($segundo->id, $activo->id);
        self::assertSame([], $this->turnos->consultarFila());
        self::assertSame([$cancelado, $activo], $this->turnos->consultarHistorial());
    }

    public function testElHistorialIncluyeLosCuatroEstadosPorSecuenciaConFechaYVentanilla(): void
    {
        $primero = $this->turnos->registrarTurno();
        $segundo = $this->turnos->registrarTurno();
        $tercero = $this->turnos->registrarTurno();
        $cuarto = $this->turnos->registrarTurno();
        $this->ventanillas->asignarSiguienteTurno('V02');
        $this->ventanillas->finalizarAtencion('V02');
        $this->turnos->cancelarTurno($segundo->id);
        $this->ventanillas->asignarSiguienteTurno('V01');

        $historial = $this->turnos->consultarHistorial();

        self::assertSame([0, 1, 2, 3], array_keys($historial));
        self::assertSame(['T01', 'T02', 'T03', 'T04'], array_column($historial, 'id'));
        self::assertSame([1, 2, 3, 4], array_column($historial, 'secuencia'));
        self::assertSame(
            [EstadoTurno::Atendido, EstadoTurno::Cancelado, EstadoTurno::EnAtencion, EstadoTurno::EnEspera],
            array_column($historial, 'estado'),
        );
        self::assertSame(
            array_column([$primero, $segundo, $tercero, $cuarto], 'fechaHoraRegistro'),
            array_column($historial, 'fechaHoraRegistro'),
        );
        self::assertSame(['V02', null, 'V01', null], array_column($historial, 'ventanillaAsignada'));
        self::assertSame([$cuarto], $this->turnos->consultarFila());
    }

    #[DataProvider('cancelacionesInvalidas')]
    public function testElRechazoConservaLaFilaElHistorialYLaVentanilla(string $id, string $motivo): void
    {
        $hora = new DateTimeImmutable('2026-11-27T09:00:00-06:00');
        $pendiente = new Turno('T01', 1, $hora, EstadoTurno::EnEspera);
        $activo = new Turno('T02', 2, $hora, EstadoTurno::EnAtencion, 'V02');
        $atendido = new Turno('T03', 3, $hora, EstadoTurno::Atendido, 'V01');
        $cancelado = new Turno('T04', 4, $hora, EstadoTurno::Cancelado);
        foreach ([$activo, $cancelado, $pendiente, $atendido] as $turno) {
            $this->repositorio->guardar($turno);
        }

        try {
            $this->turnos->cancelarTurno($id);
            self::fail('Se esperaba el rechazo de la cancelación.');
        } catch (DomainException $error) {
            self::assertStringContainsString($motivo, $error->getMessage());
            if ($id !== '') {
                self::assertStringContainsString($id, $error->getMessage());
            }
        }

        self::assertSame([$pendiente, $activo, $atendido, $cancelado], $this->turnos->consultarHistorial());
        self::assertSame([$pendiente], $this->turnos->consultarFila());
        $ocupacion = array_column($this->ventanillas->consultarVentanillas(), 'turnoActual');
        self::assertSame([null, $activo, null], $ocupacion);
    }

    public static function cancelacionesInvalidas(): array
    {
        return [
            'ID vacío' => ['', 'vacío'],
            'solo espacios' => ['   ', 'formato inválido'],
            'un dígito' => ['T1', 'formato inválido'],
            'minúscula' => ['t01', 'formato inválido'],
            'secuencia cero' => ['T00', 'formato inválido'],
            'ceros adicionales' => ['T001', 'formato inválido'],
            'salto de línea' => ["T01\n", 'formato inválido'],
            'inexistente' => ['T05', 'no existe'],
            'en atención' => ['T02', 'En atención'],
            'atendido' => ['T03', 'Atendido'],
            'cancelado' => ['T04', 'Cancelado'],
        ];
    }

    public function testDominioRechazaCancelarDirectamenteUnTurnoEnAtencion(): void
    {
        $activo = new Turno('T100', 100, new DateTimeImmutable(), EstadoTurno::EnAtencion, 'V03');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('En atención');

        Turno::cancelar($activo->id, [$activo]);
    }

    public function testSiFallaElGuardadoSePropagaElErrorYElTurnoSigueEnEspera(): void
    {
        $pendiente = $this->turnos->registrarTurno();
        $repositorio = $this->createMock(RepositorioTurnos::class);
        $repositorio->method('listar')->willReturn([$pendiente]);
        $error = new RuntimeException('No se pudo guardar el turno.');
        $repositorio->expects(self::once())->method('guardar')->willThrowException($error);
        $servicio = new ServicioTurnos($repositorio);

        try {
            $servicio->cancelarTurno($pendiente->id);
            self::fail('La cancelación solo se confirma después del guardado.');
        } catch (RuntimeException $excepcion) {
            self::assertSame($error, $excepcion);
        }

        self::assertSame(EstadoTurno::EnEspera, $pendiente->estado);
        self::assertSame([$pendiente], $servicio->consultarFila());
        self::assertSame([$pendiente], $servicio->consultarHistorial());
    }
}
