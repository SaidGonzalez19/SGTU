<?php

declare(strict_types=1);

namespace Sgtu\Dominio;

use DateTimeImmutable;
use DomainException;

final readonly class Turno
{
    public function __construct(
        public string $id,
        public int $secuencia,
        public DateTimeImmutable $fechaHoraRegistro,
        public EstadoTurno $estado,
        public ?string $ventanillaAsignada = null,
    ) {
    }

    /** @param list<Turno> $historial */
    public static function registrar(array $historial, DateTimeImmutable $fechaHoraRegistro): self
    {
        $mayorSecuencia = 0;
        foreach ($historial as $turno) {
            $mayorSecuencia = max($mayorSecuencia, $turno->secuencia);
        }

        $secuencia = $mayorSecuencia + 1;

        return new self(sprintf('T%02d', $secuencia), $secuencia, $fechaHoraRegistro, EstadoTurno::EnEspera);
    }

    /**
     * @param list<Turno> $turnosPorSecuencia
     * @return list<Turno>
     */
    public static function filaDeEspera(array $turnosPorSecuencia): array
    {
        $fila = [];
        foreach ($turnosPorSecuencia as $turno) {
            if ($turno->estado === EstadoTurno::EnEspera) {
                $fila[] = $turno;
            }
        }

        return $fila;
    }

    /** @param list<Turno> $historial */
    public static function cancelar(string $turnoId, array $historial): self
    {
        if ($turnoId === '') {
            throw new DomainException('El ID del turno está vacío.');
        }

        if (preg_match('/\AT(?:0[1-9]|[1-9][0-9]+)\z/', $turnoId) !== 1) {
            throw new DomainException("El ID de turno «{$turnoId}» tiene un formato inválido.");
        }

        $turno = array_find($historial, static fn (Turno $turno): bool => $turno->id === $turnoId);
        if ($turno === null) {
            throw new DomainException("El turno {$turnoId} no existe.");
        }

        if ($turno->estado !== EstadoTurno::EnEspera) {
            throw new DomainException("El turno {$turnoId} está «{$turno->estado->value}» y no se puede cancelar.");
        }

        return new self(
            $turno->id,
            $turno->secuencia,
            $turno->fechaHoraRegistro,
            EstadoTurno::Cancelado,
            $turno->ventanillaAsignada,
        );
    }
}
