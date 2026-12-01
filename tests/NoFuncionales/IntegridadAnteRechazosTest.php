<?php

declare(strict_types=1);

namespace Sgtu\Tests\NoFuncionales;

use PHPUnit\Framework\Attributes\Group;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;
use Sgtu\Tests\Soporte\CasoConTurnos;

final class IntegridadAnteRechazosTest extends CasoConTurnos
{
    #[DataProvider('cancelacionesInvalidas')]
    #[Group('RF-09')]
    #[Group('RN-07')]
    #[Group('RN-09')]
    #[Group('RNF-R02')]
    #[Group('RNF-S01')]
    #[Group('RNF-S04')]
    #[Group('RNF-U02')]
    #[Group('CV-06')]
    public function testElRechazoConservaLaFilaElHistorialYLaVentanilla(string $id, string $motivo): void
    {
        $hora = new DateTimeImmutable('2026-11-27T09:00:00-06:00');
        $pendiente = new Turno('T01', 1, $hora, EstadoTurno::EnEspera);
        $activo = new Turno('T02', 2, $hora, EstadoTurno::EnAtencion, 'V02');
        $atendido = new Turno('T03', 3, $hora, EstadoTurno::Atendido, 'V01');
        $cancelado = new Turno('T04', 4, $hora, EstadoTurno::Cancelado);
        foreach ([$activo, $cancelado, $pendiente, $atendido] as $turno) {
            $this->repositorio->guardar($turno);
        }

        try {
            $this->turnos->cancelarTurno($id);
            self::fail('Se esperaba el rechazo de la cancelación.');
        } catch (DomainException $error) {
            self::assertStringContainsString($motivo, $error->getMessage());
            if ($id !== '') {
                self::assertStringContainsString($id, $error->getMessage());
            }
        }

        self::assertSame([$pendiente, $activo, $atendido, $cancelado], $this->turnos->consultarHistorial());
        self::assertSame([$pendiente], $this->turnos->consultarFila());
        $ocupacion = array_column($this->ventanillas->consultarVentanillas(), 'turnoActual');
        self::assertSame([null, $activo, null], $ocupacion);
    }

    public static function cancelacionesInvalidas(): array
    {
        return [
            'ID vacío' => ['', 'vacío'],
            'solo espacios' => ['   ', 'formato inválido'],
            'un dígito' => ['T1', 'formato inválido'],
            'minúscula' => ['t01', 'formato inválido'],
            'secuencia cero' => ['T00', 'formato inválido'],
            'ceros adicionales' => ['T001', 'formato inválido'],
            'salto de línea' => ["T01\n", 'formato inválido'],
            'inexistente' => ['T05', 'no existe'],
            'en atención' => ['T02', 'En atención'],
            'atendido' => ['T03', 'Atendido'],
            'cancelado' => ['T04', 'Cancelado'],
        ];
    }
}
