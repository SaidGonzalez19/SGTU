<?php

declare(strict_types=1);

namespace Sgtu\Tests\Unitarios;

use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sgtu\Aplicacion\RepositorioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;
use Sgtu\Dominio\Ventanilla;
use Sgtu\Tests\Soporte\RepositorioTurnosEnMemoria;

final class ServicioVentanillasTest extends TestCase
{
    private RepositorioTurnosEnMemoria $repositorio;
    private ServicioVentanillas $servicio;

    protected function setUp(): void
    {
        require_once __DIR__ . '/../Soporte/RepositorioTurnosEnMemoria.php';

        $this->repositorio = new RepositorioTurnosEnMemoria();
        $this->servicio = new ServicioVentanillas($this->repositorio);
    }

    public function testConsultaLasTresVentanillasLibresAlInicio(): void
    {
        $ventanillas = $this->servicio->consultarVentanillas();

        self::assertSame(['V01', 'V02', 'V03'], array_column($ventanillas, 'id'));
        self::assertSame([null, null, null], array_column($ventanillas, 'turnoActual'));
    }

    public function testSoloLosTurnosEnAtencionOcupanUnaVentanilla(): void
    {
        $activo = $this->guardarTurno(2, EstadoTurno::EnAtencion, 'V02');
        $this->guardarTurno(1, EstadoTurno::Atendido, 'V01');
        $this->guardarTurno(3, EstadoTurno::Cancelado);
        $this->guardarTurno(4);

        $ventanillas = $this->servicio->consultarVentanillas();

        self::assertSame(['V01', 'V02', 'V03'], array_column($ventanillas, 'id'));
        self::assertSame([null, $activo, null], array_column($ventanillas, 'turnoActual'));
    }

