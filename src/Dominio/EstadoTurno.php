<?php

declare(strict_types=1);

namespace Sgtu\Dominio;

enum EstadoTurno: string
{
    case EnEspera = 'En espera';
    case EnAtencion = 'En atención';
    case Atendido = 'Atendido';
    case Cancelado = 'Cancelado';
}
