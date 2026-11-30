<?php

declare(strict_types=1);

namespace Sgtu\Tests\Integracion;

use Sgtu\Dominio\Turno;
use Sgtu\Tests\Soporte\CasoConInterfaz;

final class TableroTest extends CasoConInterfaz
{
    public function testPresentaFilaEHistorialVaciosYVentanillasLibres(): void
    {
        $html = $this->html(prepararInterfaz('GET', [], [], $this->servicios));
        self::assertStringContainsString('No hay turnos disponibles', $html);
        self::assertSame(3, substr_count($html, 'Sin turno asignado'));
        self::assertSame(3, substr_count($html, 'disabled'));
        self::assertStringNotContainsString('<table>', $html);

        $historial = prepararInterfaz('GET', ['vista' => 'historial'], [], $this->servicios);
        self::assertStringContainsString('Todavía no hay turnos registrados.', $this->html($historial));
    }

    public function testUnaConsultaNoProcesaUnaAccionAunqueRecibaSusCampos(): void
    {
        $resultado = prepararInterfaz('GET', ['vista' => ['historial']], ['accion' => 'registrar'], $this->servicios);

        self::assertSame('operacion', $resultado['vista']);
        self::assertNull($resultado['exito']);
        self::assertSame([], $this->turnos->consultarHistorial());
    }

    public function testRegistroGuardadoSeVeEnLaFilaConFechaYHora(): void
    {
        $resultado = $this->post(['accion' => 'registrar']);
        $html = $this->html($resultado);

        self::assertSame(200, $resultado['codigo']);
        self::assertStringContainsString('Turno T01 registrado.', $html);
        self::assertStringContainsString('data-cancelar-turno="T01"', $html);
        self::assertStringContainsString('<time datetime="', $html);
        self::assertSame('T01', $resultado['datos']['fila'][0]->id);
        $controladorAnterior = $resultado;
        unset($controladorAnterior['tono']);

        $html = $this->html($controladorAnterior);

        self::assertStringContainsString('data-tono="espera"', $html);
        self::assertStringContainsString('Turno T01 registrado.', $html);
        self::assertStringContainsString('data-cancelar-turno="T01"', $html);
    }

    public function testAsignacionYFinalizacionSeReflejanEnLaInterfaz(): void
    {
        $this->turnos->registrarTurno();
        $this->turnos->registrarTurno();
        $asignacion = $this->post(['accion' => 'asignar', 'ventanilla' => 'V02']);

        self::assertStringContainsString('Turno T01 asignado a V02.', $this->html($asignacion));
        self::assertStringContainsString('figura atencion', $this->html($asignacion));
        self::assertSame('T02', $asignacion['datos']['fila'][0]->id);
        self::assertSame('T01', $asignacion['datos']['ventanillas'][1]->turnoActual->id);

        $finalizacion = $this->post(['accion' => 'finalizar', 'ventanilla' => 'V02']);
        self::assertStringContainsString('Turno T01 atendido en V02.', $this->html($finalizacion));
        self::assertNull($finalizacion['datos']['ventanillas'][1]->turnoActual);
        self::assertSame('V02', $finalizacion['datos']['historial'][0]->ventanillaAsignada);
    }

    public function testHistorialMuestraLosCuatroEstadosYLaVentanillaAsignada(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->turnos->registrarTurno();
        }
        $this->ventanillas->asignarSiguienteTurno('V01');
        $this->ventanillas->finalizarAtencion('V01');
        $this->ventanillas->asignarSiguienteTurno('V03');
        $this->turnos->cancelarTurno('T03');

        $resultado = prepararInterfaz('GET', ['vista' => 'historial'], [], $this->servicios);
        $html = $this->html($resultado);
        foreach (['En espera', 'En atención', 'Atendido', 'Cancelado', 'V01', 'V03'] as $texto) {
            self::assertStringContainsString($texto, $html);
        }
        self::assertSame(4, substr_count($html, '<th scope="row">'));
        self::assertStringNotContainsString('id="titulo-fila"', $html);
    }

    public function testSoloCancelaUnTurnoPendienteConConfirmacion(): void
    {
        $this->turnos->registrarTurno();
        $sinConfirmacion = $this->post(['accion' => 'cancelar', 'turno' => 'T01']);
        self::assertSame(422, $sinConfirmacion['codigo']);
        self::assertSame('T01', $sinConfirmacion['datos']['fila'][0]->id);

        $confirmada = $this->post(['accion' => 'cancelar', 'turno' => 'T01', 'confirmada' => '1']);
        self::assertStringContainsString('Turno T01 cancelado.', $this->html($confirmada));
        self::assertSame([], $confirmada['datos']['fila']);
        self::assertSame('Cancelado', $confirmada['datos']['historial'][0]->estado->value);
    }
}