    #[DataProvider('ventanillasDePrimeraAsignacion')]
    public function testAsignaPorOrdenDeLlegadaDesdeDistintasVentanillas(string $primeraVentanilla): void
    {
        $tercero = $this->guardarTurno(3);
        $primero = $this->guardarTurno(1);
        $segundo = $this->guardarTurno(2);

        $primerAsignado = $this->servicio->asignarSiguienteTurno($primeraVentanilla);
        $segundoAsignado = $this->servicio->asignarSiguienteTurno('V01');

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

    /** @return array<string, array{string}> */
    public static function ventanillasDePrimeraAsignacion(): array
    {
        return ['CV-01' => ['V02'], 'RF-04' => ['V03']];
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

        $enV03 = $this->servicio->asignarSiguienteTurno('V03');
        $enV02 = $this->servicio->asignarSiguienteTurno('V02');
        $enV01 = $this->servicio->asignarSiguienteTurno('V01');

        self::assertSame(
            [$enV01, $enV02, $enV03],
            array_column($this->servicio->consultarVentanillas(), 'turnoActual'),
        );
        self::assertSame([$enV03, $enV02, $enV01, $pendiente], $this->repositorio->listar());

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V01', 'ocupada');
        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V04', 'inválida');
    }

    public function testFinalizaSoloLaAtencionElegidaYPermiteReutilizarLaVentanilla(): void
    {
        $activoEnV02 = $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V02');
        $activoEnV01 = $this->guardarTurno(2, EstadoTurno::EnAtencion, 'V01');
        $pendiente = $this->guardarTurno(3);

        $atendido = $this->servicio->finalizarAtencion('V02');

        self::assertSame($activoEnV02->id, $atendido->id);
        self::assertSame($activoEnV02->secuencia, $atendido->secuencia);
        self::assertSame($activoEnV02->fechaHoraRegistro, $atendido->fechaHoraRegistro);
        self::assertSame(EstadoTurno::Atendido, $atendido->estado);
        self::assertSame('V02', $atendido->ventanillaAsignada);
        self::assertSame(
            [$activoEnV01, null, null],
            array_column($this->servicio->consultarVentanillas(), 'turnoActual'),
        );
        self::assertSame([$atendido, $activoEnV01, $pendiente], $this->repositorio->listar());
        $this->comprobarRechazoSinCambios('finalizarAtencion', 'V02', 'libre');

        $asignado = $this->servicio->asignarSiguienteTurno('V02');

        self::assertSame($pendiente->id, $asignado->id);
        self::assertSame('V02', $asignado->ventanillaAsignada);
        self::assertSame(EstadoTurno::EnAtencion, $asignado->estado);
        self::assertSame([$atendido, $activoEnV01, $asignado], $this->repositorio->listar());
    }

    public function testRechazaAsignarConFilaVaciaAunqueHayaHistorial(): void
    {
        $this->guardarTurno(1, EstadoTurno::Atendido, 'V03');
        $this->guardarTurno(2, EstadoTurno::Cancelado);
        $this->guardarTurno(3, EstadoTurno::EnAtencion, 'V02');

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', 'V03', 'No hay turnos en espera');
    }

    public function testRechazaFinalizarEnVentanillaLibreAunqueOtraEsteOcupada(): void
    {
        $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V01');
        $this->guardarTurno(2);

        $this->comprobarRechazoSinCambios('finalizarAtencion', 'V02', 'libre');
    }

    #[DataProvider('idsInvalidos')]
    public function testRechazaIdsInvalidosEnAmbasOperaciones(string $id): void
    {
        $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V02');
        $this->guardarTurno(2);

        $this->comprobarRechazoSinCambios('asignarSiguienteTurno', $id, 'inválida');
        $this->comprobarRechazoSinCambios('finalizarAtencion', $id, 'inválida');
    }

    /** @return array<string, array{string}> */
    public static function idsInvalidos(): array
    {
        return [
            'vacío' => [''],
            'malformado' => ['V1'],
            'minúsculas' => ['v01'],
            'espacio' => ['V01 '],
            'fuera de rango' => ['V04'],
        ];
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

    public function testDominioRechazaFinalizarUnTurnoAtendido(): void
    {
        $atendido = $this->guardarTurno(1, EstadoTurno::Atendido, 'V02');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La ventanilla V02 está libre.');

        Ventanilla::finalizarAtencion('V02', [$atendido]);
    }

    public function testPropagaElFalloDeGuardadoSinAlterarElTurnoPrevio(): void
    {
        $pendiente = $this->guardarTurno(1);
        $repositorio = $this->createMock(RepositorioTurnos::class);
        $repositorio->method('listar')->willReturn([$pendiente]);
        $error = new RuntimeException('No se pudo guardar el turno.');
        $repositorio->expects(self::once())->method('guardar')->willThrowException($error);
        $servicio = new ServicioVentanillas($repositorio);

        try {
            $servicio->asignarSiguienteTurno('V01');
            self::fail('La asignación no se debe confirmar si guardar falla.');
        } catch (RuntimeException $excepcion) {
            self::assertSame($error, $excepcion);
        }

        self::assertSame(EstadoTurno::EnEspera, $pendiente->estado);
        self::assertNull($servicio->consultarVentanillas()[0]->turnoActual);
    }

    private function guardarTurno(
        int $secuencia,
        EstadoTurno $estado = EstadoTurno::EnEspera,
        ?string $ventanillaId = null,
    ): Turno {
        $turno = new Turno(
            sprintf('T%02d', $secuencia),
            $secuencia,
            new DateTimeImmutable('2026-11-27T09:00:00-06:00'),
            $estado,
            $ventanillaId,
        );
        $this->repositorio->guardar($turno);

        return $turno;
    }

    private function comprobarRechazoSinCambios(string $operacion, string $id, string $causa): void
    {
        $antes = $this->repositorio->listar();

        try {
            $this->servicio->{$operacion}($id);
            self::fail('La operación debía ser rechazada.');
        } catch (DomainException $excepcion) {
            self::assertStringContainsString($causa, $excepcion->getMessage());
            if ($id !== '') {
                self::assertStringContainsString($id, $excepcion->getMessage());
            }
        }

        self::assertSame($antes, $this->repositorio->listar());
    }
}
