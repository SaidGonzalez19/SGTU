<?php

declare(strict_types=1);

namespace Sgtu\Aplicacion;

use DateTimeImmutable;
use Sgtu\Dominio\Turno;

final class ServicioTurnos
{
    public function __construct(private readonly RepositorioTurnos $repositorio)
    {
    }

    public function registrarTurno(): Turno
    {
        $turno = Turno::registrar($this->repositorio->listar(), new DateTimeImmutable());
        $this->repositorio->guardar($turno);

        return $turno;
    }

    /** @return list<Turno> */
    public function consultarFila(): array
    {
        return Turno::filaDeEspera($this->repositorio->listar());
    }

    public function cancelarTurno(string $turnoId): Turno
    {
        $cancelado = Turno::cancelar($turnoId, $this->repositorio->listar());
        $this->repositorio->guardar($cancelado);

        return $cancelado;
    }

    /** @return list<Turno> */
    public function consultarHistorial(): array
    {
        return $this->repositorio->listar();
    }
}
