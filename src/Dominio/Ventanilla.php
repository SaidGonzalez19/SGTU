<?php

declare(strict_types=1);

namespace Sgtu\Dominio;

use DomainException;

final readonly class Ventanilla
{
    private const IDS = ['V01', 'V02', 'V03'];

    private function __construct(
        public string $id,
        public ?Turno $turnoActual,
    ) {
    }

    /**
     * @param list<Turno> $turnos
     * @return list<Ventanilla>
     */
    public static function consultarTodas(array $turnos): array
    {
        $ventanillas = [];
        foreach (self::IDS as $id) {
            $ventanillas[] = self::buscar($id, $turnos);
        }

        return $ventanillas;
    }

    /** @param list<Turno> $turnos */
    public static function asignarSiguiente(string $id, array $turnos): Turno
    {
        $ventanilla = self::buscar($id, $turnos);
        if ($ventanilla->turnoActual !== null) {
            throw new DomainException("La ventanilla {$id} está ocupada.");
        }

        $siguiente = null;
        foreach ($turnos as $turno) {
            if (
                $turno->estado === EstadoTurno::EnEspera
                && ($siguiente === null || $turno->secuencia < $siguiente->secuencia)
            ) {
                $siguiente = $turno;
            }
        }

        if ($siguiente === null) {
            throw new DomainException("No hay turnos en espera para la ventanilla {$id}.");
        }

        return new Turno(
            $siguiente->id,
            $siguiente->secuencia,
            $siguiente->fechaHoraRegistro,
            EstadoTurno::EnAtencion,
            $id,
        );
    }

    /** @param list<Turno> $turnos */
    public static function finalizarAtencion(string $id, array $turnos): Turno
    {
        $turno = self::buscar($id, $turnos)->turnoActual;
        if ($turno === null) {
            throw new DomainException("La ventanilla {$id} está libre.");
        }

        return new Turno(
            $turno->id,
            $turno->secuencia,
            $turno->fechaHoraRegistro,
            EstadoTurno::Atendido,
            $turno->ventanillaAsignada,
        );
    }

    /** @param list<Turno> $turnos */
    private static function buscar(string $id, array $turnos): self
    {
        if (!in_array($id, self::IDS, true)) {
            throw new DomainException("Ventanilla inválida «{$id}». Usa V01, V02 o V03.");
        }

        foreach ($turnos as $turno) {
            if (
                $turno->estado === EstadoTurno::EnAtencion
                && $turno->ventanillaAsignada === $id
            ) {
                return new self($id, $turno);
            }
        }

        return new self($id, null);
    }
}
