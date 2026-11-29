<?php

declare(strict_types=1);

use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;

require __DIR__ . '/controlador.php';

$raiz = dirname(__DIR__);
$entradaServicios = $raiz . '/src/Infraestructura/servicios.php';
$autocarga = $raiz . '/vendor/autoload.php';
$servicios = null;

if (is_file($entradaServicios) && is_file($autocarga)) {
    require $autocarga;

    try {
        $candidatos = require $entradaServicios;
        if (
            is_array($candidatos)
            && ($candidatos['turnos'] ?? null) instanceof ServicioTurnos
            && ($candidatos['ventanillas'] ?? null) instanceof ServicioVentanillas
        ) {
            $servicios = $candidatos;
        }
    } catch (RuntimeException) {
        // La interfaz informa que el almacenamiento no está disponible, sin exponer detalles internos.
    }
}

$modelo = prepararInterfaz($_SERVER['REQUEST_METHOD'] ?? 'GET', $_GET, $_POST, $servicios);
http_response_code($modelo['codigo']);
if ($modelo['codigo'] === 405) {
    header('Allow: GET, POST');
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
renderizarInterfaz($modelo);
