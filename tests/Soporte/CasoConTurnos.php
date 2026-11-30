<?php

declare(strict_types=1);

namespace Sgtu\Tests\Soporte;

use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;

abstract class CasoConTurnos extends TestCase
{
    protected RepositorioTurnosEnMemoria $repositorio;
    protected ServicioTurnos $turnos;
    protected ServicioVentanillas $ventanillas;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioTurnosEnMemoria();
        $this->turnos = new ServicioTurnos($this->repositorio);
        $this->ventanillas = new ServicioVentanillas($this->repositorio);
    }

    protected function guardarTurno(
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

    protected function comprobarRechazoSinCambios(string $operacion, string $id, string $causa): void
    {
        $antes = $this->repositorio->listar();

        try {
            $this->ventanillas->{$operacion}($id);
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
