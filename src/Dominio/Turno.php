<?php

declare(strict_types=1);

namespace Sgtu\Dominio;

use DateTimeImmutable;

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
}
