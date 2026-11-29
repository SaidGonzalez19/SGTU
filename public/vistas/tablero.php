<?php

/** @var array $modelo */
if (!isset($modelo)) {
    http_response_code(404);
    return;
}
$esHistorial = $modelo['vista'] === 'historial';
$datos = $modelo['datos'];
$tonoAviso = $modelo['tono'] ?? '';
// Una revisión en memoria puede seguir sirviendo el controlador anterior tras editar la vista.
if ($tonoAviso === '' && $modelo['exito'] !== null) {
    $tonoAviso = match (true) {
        str_ends_with($modelo['exito'], ' registrado.') => 'espera',
        str_contains($modelo['exito'], ' asignado a ') => 'atencion',
        str_contains($modelo['exito'], ' atendido en ') => 'atendido',
        str_ends_with($modelo['exito'], ' cancelado.') => 'cancelado',
        default => '',
    };
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $esHistorial ? 'Historial de turnos' : 'Gestión de turnos' ?> · SGTU</title>
    <link rel="stylesheet" href="interfaz.css">
    <script src="assets/fondos/rotacion.js"></script>
    <script src="confirmacion.js" defer></script>
</head>
<body>
<div class="fondos" aria-hidden="true"><span></span><span></span><span></span></div>
<main class="tablero">
    <header class="cabecera">
        <h1><?= $esHistorial ? 'Historial de turnos' : 'Gestión de turnos' ?></h1>
        <nav class="acciones" aria-label="Operaciones y vistas">
            <a class="boton alterno" href="<?= $esHistorial ? './' : '?vista=historial' ?>">
                <?= $esHistorial ? '← Volver a la fila' : 'Historial' ?>
            </a>
            <?php if ($datos !== null) : ?>
                <form method="post" action="<?= $esHistorial ? '?vista=historial' : './' ?>">
                    <button class="boton principal" name="accion" value="registrar">+ Registrar turno</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <?php if ($modelo['error'] !== null) : ?>
        <p class="aviso error" role="alert"><?= escapar($modelo['error']) ?></p>
    <?php endif; ?>

    <?php if ($datos !== null && $esHistorial) : ?>
        <div class="historial">
            <section class="panel" aria-label="Registro de turnos">
                <?php if ($datos['historial'] === []) : ?>
                    <p class="vacio">Todavía no hay turnos registrados.</p>
                <?php else : ?>
                    <div class="desplazable" tabindex="0" role="region" aria-label="Tabla del historial">
                        <table>
                            <thead><tr>
                                <th scope="col">Folio</th><th scope="col">Registro</th>
                                <th scope="col">Estado</th><th scope="col">Ventanilla</th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($datos['historial'] as $indice => $turno) : ?>
                                <?php [$tono, $simbolo] = indicadorEstado($turno->estado); ?>
                                <tr>
                                    <th scope="row">
                                        <?php renderizarFigura($tono, 'historial-' . $indice); ?>
                                        <?= escapar($turno->id) ?>
                                    </th>
                                    <td><?= escapar($turno->fechaHoraRegistro->format('d/m/Y H:i:s')) ?></td>
                                    <td>
                                        <span class="estado <?= escapar($tono) ?>">
                                            <span aria-hidden="true"><?= escapar($simbolo) ?></span>
                                            <?= escapar($turno->estado->value) ?>
                                        </span>
                                    </td>
                                    <td><?= escapar($turno->ventanillaAsignada ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    <?php elseif ($datos !== null) : ?>
        <div class="operacion">
            <section class="panel panel-fila" aria-labelledby="titulo-fila">
                <header class="seccion">
                    <h2 id="titulo-fila">Fila de espera</h2>
                    <small class="contador"><strong><?= count($datos['fila']) ?></strong> en espera</small>
                </header>
                <div class="fila<?= $datos['fila'] === [] ? ' fila-vacia' : '' ?>"
                     tabindex="0" role="region" aria-label="Turnos en espera">
                    <?php if ($datos['fila'] === []) : ?>
                        <p class="vacio">No hay turnos disponibles</p>
                    <?php endif; ?>
                    <?php foreach ($datos['fila'] as $indice => $turno) : ?>
                        <article class="boleto<?= $indice === 0 ? ' siguiente' : '' ?>">
                            <div class="boleto-datos"<?= $indice === 0 ? ' draggable="true"' : '' ?>>
                                <?php renderizarFigura($indice === 0 ? 'siguiente' : 'espera', 'fila-' . $indice); ?>
                                <div>
                                    <p class="rotulo"><?= $indice === 0 ? 'Siguiente' : 'En espera' ?></p>
                                    <strong class="folio"><?= escapar($turno->id) ?></strong>
                                    <time datetime="<?= escapar($turno->fechaHoraRegistro->format(DATE_ATOM)) ?>">
                                        <?= escapar($turno->fechaHoraRegistro->format('d/m/Y H:i:s')) ?>
                                    </time>
                                </div>
                            </div>
                            <form method="post" action="./" data-cancelar-turno="<?= escapar($turno->id) ?>">
                                <input type="hidden" name="turno" value="<?= escapar($turno->id) ?>">
                                <input type="hidden" name="confirmada" value="">
                                <button class="boton" name="accion" value="cancelar"
                                        aria-label="Cancelar <?= escapar($turno->id) ?>">Cancelar</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
                <noscript><p class="vacio">Activa JavaScript para confirmar cancelaciones.</p></noscript>
            </section>
            <section class="panel" aria-labelledby="titulo-ventanillas">
                <?php $ocupadas = count(array_filter($datos['ventanillas'], static fn ($v) => $v->turnoActual)); ?>
                <header class="seccion">
                    <h2 id="titulo-ventanillas">Ventanillas</h2>
                    <small class="contador"><strong><?= $ocupadas ?></strong> en atención</small>
                </header>
                <div class="ventanillas">
                    <?php foreach ($datos['ventanillas'] as $indice => $ventanilla) : ?>
                        <?php $actual = $ventanilla->turnoActual; ?>
                        <article class="ventanilla" aria-label="Ventanilla <?= escapar($ventanilla->id) ?>">
                            <header class="seccion ficha">
                                <h3 class="folio"><?= escapar($ventanilla->id) ?></h3>
                                <?php if ($actual === null) : ?>
                                    <span class="estado atendido"><span aria-hidden="true">○</span> Libre</span>
                                <?php else : ?>
                                    <span class="estado atencion"><span aria-hidden="true">●</span> En atención</span>
                                <?php endif; ?>
                            </header>
                            <div class="escenario<?= $actual === null ? '' : ' ocupado' ?>">
                                <?php if ($actual === null) : ?>
                                    <span class="marca-libre" aria-hidden="true">—</span>
                                <?php else : ?>
                                    <?php renderizarFigura('atencion', 'ventanilla-' . $indice); ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($actual === null) : ?>
                                <p class="sin-turno">Sin turno asignado</p>
                            <?php else : ?>
                                <p class="folio"><?= escapar($actual->id) ?></p>
                            <?php endif; ?>
                            <form method="post" action="./">
                                <input type="hidden" name="ventanilla" value="<?= escapar($ventanilla->id) ?>">
                                <?php if ($actual === null) : ?>
                                    <button class="boton" name="accion" value="asignar"
                                        <?= $datos['fila'] === [] ? 'disabled' : '' ?>>Asignar siguiente</button>
                                <?php else : ?>
                                    <button class="boton" name="accion" value="finalizar">Finalizar</button>
                                <?php endif; ?>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    <?php endif; ?>
    <footer class="terminal" aria-label="Actividad de turnos">
        <span class="terminal-etiqueta">Actividad</span>
        <?php if ($modelo['exito'] !== null) : ?>
            <span class="solo-lectura" role="status" id="resultado-operacion"
                  data-tono="<?= escapar($tonoAviso) ?>"><?= escapar($modelo['exito']) ?></span>
        <?php endif; ?>
        <div class="terminal-ventana" tabindex="0" aria-label="Mensajes recientes; enfoca para pausar">
            <p class="terminal-pista <?= escapar($tonoAviso) ?>"><?=
                escapar($modelo['exito'] ?? 'Sin actividad reciente')
            ?></p>
        </div>
    </footer>
</main>
<dialog class="dialogo" aria-labelledby="titulo-dialogo" aria-describedby="texto-dialogo">
    <form method="dialog">
        <h2 id="titulo-dialogo">Cancelar turno</h2>
        <p id="texto-dialogo"></p>
        <div class="acciones">
            <button class="boton alterno" value="conservar" autofocus>Conservar turno</button>
            <button class="boton peligro" value="cancelar">Sí, cancelar turno</button>
        </div>
    </form>
</dialog>
</body>
</html>
