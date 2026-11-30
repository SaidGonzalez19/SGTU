<?php

declare(strict_types=1);

namespace Sgtu\Tests\NoFuncionales;

use DomainException;
use Sgtu\Dominio\Turno;
use Sgtu\Dominio\Ventanilla;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Tests\Soporte\CasoConInterfaz;

final class ValidacionEntradasTest extends CasoConInterfaz
{
    #[DataProvider('idsInvalidos')]
    #[Group('RN-03')]
    #[Group('RNF-S01')]
    #[Group('RNF-S04')]
    #[Group('RNF-R02')]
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

    #[Group('RNF-S04')]
    public function testRechazaTiposIncorrectosYEscapaElIdDelError(): void
    {
        $tipo = $this->post(['accion' => 'asignar', 'ventanilla' => ['V01']]);
        self::assertSame('Indica una ventanilla válida.', $tipo['error']);
        $error = $this->post(['accion' => 'asignar', 'ventanilla' => '<V01>']);
        self::assertStringContainsString('&lt;V01&gt;', $this->html($error));
        self::assertStringNotContainsString('<V01>', $this->html($error));
    }

    #[DataProvider('cancelacionesDirectasInvalidas')]
    #[Group('RF-09')]
    #[Group('RN-07')]
    #[Group('RNF-S01')]
    #[Group('RNF-S04')]
    public function testElDominioValidaLaCancelacionSinPasarPorLaInterfaz(string $id, string $motivo): void
    {
        $activo = $this->guardarTurno(1, EstadoTurno::EnAtencion, 'V02');
        $atendido = $this->guardarTurno(2, EstadoTurno::Atendido, 'V01');
        $cancelado = $this->guardarTurno(3, EstadoTurno::Cancelado);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage($motivo);
        Turno::cancelar($id, [$activo, $atendido, $cancelado]);
    }

    public static function cancelacionesDirectasInvalidas(): array
    {
        return [
            'vacío' => ['', 'vacío'],
            'malformado' => ['T1', 'formato inválido'],
            'inexistente' => ['T99', 'no existe'],
            'en atención' => ['T01', 'En atención'],
            'atendido' => ['T02', 'Atendido'],
            'cancelado' => ['T03', 'Cancelado'],
        ];
    }

    #[DataProvider('idsInvalidos')]
    #[Group('RN-03')]
    #[Group('RNF-S01')]
    #[Group('RNF-S04')]
    public function testElDominioValidaLaVentanillaSinPasarPorLaInterfaz(string $id): void
    {
        $pendiente = $this->guardarTurno(1);
        foreach (['asignarSiguiente', 'finalizarAtencion'] as $operacion) {
            try {
                Ventanilla::{$operacion}($id, [$pendiente]);
                self::fail('El dominio debía rechazar la ventanilla inválida.');
            } catch (DomainException $error) {
                self::assertStringContainsString('inválida', $error->getMessage());
            }
        }
        self::assertSame(EstadoTurno::EnEspera, $pendiente->estado);
        self::assertNull($pendiente->ventanillaAsignada);
    }
}
