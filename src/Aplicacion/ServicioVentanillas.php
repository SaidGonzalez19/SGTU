<?php

declare(strict_types=1);

namespace Sgtu\Aplicacion;

use Sgtu\Dominio\Turno;
use Sgtu\Dominio\Ventanilla;

final class ServicioVentanillas
{
    public function __construct(private readonly RepositorioTurnos $repositorio)
    {
    }

    /** @return list<Ventanilla> */
    public function consultarVentanillas(): array
    {
        return Ventanilla::consultarTodas($this->repositorio->listar());
    }

    public function asignarSiguienteTurno(string $ventanillaId): Turno
    {
        $turno = Ventanilla::asignarSiguiente($ventanillaId, $this->repositorio->listar());
        $this->repositorio->guardar($turno);

        return $turno;
    }

    public function finalizarAtencion(string $ventanillaId): Turno
    {
        $turno = Ventanilla::finalizarAtencion($ventanillaId, $this->repositorio->listar());
        $this->repositorio->guardar($turno);

        return $turno;
    }
}
