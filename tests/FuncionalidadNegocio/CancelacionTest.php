<?php

declare(strict_types=1);

namespace Sgtu\Tests\FuncionalidadNegocio;

use DateTimeImmutable;
use DomainException;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;
use Sgtu\Tests\Soporte\CasoConTurnos;

final class CancelacionTest extends CasoConTurnos
{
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

    public function testDominioRechazaCancelarDirectamenteUnTurnoEnAtencion(): void
    {
        $activo = new Turno('T100', 100, new DateTimeImmutable(), EstadoTurno::EnAtencion, 'V03');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('En atención');

        Turno::cancelar($activo->id, [$activo]);
    }
}
