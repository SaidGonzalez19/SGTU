# Documentación general del SGTU

El Sistema de Gestión de Turnos Universitarios permite a un operador local registrar turnos, atenderlos en tres ventanillas y consultar su historial. Sigue la [ERS-SGTU-001 v1.0](recursos/ERS_Sistema_Gestion_Turnos_ADA09.pdf). Para arrancarlo, consulta el [README](../README.md).

## Estructura del repositorio

| Ruta desde la raíz | Responsabilidad |
|---|---|
| `README.md` | Pasos para arrancar, detener y probar la aplicación. |
| `Dockerfile`, `compose.yaml` | Entorno PHP 8.4 con Composer; servicio web local, puerto configurable y volumen para los datos. |
| `composer.json`, `composer.lock` | Requisitos de PHP, autocarga, comando de pruebas y versiones fijadas de las dependencias. |
| `phpunit.xml` | Configuración de PHPUnit y de las suites. |
| `.gitignore`, `.github/` | Exclusiones de Git y plantillas del repositorio. |
| `public/` | Punto de entrada HTTP, controlador, vistas, hojas de estilo, JavaScript y recursos visuales. Es la única carpeta expuesta por el servidor. |
| `src/Aplicacion/` | `ServicioTurnos` y `ServicioVentanillas` coordinan las operaciones mediante el contrato `RepositorioTurnos`. |
| `src/Dominio/` | `Turno`, `EstadoTurno` y `Ventanilla` definen las reglas de registro, FIFO, asignación y cambios de estado. No dependen de HTTP ni de SQLite. |
| `src/Infraestructura/` | `servicios.php` construye los servicios; `RepositorioTurnosSQLite.php` lee y escribe los turnos; `esquema.sql` define la base. |
| `tests/` | Pruebas de negocio, integración y requisitos no funcionales. |
| `docs/` | Documentación general, cumplimiento de requisitos y pruebas, estándar y calidad, y proceso y contribuciones. |
| `docs/issues/` | Registros de implementación y verificación de los issues 3, 4 y 6. |
| `docs/recursos/` | PDF de la ERS, las actividades ADA-08/ADA-09 y el estándar PHP. |
| `docs/evidencias/` | Capturas de pruebas y del proceso de colaboración. |

En `tests/FuncionalidadNegocio/` se comprueban las operaciones, sus reglas y la persistencia. `tests/Integracion/` cubre el entorno, el tablero y el flujo HTTP con SQLite. `tests/NoFuncionales/` comprueba desempeño, validación, integridad ante rechazos y recuperación tras reinicio. `tests/Soporte/` reúne el repositorio en memoria y las clases base que preparan servicios, interfaz y bases temporales para las pruebas; no es parte del arranque de producción.

## Flujo de una operación

1. El operador envía un formulario, por ejemplo **Asignar siguiente** con `V01`. El arrastre usa el mismo formulario que el botón. Las páginas de fila e historial se consultan con GET.
2. `public/index.php` carga los servicios y llama a `prepararInterfaz()` en `public/controlador.php`. El controlador valida los campos y llama a `ServicioVentanillas::asignarSiguienteTurno()`.
3. El servicio lee el repositorio. `Ventanilla::asignarSiguiente()` valida la ventanilla y selecciona el pendiente con menor secuencia. El servicio guarda el turno resultante en SQLite antes de confirmar el éxito.
4. La entrada web guarda el aviso en sesión y responde al POST con **303 See Other**. El navegador hace un GET; la interfaz consulta el estado actualizado, muestra el resultado y consume el aviso del servidor. Recargar repite el GET, no la operación.

Un rechazo de reglas se comunica como `422` y un fallo de almacenamiento como `503`; en el flujo de formularios estos códigos pueden aparecer en el GET que presenta el resultado, después del `303`. Los mensajes se muestran en español sin exponer SQL ni trazas internas. Un rechazo no modifica el estado; un error de escritura no recibe confirmación de éxito.

## Contratos de las siete operaciones

Las firmas son de PHP: la interfaz llama a métodos de los servicios, no a siete endpoints independientes. Las consultas y operaciones de escritura pueden fallar si el repositorio no está disponible. En ese caso se informa del error en lugar de mostrar datos vacíos o confirmar un cambio.

