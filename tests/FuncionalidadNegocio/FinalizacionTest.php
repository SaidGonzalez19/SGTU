<?php

declare(strict_types=1);

namespace Sgtu\Tests\FuncionalidadNegocio;

use DomainException;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Ventanilla;
use Sgtu\Tests\Soporte\CasoConTurnos;

final class FinalizacionTest extends CasoConTurnos
{
    public function testFinalizaSoloLaAtencionElegidaYPermiteReutilizarLaVentanilla(): void
    {
        $activoEnV02 = $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V02');
        $activoEnV01 = $this->guardarTurno(2, EstadoTurno::EnAtencion, 'V01');
        $pendiente = $this->guardarTurno(3);

        $atendido = $this->ventanillas->finalizarAtencion('V02');

        self::assertSame($activoEnV02->id, $atendido->id);
        self::assertSame($activoEnV02->secuencia, $atendido->secuencia);
        self::assertSame($activoEnV02->fechaHoraRegistro, $atendido->fechaHoraRegistro);
        self::assertSame(EstadoTurno::Atendido, $atendido->estado);
        self::assertSame('V02', $atendido->ventanillaAsignada);
        self::assertSame(
            [$activoEnV01, null, null],
            array_column($this->ventanillas->consultarVentanillas(), 'turnoActual'),
        );
        self::assertSame([$atendido, $activoEnV01, $pendiente], $this->repositorio->listar());
        $this->comprobarRechazoSinCambios('finalizarAtencion', 'V02', 'libre');

        $asignado = $this->ventanillas->asignarSiguienteTurno('V02');

        self::assertSame($pendiente->id, $asignado->id);
        self::assertSame('V02', $asignado->ventanillaAsignada);
        self::assertSame(EstadoTurno::EnAtencion, $asignado->estado);
        self::assertSame([$atendido, $activoEnV01, $asignado], $this->repositorio->listar());
    }

    public function testRechazaFinalizarEnVentanillaLibreAunqueOtraEsteOcupada(): void
    {
        $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V01');
        $this->guardarTurno(2);

        $this->comprobarRechazoSinCambios('finalizarAtencion', 'V02', 'libre');
    }

    public function testDominioRechazaFinalizarUnTurnoAtendido(): void
    {
        $atendido = $this->guardarTurno(1, EstadoTurno::Atendido, 'V02');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La ventanilla V02 está libre.');

        Ventanilla::finalizarAtencion('V02', [$atendido]);
    }
}
