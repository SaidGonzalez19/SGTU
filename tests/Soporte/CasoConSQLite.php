<?php

declare(strict_types=1);

namespace Sgtu\Tests\Soporte;

use PHPUnit\Framework\TestCase;

abstract class CasoConSQLite extends TestCase
{
    protected string $ruta;

    protected function setUp(): void
    {
        $this->ruta = sys_get_temp_dir() . '/sgtu-sqlite-' . bin2hex(random_bytes(8)) . '.sqlite';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->ruta . '*') as $archivo) {
            unlink($archivo);
        }
    }
}
