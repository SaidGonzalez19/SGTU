<?php

declare(strict_types=1);

namespace Sgtu\Tests\FuncionalidadNegocio;

use RuntimeException;
use Sgtu\Aplicacion\RepositorioTurnos;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Tests\Soporte\CasoConInterfaz;

final class RetroalimentacionTest extends CasoConInterfaz
{
    public function testPropagaElErrorSiElRegistroNoSeGuarda(): void
    {
        $repositorio = $this->createMock(RepositorioTurnos::class);
        $repositorio->method('listar')->willReturn([]);
        $error = new RuntimeException('No se pudo guardar el turno.');
        $repositorio->expects(self::once())->method('guardar')->willThrowException($error);

        $this->expectExceptionObject($error);
        (new ServicioTurnos($repositorio))->registrarTurno();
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

    public function testVentanillaOcupadaConservaFilaYMuestraMotivo(): void
    {
        $this->turnos->registrarTurno();
        $this->turnos->registrarTurno();
        $this->ventanillas->asignarSiguienteTurno('V02');
        $resultado = $this->post(['accion' => 'asignar', 'ventanilla' => 'V02']);

        self::assertSame(422, $resultado['codigo']);
        self::assertNull($resultado['exito']);
        self::assertStringContainsString('La ventanilla V02 está ocupada.', $this->html($resultado));
        self::assertSame('T02', $resultado['datos']['fila'][0]->id);
        self::assertSame('T01', $resultado['datos']['ventanillas'][1]->turnoActual->id);
    }

    public function testFalloDeEscrituraConservaLaFilaYNoConfirmaElCambio(): void
    {
        $this->turnos->registrarTurno();
        $repositorio = $this->createMock(RepositorioTurnos::class);
        $repositorio->method('listar')->willReturn($this->turnos->consultarHistorial());
        $repositorio->expects(self::once())->method('guardar')->willThrowException(new RuntimeException('Detalle SQL'));
        $resultado = prepararInterfaz('POST', [], ['accion' => 'registrar'], $this->crearServicios($repositorio));
        $html = $this->html($resultado);

        self::assertSame(503, $resultado['codigo']);
        self::assertNull($resultado['exito']);
        self::assertSame('T01', $resultado['datos']['fila'][0]->id);
        self::assertStringContainsString('No se pudo guardar el cambio.', $html);
        self::assertStringNotContainsString('Detalle SQL', $html);
        self::assertStringNotContainsString('role="status"', $html);
    }

    public function testFalloDeConsultaEInfraestructuraNoParecenUnaFilaVacia(): void
    {
        $repositorio = $this->createStub(RepositorioTurnos::class);
        $repositorio->method('listar')->willThrowException(new RuntimeException('Ruta interna'));
        $lectura = prepararInterfaz('GET', [], [], $this->crearServicios($repositorio));
        self::assertSame('No se pudo consultar el estado de los turnos.', $lectura['error']);
        self::assertNull($lectura['datos']);
        self::assertStringNotContainsString('No hay turnos disponibles', $this->html($lectura));
        self::assertStringNotContainsString('Ruta interna', $this->html($lectura));

        $sinServicios = prepararInterfaz('GET', [], [], null);
        self::assertSame(503, $sinServicios['codigo']);
        self::assertStringContainsString('almacenamiento de turnos no está disponible', $this->html($sinServicios));
    }
}
