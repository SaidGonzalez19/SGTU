<?php

declare(strict_types=1);

namespace Sgtu\Tests\NoFuncionales;

use PHPUnit\Framework\Attributes\DataProvider;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Tests\Soporte\CasoConInterfaz;

final class ValidacionEntradasTest extends CasoConInterfaz
{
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

    public function testRechazaTiposIncorrectosYEscapaElIdDelError(): void
    {
        $tipo = $this->post(['accion' => 'asignar', 'ventanilla' => ['V01']]);
        self::assertSame('Indica una ventanilla válida.', $tipo['error']);
        $error = $this->post(['accion' => 'asignar', 'ventanilla' => '<V01>']);
        self::assertStringContainsString('&lt;V01&gt;', $this->html($error));
        self::assertStringNotContainsString('<V01>', $this->html($error));
    }
}
