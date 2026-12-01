<?php

declare(strict_types=1);

namespace Sgtu\Tests\NoFuncionales;

use PHPUnit\Framework\Attributes\Group;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Infraestructura\RepositorioTurnosSQLite;
use Sgtu\Tests\Soporte\CasoConSQLite;

final class RecuperacionTrasReinicioTest extends CasoConSQLite
{
    #[Group('RF-11')]
    #[Group('RN-02')]
    #[Group('RNF-R01')]
    #[Group('CV-07')]
    #[Group('CV-08')]
    public function testRecuperaCuatroEstadosYContinuaLaSecuenciaAlReabrir(): void
    {
        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $turnos = new ServicioTurnos($repositorio);
        $ventanillas = new ServicioVentanillas($repositorio);
        self::assertSame([], $turnos->consultarHistorial());
        for ($i = 0; $i < 4; $i++) {
            $turnos->registrarTurno();
        }
        $ventanillas->asignarSiguienteTurno('V02');
        $ventanillas->finalizarAtencion('V02');
        $ventanillas->asignarSiguienteTurno('V03');
        $turnos->cancelarTurno('T03');
        $antes = $turnos->consultarHistorial();
        unset($turnos, $ventanillas, $repositorio);

        $repositorio = new RepositorioTurnosSQLite($this->ruta);
        $turnos = new ServicioTurnos($repositorio);
        $ventanillas = new ServicioVentanillas($repositorio);
        self::assertEquals($antes, $turnos->consultarHistorial());
        self::assertSame(
            [EstadoTurno::Atendido, EstadoTurno::EnAtencion, EstadoTurno::Cancelado, EstadoTurno::EnEspera],
            array_column($turnos->consultarHistorial(), 'estado')
        );
        self::assertSame('V02', $turnos->consultarHistorial()[0]->ventanillaAsignada);
        self::assertSame('T02', $ventanillas->consultarVentanillas()[2]->turnoActual->id);
        self::assertSame(['T04'], array_column($turnos->consultarFila(), 'id'));
        self::assertSame('T05', $turnos->registrarTurno()->id);
        self::assertSame([1, 2, 3, 4, 5], array_column($turnos->consultarHistorial(), 'secuencia'));
    }

    #[Group('RF-02')]
    #[Group('RF-11')]
    #[Group('RN-02')]
    #[Group('RN-09')]
    #[Group('RNF-R01')]
    #[Group('CV-08')]
    public function testNoReutilizaIdCuandoTodosLosTurnosSonTerminales(): void
    {
        $turnos = new ServicioTurnos(new RepositorioTurnosSQLite($this->ruta));
        $turnos->registrarTurno();
        $turnos->cancelarTurno('T01');
        unset($turnos);
        $turnos = new ServicioTurnos(new RepositorioTurnosSQLite($this->ruta));
        self::assertSame([], $turnos->consultarFila());
        self::assertSame('T02', $turnos->registrarTurno()->id);
    }
}
