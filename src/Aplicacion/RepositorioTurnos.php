<?php

declare(strict_types=1);

namespace Sgtu\Aplicacion;

use Sgtu\Dominio\Turno;

interface RepositorioTurnos
{
    /** @return list<Turno> Todos los turnos por secuencia ascendente. */
    public function listar(): array;

    public function guardar(Turno $turno): void;
}
