<?php

declare(strict_types=1);

namespace Sgtu\Tests\Soporte;

use Sgtu\Aplicacion\RepositorioTurnos;
use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;

abstract class CasoConInterfaz extends CasoConTurnos
{
    protected array $servicios;

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__ . '/../../public/controlador.php';

        $this->servicios = ['turnos' => $this->turnos, 'ventanillas' => $this->ventanillas];
    }

    protected function crearServicios(RepositorioTurnos $repositorio): array
    {
        return [
            'turnos' => new ServicioTurnos($repositorio),
            'ventanillas' => new ServicioVentanillas($repositorio),
        ];
    }

    protected function post(array $formulario): array
    {
        return prepararInterfaz('POST', [], $formulario, $this->servicios);
    }

    protected function html(array $resultado): string
    {
        ob_start();
        try {
            renderizarInterfaz($resultado);

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
