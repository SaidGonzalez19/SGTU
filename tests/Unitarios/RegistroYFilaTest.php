<?php

declare(strict_types=1);

namespace Sgtu\Tests\Unitarios;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sgtu\Aplicacion\RepositorioTurnos;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;
use Sgtu\Tests\Soporte\RepositorioTurnosEnMemoria;

final class RegistroYFilaTest extends TestCase
{
    private RepositorioTurnosEnMemoria $repositorio;
    private ServicioTurnos $servicio;

    protected function setUp(): void
    {
        require_once __DIR__ . '/../Soporte/RepositorioTurnosEnMemoria.php';

        $this->repositorio = new RepositorioTurnosEnMemoria();
        $this->servicio = new ServicioTurnos($this->repositorio);
    }

    public function testRegistraTresTurnosAlFinalDeLaFila(): void
    {
        self::assertSame([], $this->servicio->consultarFila());

        $antes = new DateTimeImmutable();
        $primero = $this->servicio->registrarTurno();
        $segundo = $this->servicio->registrarTurno();
        $tercero = $this->servicio->registrarTurno();
        $despues = new DateTimeImmutable();

        $fila = $this->servicio->consultarFila();
        self::assertSame([$primero, $segundo, $tercero], $fila);
        self::assertSame($fila, $this->repositorio->listar());
        self::assertSame(['T01', 'T02', 'T03'], array_column($fila, 'id'));
        self::assertSame([1, 2, 3], array_column($fila, 'secuencia'));
        foreach ($fila as $turno) {
            self::assertSame(EstadoTurno::EnEspera, $turno->estado);
            self::assertNull($turno->ventanillaAsignada);
            self::assertGreaterThanOrEqual($antes, $turno->fechaHoraRegistro);
            self::assertLessThanOrEqual($despues, $turno->fechaHoraRegistro);
            self::assertSame($antes->getTimezone()->getName(), $turno->fechaHoraRegistro->getTimezone()->getName());
        }
    }

    public function testLaFilaUsaLaSecuenciaNumericaCuandoCoincideLaFechaYHora(): void
    {
        $hora = new DateTimeImmutable('2026-11-27T09:00:00-06:00');
        $atendido = new Turno('T97', 97, $hora, EstadoTurno::Atendido, 'V01');
        $primero = Turno::registrar([$atendido], $hora);
        $segundo = Turno::registrar([$primero, $atendido], $hora);
        $tercero = Turno::registrar([$segundo, $atendido, $primero], $hora);

        foreach ([$tercero, $atendido, $segundo, $primero] as $turno) {
            $this->repositorio->guardar($turno);
        }

        $fila = $this->servicio->consultarFila();
        self::assertSame([$primero, $segundo, $tercero], $fila);
        self::assertSame(['T98', 'T99', 'T100'], array_column($fila, 'id'));
        self::assertSame([$hora, $hora, $hora], array_column($fila, 'fechaHoraRegistro'));
    }

    #[DataProvider('estadosTerminales')]
    public function testContinuaLaSecuenciaDesdeElMayorTurnoGuardado(EstadoTurno $estado, ?string $ventanilla): void
    {
        $anterior = new Turno('T99', 99, new DateTimeImmutable(), $estado, $ventanilla);
        $this->repositorio->guardar($anterior);
        $nuevoServicio = new ServicioTurnos($this->repositorio);

        self::assertSame([], $nuevoServicio->consultarFila());
        $nuevo = $nuevoServicio->registrarTurno();

        self::assertSame(100, $nuevo->secuencia);
        self::assertSame('T100', $nuevo->id);
        self::assertSame([$nuevo], $nuevoServicio->consultarFila());
        self::assertSame([$anterior, $nuevo], $this->repositorio->listar());
    }

    public static function estadosTerminales(): array
    {
        return [
            'atendido' => [EstadoTurno::Atendido, 'V02'],
            'cancelado' => [EstadoTurno::Cancelado, null],
        ];
    }

    public function testPropagaElErrorSiElRegistroNoSeGuarda(): void
    {
        $repositorio = $this->createMock(RepositorioTurnos::class);
        $repositorio->method('listar')->willReturn([]);
        $error = new RuntimeException('No se pudo guardar el turno.');
        $repositorio->expects(self::once())->method('guardar')->willThrowException($error);

        $this->expectExceptionObject($error);
        (new ServicioTurnos($repositorio))->registrarTurno();
    }
}
