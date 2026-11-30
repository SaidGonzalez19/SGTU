<?php

declare(strict_types=1);

use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Infraestructura\RepositorioTurnosSQLite;

$ruta = getenv('SGTU_DB_PATH');
if ($ruta === false) {
    $ruta = dirname(__DIR__, 2) . '/datos/sgtu.sqlite';
}
if (trim($ruta) === '' || $ruta === ':memory:') {
    throw new RuntimeException('Configura una ruta de archivo para conservar los turnos.');
}

$directorio = dirname($ruta);
if (!is_dir($directorio) && !@mkdir($directorio, 0700, true) && !is_dir($directorio)) {
    throw new RuntimeException('No se pudo preparar el directorio de almacenamiento de turnos.');
}

$repositorio = new RepositorioTurnosSQLite($ruta);

return [
    'turnos' => new ServicioTurnos($repositorio),
    'ventanillas' => new ServicioVentanillas($repositorio),
];
