<?php

declare(strict_types=1);

namespace Sgtu\Tests\Integracion;

use PHPUnit\Framework\Attributes\Group;
use PDO;
use PHPUnit\Framework\TestCase;

final class EntornoTest extends TestCase
{
    #[Group('entorno')]
    public function testPhpPuedeConsultarSqlite(): void
    {
        $conexion = new PDO('sqlite::memory:');
        $resultado = $conexion->query('SELECT 1')->fetchColumn();

        self::assertSame(1, (int) $resultado);
    }
}
