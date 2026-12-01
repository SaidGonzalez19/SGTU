<?php

declare(strict_types=1);

namespace Sgtu\Tests\FuncionalidadNegocio;

use PHPUnit\Framework\Attributes\Group;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Ventanilla;
use Sgtu\Tests\Soporte\CasoConTurnos;

final class VentanillasYAsignacionTest extends CasoConTurnos
{
    #[Group('RF-01')]
    #[Group('RN-03')]
    public function testConsultaLasTresVentanillasLibresAlInicio(): void
    {
        $ventanillas = $this->ventanillas->consultarVentanillas();

        self::assertSame(['V01', 'V02', 'V03'], array_column($ventanillas, 'id'));
        self::assertSame([null, null, null], array_column($ventanillas, 'turnoActual'));
    }

    #[Group('RF-01')]
    #[Group('RN-04')]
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
    #[Group('RF-04')]
    #[Group('RN-01')]
    #[Group('RN-02')]
    #[Group('RN-05')]
    #[Group('RN-06')]
    #[Group('CV-01')]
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

    #[Group('RF-05')]
    #[Group('RN-04')]
    #[Group('RNF-R02')]
    #[Group('RNF-U02')]
    #[Group('CV-02')]
    public function testRechazaAsignarEnVentanillaOcupada(): void
    {
        $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V02');
        $this->guardarTurno(2);

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V02', 'ocupada');
    }

    #[Group('RF-04')]
    #[Group('RF-05')]
    #[Group('RN-03')]
    #[Group('RN-04')]
    #[Group('CV-03')]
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

    #[Group('RF-05')]
    #[Group('RN-09')]
    #[Group('RN-10')]
    #[Group('RNF-R02')]
    #[Group('RNF-U02')]
    public function testRechazaAsignarConFilaVaciaAunqueHayaHistorial(): void
    {
        $this->guardarTurno(1, EstadoTurno::Atendido, 'V03');
        $this->guardarTurno(2, EstadoTurno::Cancelado);
        $this->guardarTurno(3, EstadoTurno::EnAtencion, 'V02');

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V03', 'No hay turnos en espera');
    }

    #[Group('RF-04')]
    #[Group('RN-01')]
    #[Group('RN-02')]
    #[Group('RNF-S01')]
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

    #[Group('RF-05')]
    #[Group('RN-05')]
    #[Group('RN-10')]
    #[Group('RNF-S01')]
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

    #[Group('RF-04')]
    #[Group('RF-05')]
    #[Group('RN-05')]
    #[Group('RN-06')]
    #[Group('RN-10')]
    #[Group('RNF-R02')]
    public function testUnTurnoAsignadoNoPuedeOcuparOtraVentanilla(): void
    {
        $turno = $this->turnos->registrarTurno();
        $activo = $this->ventanillas->asignarSiguienteTurno('V02');

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V01', 'No hay turnos en espera');

        self::assertSame($turno->id, $activo->id);
        self::assertSame(EstadoTurno::EnAtencion, $activo->estado);
        self::assertSame(
            [null, $activo, null],
            array_column($this->ventanillas->consultarVentanillas(), 'turnoActual'),
        );
        self::assertSame([], $this->turnos->consultarFila());
        self::assertSame([$activo], $this->turnos->consultarHistorial());
    }
}
