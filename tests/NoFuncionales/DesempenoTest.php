<?php

declare(strict_types=1);

namespace Sgtu\Tests\NoFuncionales;

use PHPUnit\Framework\Attributes\Group;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Infraestructura\RepositorioTurnosSQLite;
use Sgtu\Tests\Soporte\CasoConSQLite;

final class DesempenoTest extends CasoConSQLite
{
    private ServicioTurnos $turnos;
    private ServicioVentanillas $ventanillas;

    protected function setUp(): void
    {
        parent::setUp();
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $this->turnos = new ServicioTurnos($repositorio);
        $this->ventanillas = new ServicioVentanillas($repositorio);
    }

    #[Group('RNF-P01')]
    public function testRegistraElTurnoNumero200EnNoMasDeDosSegundos(): void
    {
        $this->prepararTurnos(199);

        $nuevo = $this->medir('Registro del turno 200', fn () => $this->turnos->registrarTurno());

        self::assertSame('T200', $nuevo->id);
        self::assertSame(200, $nuevo->secuencia);
        self::assertSame(EstadoTurno::EnEspera, $nuevo->estado);
        self::assertNull($nuevo->ventanillaAsignada);
        $persistidos = (new RepositorioTurnosSQLite($this->ruta))->listar();
        self::assertCount(200, $persistidos);
        self::assertEquals($nuevo, $persistidos[199]);
    }

    #[Group('RNF-P01')]
    public function testConsultaLaFilaDe200TurnosEnNoMasDeDosSegundos(): void
    {
        $this->prepararTurnos(200);

        $fila = $this->medir('Consulta de fila con 200 turnos', fn () => $this->turnos->consultarFila());

        self::assertCount(200, $fila);
        self::assertSame(range(1, 200), array_column($fila, 'secuencia'));
        self::assertSame('T01', $fila[0]->id);
        self::assertSame('T200', $fila[199]->id);
        self::assertSame(array_fill(0, 200, EstadoTurno::EnEspera), array_column($fila, 'estado'));
        self::assertEquals($fila, (new RepositorioTurnosSQLite($this->ruta))->listar());
    }

    #[Group('RNF-P01')]
    public function testAsignaCon200TurnosEnNoMasDeDosSegundos(): void
    {
        $this->prepararTurnos(200);

        $asignado = $this->medir(
            'Asignación con 200 turnos',
            fn () => $this->ventanillas->asignarSiguienteTurno('V02'),
        );

        self::assertSame('T01', $asignado->id);
        self::assertSame(EstadoTurno::EnAtencion, $asignado->estado);
        self::assertSame('V02', $asignado->ventanillaAsignada);
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        self::assertCount(200, $repositorio->listar());
        self::assertEquals($asignado, (new ServicioVentanillas($repositorio))->consultarVentanillas()[1]->turnoActual);
        self::assertSame(range(2, 200), array_column((new ServicioTurnos($repositorio))->consultarFila(), 'secuencia'));
    }

    #[Group('RNF-P01')]
    public function testFinalizaCon200TurnosEnNoMasDeDosSegundos(): void
    {
        $this->prepararTurnos(200);
        $this->ventanillas->asignarSiguienteTurno('V02');

        $atendido = $this->medir('Finalización con 200 turnos', fn () => $this->ventanillas->finalizarAtencion('V02'));

        self::assertSame('T01', $atendido->id);
        self::assertSame(EstadoTurno::Atendido, $atendido->estado);
        self::assertSame('V02', $atendido->ventanillaAsignada);
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        self::assertCount(200, $repositorio->listar());
        self::assertEquals($atendido, $repositorio->listar()[0]);
        self::assertNull((new ServicioVentanillas($repositorio))->consultarVentanillas()[1]->turnoActual);
        self::assertSame(range(2, 200), array_column((new ServicioTurnos($repositorio))->consultarFila(), 'secuencia'));
    }

    private function prepararTurnos(int $cantidad): void
    {
        for ($i = 0; $i < $cantidad; $i++) {
            $this->turnos->registrarTurno();
        }
        self::assertCount($cantidad, $this->turnos->consultarHistorial());
    }

    private function medir(string $operacion, callable $ejecutar): mixed
    {
        // Se mide el servicio con lectura/escritura SQLite, sin preparación, aserciones, HTTP ni renderizado.
        $inicio = hrtime(true);
        $resultado = $ejecutar();
        $segundos = (hrtime(true) - $inicio) / 1_000_000_000;

        fwrite(STDOUT, sprintf("\n[RNF-P01] %s: %.6f s (límite: 2 s)\n", $operacion, $segundos));
        self::assertLessThanOrEqual(2.0, $segundos, $operacion . ' excedió el límite de RNF-P01.');

        return $resultado;
    }
}
