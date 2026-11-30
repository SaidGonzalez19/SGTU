<?php

declare(strict_types=1);

namespace Sgtu\Tests\FuncionalidadNegocio;

use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Ventanilla;
use Sgtu\Tests\Soporte\CasoConTurnos;

final class VentanillasYAsignacionTest extends CasoConTurnos
{
    public function testConsultaLasTresVentanillasLibresAlInicio(): void
    {
        $ventanillas = $this->ventanillas->consultarVentanillas();

        self::assertSame(['V01', 'V02', 'V03'], array_column($ventanillas, 'id'));
        self::assertSame([null, null, null], array_column($ventanillas, 'turnoActual'));
    }

    public function testSoloLosTurnosEnAtencionOcupanUnaVentanilla(): void
    {
        $activo = $this->guardarTurno(2, EstadoTurno::EnAtencion, 'V02');
        $this->guardarTurno(1, EstadoTurno::Atendido, 'V01');
        $this->guardarTurno(3, EstadoTurno::Cancelado);
        $this->guardarTurno(4);

        $ventanillas = $this->ventanillas->consultarVentanillas();

        self::assertSame(['V01', 'V02', 'V03'], array_column($ventanillas, 'id'));
        self::assertSame([null, $activo, null], array_column($ventanillas, 'turnoActual'));
    }

    #[DataProvider('ventanillasDePrimeraAsignacion')]
    public function testAsignaPorOrdenDeLlegadaDesdeDistintasVentanillas(string $primeraVentanilla): void
    {
        $tercero = $this->guardarTurno(3);
        $primero = $this->guardarTurno(1);
        $segundo = $this->guardarTurno(2);

        $primerAsignado = $this->ventanillas->asignarSiguienteTurno($primeraVentanilla);
        $segundoAsignado = $this->ventanillas->asignarSiguienteTurno('V01');

        self::assertSame($primero->id, $primerAsignado->id);
        self::assertSame($primero->secuencia, $primerAsignado->secuencia);
        self::assertSame($primero->fechaHoraRegistro, $primerAsignado->fechaHoraRegistro);
        self::assertSame(EstadoTurno::EnAtencion, $primerAsignado->estado);
        self::assertSame($primeraVentanilla, $primerAsignado->ventanillaAsignada);
        self::assertSame($segundo->id, $segundoAsignado->id);
        self::assertSame(EstadoTurno::EnAtencion, $segundoAsignado->estado);
        self::assertSame('V01', $segundoAsignado->ventanillaAsignada);
        self::assertSame([$primerAsignado, $segundoAsignado, $tercero], $this->repositorio->listar());
        self::assertSame(EstadoTurno::EnEspera, $primero->estado);
        self::assertNull($primero->ventanillaAsignada);
    }

    public function testRechazaAsignarEnVentanillaOcupada(): void
    {
        $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V02');
        $this->guardarTurno(2);

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V02', 'ocupada');
    }

    public function testAdmiteTresAtencionesYRechazaUnaCuarta(): void
    {
        $this->guardarTurno(1);
        $this->guardarTurno(2);
        $this->guardarTurno(3);
        $pendiente = $this->guardarTurno(4);

        $enV03 = $this->ventanillas->asignarSiguienteTurno('V03');
        $enV02 = $this->ventanillas->asignarSiguienteTurno('V02');
        $enV01 = $this->ventanillas->asignarSiguienteTurno('V01');

        self::assertSame(
            [$enV01, $enV02, $enV03],
            array_column($this->ventanillas->consultarVentanillas(), 'turnoActual'),
        );
        self::assertSame([$enV03, $enV02, $enV01, $pendiente], $this->repositorio->listar());

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V01', 'ocupada');
        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V04', 'inválida');
    }

    public function testRechazaAsignarConFilaVaciaAunqueHayaHistorial(): void
    {
        $this->guardarTurno(1, EstadoTurno::Atendido, 'V03');
        $this->guardarTurno(2, EstadoTurno::Cancelado);
        $this->guardarTurno(3, EstadoTurno::EnAtencion, 'V02');

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V03', 'No hay turnos en espera');
    }

    public function testDominioEligePorSecuenciaNumericaSinDependerDelOrdenDeEntrada(): void
    {
        $cancelado = $this->guardarTurno(98, EstadoTurno::Cancelado);
        $primero = $this->guardarTurno(99);
        $segundo = $this->guardarTurno(100);

        $asignado = Ventanilla::asignarSiguiente('V03', [$segundo, $cancelado, $primero]);

        self::assertSame('T99', $asignado->id);
        self::assertSame('V03', $asignado->ventanillaAsignada);
        self::assertSame(EstadoTurno::EnAtencion, $asignado->estado);
    }

    public function testDominioRechazaReasignarUnTurnoQueYaEstaEnAtencion(): void
    {
        $activo = $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V02');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No hay turnos en espera para la ventanilla V01.');

        Ventanilla::asignarSiguiente('V01', [$activo]);
    }

    /** @return array<string, array{string}> */
    public static function ventanillasDePrimeraAsignacion(): array
    {
        return ['CV-01' => ['V02'], 'RF-04' => ['V03']];
    }
}
