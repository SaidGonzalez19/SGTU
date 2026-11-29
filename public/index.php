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

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$aviso = null;
session_name('SGTU_AVISO');
session_cache_limiter('');
header('Cache-Control: no-store');

// La sesión solo conserva el aviso de la respuesta; los turnos viven en el repositorio.
if ($metodo === 'POST' || ($metodo === 'GET' && isset($_COOKIE[session_name()]))) {
    if (!session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => 1])) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'No se pudo preparar la respuesta. No se ejecutó la operación.';
        return;
    }

    if ($metodo === 'GET') {
        $aviso = $_SESSION['resultado'] ?? null;
        unset($_SESSION['resultado']);
        session_write_close();
    }
}

$modelo = prepararInterfaz($metodo, $_GET, $_POST, $servicios);
if ($metodo === 'POST') {
    $_SESSION['resultado'] = array_intersect_key($modelo, array_flip(['codigo', 'exito', 'tono', 'error']));
    session_write_close();
    header('Location: ' . ($modelo['vista'] === 'historial' ? '?vista=historial' : './'), true, 303);
    return;
}
if ($aviso !== null && $modelo['codigo'] === 200) {
    $modelo = array_replace($modelo, $aviso);
}

http_response_code($modelo['codigo']);
if ($modelo['codigo'] === 405) {
    header('Allow: GET, POST');
}
header('Content-Type: text/html; charset=UTF-8');
renderizarInterfaz($modelo);
