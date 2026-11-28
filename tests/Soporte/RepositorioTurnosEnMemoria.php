<?php

declare(strict_types=1);

namespace Sgtu\Tests\Soporte;

use Sgtu\Aplicacion\RepositorioTurnos;
use Sgtu\Dominio\Turno;

final class RepositorioTurnosEnMemoria implements RepositorioTurnos
{
    /** @var array<string, Turno> */
    private array $turnosPorId = [];

    /** @return list<Turno> */
    public function listar(): array
    {
        $turnos = array_values($this->turnosPorId);
        usort($turnos, static fn (Turno $a, Turno $b): int => $a->secuencia <=> $b->secuencia);

        return $turnos;
    }

    public function guardar(Turno $turno): void
    {
        $this->turnosPorId[$turno->id] = $turno;
    }
}