| Servicio y método | Entrada | Resultado | Rechazo o caso especial | ERS |
|---|---|---|---|---|
| `ServicioTurnos::registrarTurno(): Turno` | Ninguna. | Turno guardado en espera, con folio, secuencia y fecha/hora nuevos; sin ventanilla. | Solo devuelve éxito tras guardar. | RF-02 |
| `ServicioTurnos::consultarFila(): array` | Ninguna. | Turnos en espera por secuencia ascendente. | Lista vacía si no hay pendientes. | RF-03 |
| `ServicioVentanillas::consultarVentanillas(): array` | Ninguna. | V01, V02 y V03, en ese orden, con `id` y `turnoActual`. | `turnoActual` es `null` en cada ventanilla libre. | RF-01 |
| `ServicioVentanillas::asignarSiguienteTurno(string $ventanillaId): Turno` | ID de ventanilla. | Primer turno pendiente, guardado en atención en la ventanilla elegida. | Ventanilla inválida u ocupada, o fila vacía. | RF-04, RF-05 |
| `ServicioVentanillas::finalizarAtencion(string $ventanillaId): Turno` | ID de ventanilla. | Turno guardado como atendido; libera la ventanilla y conserva su ID en el historial. | Ventanilla inválida o libre. | RF-06, RF-07 |
| `ServicioTurnos::cancelarTurno(string $turnoId): Turno` | Folio del turno. La interfaz exige confirmación antes de llamar al servicio. | Turno guardado como cancelado; sale de la fila y queda en el historial. | Folio vacío, con formato inválido, inexistente o de un turno que no está en espera. | RF-08, RF-09, RNF-U04 |
| `ServicioTurnos::consultarHistorial(): array` | Ninguna. | Todos los turnos por secuencia, con folio, fecha/hora, estado y ventanilla cuando corresponda. | Lista vacía si no hay registros. | RF-10 |

## Datos y estados

Cada `Turno` contiene `id`, `secuencia`, `fechaHoraRegistro` (`DateTimeImmutable`), `estado` (`EstadoTurno`) y `ventanillaAsignada` (`string` o `null`). El folio se genera con la secuencia: `T01`, `T02`, …, `T100`. El registro toma la mayor secuencia de todo el historial y suma uno. **FIFO se decide por la secuencia numérica**, no por el texto del folio ni por la hora.

- **Registro → En espera:** sin ventanilla.
- **En espera → En atención:** asignación a una ventanilla libre (V01, V02 o V03). Cada ventanilla admite una sola atención simultánea.
- **En atención → Atendido:** libera la ventanilla y conserva su ID en el turno.
- **En espera → Cancelado:** retira el turno de la fila. Atendido y Cancelado son estados finales; ambos quedan en el historial.

## Persistencia y decisiones técnicas

- En cada petición, `src/Infraestructura/servicios.php` entrega ambos servicios conectados a la misma instancia de `RepositorioTurnosSQLite`. Los servicios dependen del contrato `RepositorioTurnos`, no de PDO directamente.
- En Docker, `SGTU_DB_PATH` apunta a `/datos/sgtu.sqlite`, dentro del volumen `datos`. Sin Docker y sin esa variable, se usa `datos/sgtu.sqlite` desde la raíz, fuera de `public/`. Para cambiarlo, indica una ruta de archivo con permisos de escritura. La base se crea si no existe; un archivo existente inválido no se sustituye.
- SQLite guarda los turnos entre peticiones y reinicios. La sesión solo conserva el aviso HTTP para el GET de destino; no almacena turnos ni sustituye el repositorio.

## Referencias

- [ERS-SGTU-001](recursos/ERS_Sistema_Gestion_Turnos_ADA09.pdf): requisitos y reglas.
- [Pruebas y matriz de trazabilidad](cumplimiento_requisitos_pruebas.md): casos, resultados y evidencias.
- [Estándar PHP y revisión de calidad](estandar_calidad.md): PSR-12, hallazgos y propuestas de mejora.
- [Proceso y contribuciones](proceso_contribuciones.md): reparto, colaboración, integraciones y uso de IA.
