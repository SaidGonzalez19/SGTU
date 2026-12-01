# Pruebas del Sistema de Gestión de Turnos Universitarios

## Alcance y referencia

Este documento reúne el código de pruebas, la matriz de trazabilidad, las instrucciones de ejecución, los resultados de referencia y las evidencias del entregable **Pruebas** de ADA-09. Se basa en [ERS-SGTU-001 v1.0](recursos/ERS_Sistema_Gestion_Turnos_ADA09.pdf), secciones 4–7 y casos CV-01 a CV-10 de la sección 9. Incluye RF-12 y RN-10, aunque no figuran en la tabla resumida de la sección 10.

## Código y organización

| Paquete | Archivos de prueba y propósito | Casos ejecutados |
|---|---|---:|
| [FuncionalidadNegocio](../tests/FuncionalidadNegocio/) | `RegistroYFilaTest`, `VentanillasYAsignacionTest`, `FinalizacionTest`, `CancelacionTest`, `HistorialTest`, `PersistenciaSQLiteTest`, `RetroalimentacionTest` | 47 |
| [NoFuncionales](../tests/NoFuncionales/) | `ValidacionEntradasTest`, `IntegridadAnteRechazosTest`, `RecuperacionTrasReinicioTest`, `DesempenoTest` | 34 |
| [Integracion](../tests/Integracion/) | `TableroTest`, `FlujoHttpTest`, `EntornoTest` | 12 |
| [Soporte](../tests/Soporte/) | Repositorio en memoria y clases `CasoConTurnos`, `CasoConSQLite`, `CasoConInterfaz` para preparar y limpiar las pruebas | Sin casos propios |
| **Total** | **14 archivos `Test.php`** | **93** |

Los proveedores de datos ejecutan varias variantes de un mismo método; por eso el número de casos supera al de métodos. Las carpetas indican el propósito principal. Una prueba puede comprobar varios requisitos.

Las pruebas de dominio y servicios usan el repositorio en memoria para comprobar reglas sin almacenamiento real. Las de persistencia usan archivos SQLite temporales independientes de `datos/sgtu.sqlite` y `/datos/sgtu.sqlite`. `tearDown()` elimina esos archivos. Las pruebas HTTP crean una entrada web temporal, sesiones aisladas y un servidor PHP en un puerto local disponible; lo detienen y eliminan sus archivos al finalizar. No usan el puerto 8080 de la aplicación ni los turnos del operador.

## Preparación y ejecución

Desde la raíz del repositorio, con Docker Desktop iniciado:

```sh
docker compose up -d --build
docker compose exec app composer install
```

Una vez preparado, ejecutar toda la suite:

```sh
docker compose exec app composer test
```

Resultado final esperado en esta versión:

```text
OK (93 tests, 612 assertions)
```

También aparecen cuatro líneas `[RNF-P01]` con las duraciones de rendimiento. Los tiempos totales y el consumo de memoria varían. El resultado debe ser `OK`, sin errores, fallos ni advertencias de PHPUnit. En pruebas de rechazo o corrupción de SQLite, el error de la operación es el resultado esperado: el test pasa cuando comprueba su tratamiento y la conservación de los datos.

Para ver los escenarios ejecutados, añadir `--testdox`. Para seleccionar un requisito o caso, usar su grupo:

```sh
docker compose exec app composer test -- --group RF-04 --testdox
docker compose exec app composer test -- --group RN-10 --testdox
docker compose exec app composer test -- --group CV-09 --testdox
docker compose exec app composer test -- --group RNF-P01
```

Para ejecutar un archivo o varios nombres de clase:

```sh
docker compose exec app composer test -- --filter RegistroYFilaTest --testdox
docker compose exec app composer test -- --filter 'FinalizacionTest|CancelacionTest' --testdox
```

Las comillas mantienen el carácter `|` dentro del filtro. También se puede filtrar por el nombre exacto de un método de las matrices. Para listar los grupos disponibles:

```sh
docker compose exec app composer test -- --list-groups
```

Sin Docker, después de instalar PHP 8.4, PDO SQLite y Composer, ejecutar `composer install` y los mismos comandos quitando `docker compose exec app`. Las pruebas HTTP requieren funciones de creación de procesos y conexiones locales. Ver [README](../README.md) para el arranque de la aplicación.

