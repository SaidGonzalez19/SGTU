<?php

declare(strict_types=1);

use Sgtu\Aplicacion\ServicioTurnos;
use Sgtu\Aplicacion\ServicioVentanillas;
use Sgtu\Dominio\EstadoTurno;
use Sgtu\Dominio\Turno;

function prepararInterfaz(string $metodo, array $consulta, array $formulario, ?array $servicios): array
{
    $modelo = [
        'vista' => ($consulta['vista'] ?? null) === 'historial' ? 'historial' : 'operacion',
        'codigo' => 200,
        'exito' => null,
        'tono' => null,
        'error' => null,
        'datos' => null,
    ];

    if ($servicios === null) {
        $modelo['codigo'] = 503;
        $modelo['error'] = 'El almacenamiento de turnos no está disponible. No se puede consultar ni operar.';

        return $modelo;
    }

    $turnos = $servicios['turnos'];
    $ventanillas = $servicios['ventanillas'];

    if ($metodo === 'POST') {
        try {
            $modelo['exito'] = ejecutarAccion($formulario, $turnos, $ventanillas);
            $modelo['tono'] = match ($formulario['accion']) {
                'registrar' => 'espera',
                'asignar' => 'atencion',
                'finalizar' => 'atendido',
                'cancelar' => 'cancelado',
            };
        } catch (DomainException $error) {
            $modelo['codigo'] = 422;
            $modelo['error'] = $error->getMessage();
        } catch (RuntimeException) {
            $modelo['codigo'] = 503;
            $modelo['error'] = 'No se pudo guardar el cambio. No se confirmó la operación.';
        }
    } elseif ($metodo !== 'GET') {
        $modelo['codigo'] = 405;
        $modelo['error'] = 'Método de solicitud no permitido.';
    }

    try {
        $modelo['datos'] = [
            'fila' => $turnos->consultarFila(),
            'ventanillas' => $ventanillas->consultarVentanillas(),
            'historial' => $turnos->consultarHistorial(),
        ];
    } catch (RuntimeException) {
        $modelo['codigo'] = 503;
        $modelo['error'] = trim(($modelo['error'] ?? '') . ' No se pudo consultar el estado de los turnos.');
    }

    return $modelo;
}

function ejecutarAccion(array $formulario, ServicioTurnos $turnos, ServicioVentanillas $ventanillas): string
{
    return match (campoTexto($formulario, 'accion', 'La acción no es válida.')) {
        'registrar' => 'Turno ' . $turnos->registrarTurno()->id . ' registrado.',
        'asignar' => mensajeAtencion(
            $ventanillas->asignarSiguienteTurno(campoTexto($formulario, 'ventanilla', 'Indica una ventanilla válida.')),
            'asignado a'
        ),
        'finalizar' => mensajeAtencion(
            $ventanillas->finalizarAtencion(campoTexto($formulario, 'ventanilla', 'Indica una ventanilla válida.')),
            'atendido en'
        ),
        'cancelar' => cancelarConfirmado($formulario, $turnos),
        default => throw new DomainException('La acción no es válida.'),
    };
}

function campoTexto(array $formulario, string $campo, string $mensaje): string
{
    $valor = $formulario[$campo] ?? null;
    if (!is_string($valor)) {
        throw new DomainException($mensaje);
    }

    return $valor;
}

function cancelarConfirmado(array $formulario, ServicioTurnos $turnos): string
{
    $id = campoTexto($formulario, 'turno', 'Indica un ID de turno válido.');
    if (($formulario['confirmada'] ?? null) !== '1') {
        throw new DomainException("Confirma la cancelación del turno {$id} antes de continuar.");
    }

    return 'Turno ' . $turnos->cancelarTurno($id)->id . ' cancelado.';
}

function mensajeAtencion(Turno $turno, string $accion): string
{
    return "Turno {$turno->id} {$accion} {$turno->ventanillaAsignada}.";
}

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function indicadorEstado(EstadoTurno $estado): array
{
    return match ($estado) {
        EstadoTurno::EnEspera => ['espera', '◷'],
        EstadoTurno::EnAtencion => ['atencion', '●'],
        EstadoTurno::Atendido => ['atendido', '✓'],
        EstadoTurno::Cancelado => ['cancelado', '×'],
    };
}

function renderizarInterfaz(array $modelo): void
{
    require __DIR__ . '/vistas/tablero.php';
}

function renderizarFigura(string $tono, string $clave): void
{
    require __DIR__ . '/vistas/figura.php';
}
