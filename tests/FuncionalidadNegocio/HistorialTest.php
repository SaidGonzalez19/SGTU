<?php

declare(strict_types=1);

namespace Sgtu\Tests\FuncionalidadNegocio;

use PHPUnit\Framework\Attributes\Group;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Tests\Soporte\CasoConTurnos;

final class HistorialTest extends CasoConTurnos
{
    #[Group('RF-10')]
    public function testElHistorialEmpiezaVacio(): void
    {
        self::assertSame([], $this->turnos->consultarHistorial());
    }

    #[Group('RF-03')]
    #[Group('RF-10')]
    #[Group('RN-09')]
    #[Group('CV-10')]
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
}