## Matriz de funcionalidades y reglas de negocio

Todas las filas siguientes tienen **verificación automatizada satisfactoria en la ejecución de referencia**. La columna de prueba enlaza un método representativo. `--group <ID>` ejecuta todas las pruebas etiquetadas con ese requisito, incluidas las complementarias en otros archivos.

| Requisito / grupo | Comportamiento comprobado | Componente | Archivo y método representativo | Capturas |
|---|---|---|---|---|
| `RF-01` | Consultar V01–V03 y su ocupación | Ventanilla; ServicioVentanillas | [`VentanillasYAsignacionTest::testSoloLosTurnosEnAtencionOcupanUnaVentanilla`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L28) | E03 |
| `RF-02` | ID y secuencia únicos, fecha/hora, estado inicial y alta al final | Turno; ServicioTurnos | [`RegistroYFilaTest::testRegistraTresTurnosAlFinalDeLaFila`](../tests/FuncionalidadNegocio/RegistroYFilaTest.php#L21) | E02 |
| `RF-03` | Consultar solo pendientes en orden numérico FIFO | Turno; ServicioTurnos | [`RegistroYFilaTest::testLaFilaUsaLaSecuenciaNumericaCuandoCoincideLaFechaYHora`](../tests/FuncionalidadNegocio/RegistroYFilaTest.php#L49) | E02 |
| `RF-04` | Asignar el menor pendiente e iniciar atención en la ventanilla elegida | Ventanilla; ServicioVentanillas | [`VentanillasYAsignacionTest::testAsignaPorOrdenDeLlegadaDesdeDistintasVentanillas`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L48) | E03 |
| `RF-05` | Rechazar ventanilla ocupada o fila vacía conservando los datos | Ventanilla; ServicioVentanillas | [`VentanillasYAsignacionTest::testRechazaAsignarConFilaVaciaAunqueHayaHistorial`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L114) | E03, E07 |
| `RF-06` | Finalizar la atención vigente y liberar solo su ventanilla | Ventanilla; ServicioVentanillas | [`FinalizacionTest::testFinalizaSoloLaAtencionElegidaYPermiteReutilizarLaVentanilla`](../tests/FuncionalidadNegocio/FinalizacionTest.php#L19) | E04 |
| `RF-07` | Rechazar finalización desde ventanilla libre sin alterar otros turnos | Ventanilla; ServicioVentanillas | [`FinalizacionTest::testRechazaFinalizarEnVentanillaLibreAunqueOtraEsteOcupada`](../tests/FuncionalidadNegocio/FinalizacionTest.php#L51) | E04 |
| `RF-08` | Cancelar únicamente pendientes; retirarlos de fila y conservar historial | Turno; ServicioTurnos | [`CancelacionTest::testCancelarElTurnoIntermedioConservaElOrdenDeLosPendientes`](../tests/FuncionalidadNegocio/CancelacionTest.php#L61) | E04 |
| `RF-09` | Rechazar ID inexistente o turno no pendiente | Turno; ServicioTurnos | [`IntegridadAnteRechazosTest::testElRechazoConservaLaFilaElHistorialYLaVentanilla`](../tests/NoFuncionales/IntegridadAnteRechazosTest.php#L26) | E04 |
| `RF-10` | Consultar ID, fecha/hora, estado y ventanilla de todos los turnos | ServicioTurnos; controlador y vistas | [`HistorialTest::testElHistorialIncluyeLosCuatroEstadosPorSecuenciaConFechaYVentanilla`](../tests/FuncionalidadNegocio/HistorialTest.php#L23) | E04 |
| `RF-11` | Recuperar estados, secuencias y asignaciones tras reabrir SQLite | RepositorioTurnosSQLite; servicios | [`RecuperacionTrasReinicioTest::testRecuperaCuatroEstadosYContinuaLaSecuenciaAlReabrir`](../tests/NoFuncionales/RecuperacionTrasReinicioTest.php#L21) | E05, E08 |
| `RF-12` | Confirmar operaciones correctas y explicar rechazos sin éxito ante fallo de guardado | Servicios; controlador; entrada HTTP | [`RetroalimentacionTest::testCincoRechazosExplicanLaCausaYElIdentificador`](../tests/FuncionalidadNegocio/RetroalimentacionTest.php#L131) | E07, E08 |
| `RN-01` | Una única cola FIFO sin prioridades | Turno; Ventanilla | [`VentanillasYAsignacionTest::testAsignaPorOrdenDeLlegadaDesdeDistintasVentanillas`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L48) | E02, E03 |
| `RN-02` | Secuencia creciente, independiente de orden alfabético y precisión del reloj | Turno; repositorios | [`RegistroYFilaTest::testLaFilaUsaLaSecuenciaNumericaCuandoCoincideLaFechaYHora`](../tests/FuncionalidadNegocio/RegistroYFilaTest.php#L49) | E02, E05 |
| `RN-03` | Solo existen V01, V02 y V03 predefinidas | Ventanilla | [`VentanillasYAsignacionTest::testConsultaLasTresVentanillasLibresAlInicio`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L18) | E03, E06 |
| `RN-04` | Una sola atención por ventanilla | Ventanilla; restricción SQLite | [`VentanillasYAsignacionTest::testAdmiteTresAtencionesYRechazaUnaCuarta`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L88) | E03, E05 |
| `RN-05` | Un turno no ocupa dos ventanillas | Ventanilla; ServicioVentanillas | [`VentanillasYAsignacionTest::testUnTurnoAsignadoNoPuedeOcuparOtraVentanilla`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L166) | E03 |
| `RN-06` | Asignación e inicio de atención en una operación | Ventanilla | [`VentanillasYAsignacionTest::testAsignaPorOrdenDeLlegadaDesdeDistintasVentanillas`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L48) | E03 |
| `RN-07` | Cancelar solo En espera; rechazar En atención, Atendido y Cancelado | Turno | [`IntegridadAnteRechazosTest::testElRechazoConservaLaFilaElHistorialYLaVentanilla`](../tests/NoFuncionales/IntegridadAnteRechazosTest.php#L26) | E04, E06 |
| `RN-08` | Solo En atención puede finalizarse como Atendido | Ventanilla | [`FinalizacionTest::testDominioRechazaFinalizarUnTurnoAtendido`](../tests/FuncionalidadNegocio/FinalizacionTest.php#L63) | E04 |
| `RN-09` | Atendidos y cancelados permanecen en historial y no vuelven a fila | Turno; ServicioTurnos | [`HistorialTest::testElHistorialIncluyeLosCuatroEstadosPorSecuenciaConFechaYVentanilla`](../tests/FuncionalidadNegocio/HistorialTest.php#L23) | E04, E05 |
| `RN-10` | Asignar sin pendientes no modifica datos | Ventanilla; ServicioVentanillas | [`VentanillasYAsignacionTest::testRechazaAsignarConFilaVaciaAunqueHayaHistorial`](../tests/FuncionalidadNegocio/VentanillasYAsignacionTest.php#L114) | E03, E08 |

RF-12 se comprueba también mediante las confirmaciones de registro, asignación, finalización y cancelación en `TableroTest` y `FlujoHttpTest`, y los fallos de escritura de `PersistenciaSQLiteTest` y `RetroalimentacionTest`. RN-04 se refuerza intentando guardar dos atenciones en la misma ventanilla directamente en SQLite. RN-09 se comprueba además al continuar la secuencia después de turnos terminales.

## Matriz de requisitos no funcionales

La matriz distingue las comprobaciones automatizadas de los aspectos que no evalúa PHPUnit. El alcance parcial de una prueba no se presenta como verificación completa del requisito.

| Requisito | Verificación y código / grupo | Alcance de la evidencia | Evidencia |
|---|---|---|---|
| RNF-U01 | Recorrido de operaciones mediante `FlujoHttpTest` | Parcial: solicitudes HTTP; no evalúa la operabilidad humana | E08 |
| RNF-U02 | `RetroalimentacionTest::testCincoRechazosExplicanLaCausaYElIdentificador`, grupo `RNF-U02` | Cinco errores con causa e identificador, sin aviso de éxito | E07, E08 |
| RNF-U03 | `TableroTest::testHistorialMuestraLosCuatroEstadosYLaVentanillaAsignada`, grupo `RNF-U03` | Parcial: texto de los cuatro estados en HTML; no evalúa su distinción visual | Código de `TableroTest` |
| RNF-U04 | `TableroTest::testSoloCancelaUnTurnoPendienteConConfirmacion` y rechazos HTTP, grupo `RNF-U04` | Parcial: servidor exige confirmación y conserva datos al omitirla; no ejecuta el diálogo JavaScript | E08 y código de `TableroTest` |
| RNF-S01 | Validaciones directas de dominio en `ValidacionEntradasTest`, `FinalizacionTest`, `CancelacionTest` y `VentanillasYAsignacionTest`; grupo `RNF-S01` | Reglas aplicadas sin controles de UI | E03, E04, E06 |
| RNF-S02 | Ausencia de secretos en código y documentación | Fuera del alcance de esta suite; corresponde a inspección del repositorio | Sin evidencia PHPUnit |
| RNF-S03 | Configuración local y funcionamiento sin internet | La suite no evalúa la configuración de red ni la ejecución desconectada del producto | Sin evidencia PHPUnit |
| RNF-S04 | `ValidacionEntradasTest` y cancelaciones inválidas; grupo `RNF-S04` | IDs vacíos, malformados, inexistentes y tipos incorrectos; escape HTML | E04, E06 |
| RNF-M01 | Pruebas de dominio y servicios con repositorio en memoria | Parcial: demuestra ejecución aislada de reglas sin interfaz ni SQLite | E02–E04, E06 |
| RNF-M02 | [Estándar PHP / PSR-12](recursos/Estandar_PHP.pdf) y legibilidad | Fuera del alcance de PHPUnit; corresponde a revisión técnica y control de estilo | Sin evidencia PHPUnit |
| RNF-M03 | Suite PHPUnit e instrucciones de este documento | Escenarios automatizados de FIFO, estados, asignación, cancelación, finalización y rechazos | E01–E08 |
| RNF-M04 | [README](../README.md) y este documento | Instrucciones de preparación, ejecución y pruebas; la suite no evalúa una instalación limpia | Documentación del repositorio |
| RNF-M05 | Revisión final de diseño y legibilidad | Fuera del alcance de esta suite; corresponde a revisión técnica del equipo | Sin evidencia PHPUnit |
| RNF-R01 | `RecuperacionTrasReinicioTest` y reinicio del servidor en `FlujoHttpTest`; grupo `RNF-R01` | Recuperación de los cuatro estados, atención vigente e IDs | E05, E08 |
| RNF-R02 | `IntegridadAnteRechazosTest`, rechazos de ventanillas y persistencia; grupo `RNF-R02` | Datos, fila y ocupación inalterados ante operaciones inválidas | E03–E05, E07–E08 |
| RNF-P01 | Cuatro métodos de `DesempenoTest`; grupo `RNF-P01` | Servicios con SQLite temporal; cada operación ≤ 2 s; excluye HTTP y renderizado | E09 |

### Datos persistidos: comprobaciones complementarias

| Requisito | Prueba / alcance | Evidencia |
|---|---|---|
| RD-01 | Archivos SQLite locales y reinicio en pruebas; no evalúa la ejecución desconectada del producto | E05, E08 |
| RD-02 | Grupos `RD-02` y `CV-09`: fallo controlado de escritura, rollback de cambios parciales y ausencia de éxito | E05, E07, E08 |
| RD-03 | Grupo `RD-03`: estados/fechas/IDs/ventanillas inválidos, archivo corrupto o vacío existente; rechazo sin sobrescritura | E05, E08 |

## Casos de referencia y tipos de entrada

Los escenarios se basan en CV-01–CV-10. Algunos usan más turnos o combinan varios estados para reforzar el mismo resultado esperado.

| Caso | Tipo | Preparación y acción | Resultado que debe comprobar el test | Ubicación principal / captura |
|---|---|---|---|---|
| CV-01 | Normal / FIFO | Tres turnos; asignar desde V02 y V01 | Reciben T01 y T02; T03 sigue pendiente | `VentanillasYAsignacionTest`; E03 |
| CV-02 | Inválido | Asignar desde V02 ocupada | Rechazo con motivo; turno y fila conservados | `VentanillasYAsignacionTest`, `RetroalimentacionTest`; E03, E07 |
| CV-03 | Límite | Tres atenciones y un turno pendiente; intentar una cuarta | No se habilita otra atención ni se consume el pendiente | `VentanillasYAsignacionTest`; E03 |
| CV-04 | Normal / estados | Finalizar en V02 y volver a asignar | Turno Atendido, ventanilla liberada y luego siguiente pendiente | `FinalizacionTest`; E04 |
| CV-05 | Normal / cancelación | Cancelar T02 intermedio en espera y asignar los restantes | T02 Cancelado en historial; se asignan T01 y T03 | `CancelacionTest`; E04 |
| CV-06 | Inválido / estados | Cancelar turno En atención | Se rechaza; conserva turno y ventanilla ocupada | `IntegridadAnteRechazosTest`, `FlujoHttpTest`; E04, E08 |
| CV-07 | Recuperación | Reabrir repositorio o reiniciar servidor con atención y pendientes | Se recuperan datos, asignación vigente y orden | `RecuperacionTrasReinicioTest`, `FlujoHttpTest`; E05, E08 |
| CV-08 | Límite / continuidad | Reabrir después de generar IDs, incluso con todos terminales | No se reutilizan ID ni secuencia | `RecuperacionTrasReinicioTest`; E05 |
| CV-09 | Fallo controlado | Trigger SQLite interrumpe guardado e intenta cambio parcial | Sin confirmación de éxito ni relaciones parcialmente guardadas | `PersistenciaSQLiteTest`, `FlujoHttpTest`; E05, E08 |
| CV-10 | Normal / historial | Mantener Atendido y Cancelado entre los cuatro estados | Ambos siguen consultables con sus datos | `HistorialTest`, `TableroTest`, `FlujoHttpTest`; E04, E08 |

También se comprueban: fila vacía; empate de fecha/hora; salto T99 → T100 sin orden alfabético; ID inválido/inexistente; estados terminales; tipos de entrada incorrectos; datos persistidos incoherentes; y 200 turnos para rendimiento. Para localizar cada escenario por nombre, ejecutar los filtros con `--testdox` o seleccionar su grupo `CV-xx`.

## Resultados de referencia

Resultados verificados antes de este cambio de documentación, sobre el código de la rama que culmina en `11a6bea`:

| Etapa | Resultado |
|---|---|
| Suite antes de reorganizar | 71 pruebas, 499 aserciones |
| Reorganización sin pérdida de escenarios | 71 pruebas, 499 aserciones |
| Identificación de requisitos y 18 casos adicionales | 89 pruebas, 575 aserciones |
| Cuatro pruebas de rendimiento | 93 pruebas, 612 aserciones en la suite completa |
| Solo grupo RNF-P01 | 4 pruebas, 37 aserciones |

Entorno de la ejecución previa: Apple M5, 10 núcleos y 16 GiB RAM; macOS 26.6.2; contenedor Linux aarch64 con PHP 8.4.28, SQLite 3.40.1 y PHPUnit 12.5.45. Docker Engine 29.9.2, con 10 CPU y aproximadamente 7.75 GiB asignados a su VM.

Medición aislada previa de RNF-P01: registro del turno 200 **0.001190 s**, consulta de fila **0.000252 s**, asignación **0.001439 s** y finalización **0.001047 s**. Son observaciones de una ejecución; el límite de aceptación es de 2 segundos por operación.

En registro se preparan 199 turnos y se mide guardar el número 200. Las otras operaciones parten de 200 turnos; la asignación necesaria para preparar la finalización queda fuera de su intervalo. Se utiliza `hrtime(true)`, con lectura/escritura real de SQLite incluida; arranque, preparación y aserciones quedan fuera del tiempo. Después se verifica el resultado y, cuando corresponde, se reabre SQLite para comprobar lo persistido. No constituye una medición del tiempo completo percibido en el navegador.

## Evidencias de ejecución

Las evidencias E01–E09 relacionan los comandos de ejecución con los resultados esperados de los casos normales, inválidos y límite. Los rechazos de negocio y los fallos de escritura controlados se consideran correctos cuando las aserciones comprueban el mensaje, el estado y la conservación de los datos.

### E01 · Suite completa

```sh
docker compose exec app composer test
```

**Resultado esperado:** `OK (93 tests, 612 assertions)`; cuatro líneas de duración RNF-P01.

![E01: Suite completa](evidencias/pruebas/01-suite-completa.png)

### E02 · Registro, fila y FIFO

```sh
docker compose exec app composer test -- --filter RegistroYFilaTest --testdox
```

**Resultado esperado:** 4 pruebas correctas: registro al final, empate de reloj, secuencia numérica y continuidad desde estados terminales.

![E02: Registro, fila y FIFO](evidencias/pruebas/02-registro-fifo.png)

### E03 · Asignación múltiple y límites de ventanillas

```sh
docker compose exec app composer test -- --filter VentanillasYAsignacionTest --testdox
```

**Resultado esperado:** 10 pruebas correctas: tres ventanillas, FIFO, ocupación, cuarta atención rechazada, fila vacía y exclusividad de turno.

![E03: Asignación múltiple y límites de ventanillas](evidencias/pruebas/03-ventanillas-asignacion.png)

### E04 · Estados, finalización, cancelación e historial

```sh
docker compose exec app composer test -- --filter 'FinalizacionTest|CancelacionTest|HistorialTest|IntegridadAnteRechazosTest' --testdox
```

**Resultado esperado:** 19 pruebas correctas: finalizar y reutilizar, conservar terminales, cancelar pendiente y rechazar IDs/estados inválidos sin cambios.

![E04: Estados, finalización, cancelación e historial](evidencias/pruebas/04-estados-cancelacion.png)

### E05 · Persistencia, reinicio y fallos de escritura

```sh
docker compose exec app composer test -- --filter 'PersistenciaSQLiteTest|RecuperacionTrasReinicioTest' --testdox
```

**Resultado esperado:** 16 pruebas correctas: recuperar cuatro estados y asignaciones, continuar IDs, revertir escritura parcial y preservar archivos inválidos.

![E05: Persistencia, reinicio y fallos de escritura](evidencias/pruebas/05-persistencia.png)

### E06 · Validación de entradas y dominio directo

```sh
docker compose exec app composer test -- --filter ValidacionEntradasTest --testdox
```

**Resultado esperado:** 17 pruebas correctas: IDs y tipos inválidos, escape HTML y reglas invocadas directamente en el dominio.

![E06: Validación de entradas y dominio directo](evidencias/pruebas/06-validacion-entradas.png)

### E07 · Mensajes y ausencia de éxito ante fallos

```sh
docker compose exec app composer test -- --filter RetroalimentacionTest --testdox
```

**Resultado esperado:** 11 pruebas correctas: cinco motivos de rechazo con ID y fallos de guardado/consulta sin avisos de éxito.

![E07: Mensajes y ausencia de éxito ante fallos](evidencias/pruebas/07-retroalimentacion.png)

### E08 · Integración HTTP con SQLite

```sh
docker compose exec app composer test -- --filter FlujoHttpTest --testdox
```

**Resultado esperado:** 5 pruebas correctas: POST → 303 → GET, recarga sin duplicados, reinicio real del servidor, rechazos, escritura fallida y archivo corrupto.

![E08: Integración HTTP con SQLite](evidencias/pruebas/08-flujo-http.png)

### E09 · Rendimiento con 200 turnos

```sh
docker compose exec app composer test -- --group RNF-P01
```

**Resultado esperado:** `OK (4 tests, 37 assertions)`; cuatro duraciones `[RNF-P01]`, cada una ≤ 2 s.

![E09: Rendimiento con 200 turnos](evidencias/pruebas/09-rendimiento-200.png)

## Alcance de la verificación

La suite comprueba los comportamientos descritos en las matrices y sus escenarios de entrada. Las pruebas HTTP y HTML no ejecutan JavaScript ni evalúan la experiencia de uso visual. Las mediciones de rendimiento corresponden a servicios con acceso a SQLite. Los resultados no constituyen una certificación de los aspectos que requieren inspección o uso humano.
