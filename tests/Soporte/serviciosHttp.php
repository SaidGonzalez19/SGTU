<?php

declare(strict_types=1);

use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Tests\Soporte\RepositorioTurnosEnMemoria;

// Solo se copia al entorno temporal de RegistroHttpTest; no es infraestructura de la aplicación.
require_once __DIR__ . '/RepositorioTurnosEnMemoria.php';
$archivo = __DIR__ . '/repositorio.temporal';
$repositorio = is_file($archivo)
    ? unserialize(file_get_contents($archivo))
    : new RepositorioTurnosEnMemoria();

// Conserva el escenario de prueba entre peticiones HTTP, sin acceder a la base real.
register_shutdown_function(static function () use ($archivo, $repositorio): void {
    file_put_contents($archivo, serialize($repositorio));
});

return [
    'turnos' => new ServicioTurnos($repositorio),
    'ventanillas' => new ServicioVentanillas($repositorio),
];
