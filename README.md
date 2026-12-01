# Sistema de Gestión de Turnos Universitarios

Proyecto ADA-09 del Equipo 2. La referencia funcional es ERS-SGTU-001 v1.0. La interfaz permite gestionar turnos y ventanillas con persistencia local en SQLite.

## Preparar, ejecutar y probar

Desde la raíz del repositorio, con Docker Desktop iniciado y Compose disponible:

```sh
docker compose up -d --build
docker compose exec app composer install
docker compose exec app composer test
```

Abrir http://localhost:8080. Si el puerto está ocupado, definir SGTU_PORT antes de iniciar. La primera preparación requiere conexión para descargar las imágenes y dependencias. El contenedor incluye PHP 8.4, PDO SQLite y Composer. Se versiona composer.lock para instalar las mismas dependencias. Para detener el entorno, ejecutar `docker compose down`. El volumen datos conserva el directorio /datos al recrear el contenedor. La aplicación usa /datos/sgtu.sqlite, configurado mediante SGTU_DB_PATH en Compose. No usar `docker compose down -v` si se desea conservar los turnos: esa opción elimina el volumen.

`src/Infraestructura/servicios.php` construye los servicios de turnos y ventanillas con el mismo repositorio SQLite. La base se crea en la primera petición si no existe; un archivo existente inválido se preserva y se muestra un error. Las sesiones guardan únicamente avisos de operaciones; los turnos se guardan en SQLite. No es necesario reconstruir la imagen por cambios de código, porque el repositorio está montado en el contenedor.

### Ejecutar sin Docker

Con PHP 8.4, PDO SQLite y Composer instalados, desde la raíz del repositorio:

```sh
composer install
composer test
php -S 127.0.0.1:8080 -t public
```

Sin SGTU_DB_PATH se usa `datos/sgtu.sqlite` dentro del repositorio, fuera de `public/`. El directorio se crea si falta y debe permitir escritura. También se puede configurar SGTU_DB_PATH con una ruta absoluta a otro archivo; no se acepta una ruta vacía ni `:memory:` para la aplicación. La base local es independiente del volumen de Docker. Los archivos SQLite se excluyen de Git.

### Ejecutar todas las pruebas

Desde la raíz del repositorio, después de preparar las dependencias:

```sh
docker compose exec app composer test
```

Resultado final esperado en la versión actual:

```text
OK (93 tests, 612 assertions)
```

La salida incluye cuatro líneas `[RNF-P01]` con los tiempos de registro, consulta de fila, asignación y finalización con hasta 200 turnos. Cada operación debe tardar como máximo 2 segundos; los tiempos concretos varían según el equipo. Las bases de prueba son temporales e independientes de los datos del operador.

La suite se organiza en `tests/FuncionalidadNegocio/`, `tests/NoFuncionales/` y `tests/Integracion/`; `tests/Soporte/` contiene el repositorio en memoria y la preparación compartida. Para seleccionar un requisito:

```sh
docker compose exec app composer test -- --group RF-04 --testdox
docker compose exec app composer test -- --group RN-10 --testdox
docker compose exec app composer test -- --group RNF-P01
```

Consultar [Pruebas y matriz de trazabilidad](docs/pruebas.md) para localizar RF-01–RF-12, RN-01–RN-10, RNF y CV-01–CV-10, ver los resultados de referencia y seguir las instrucciones de capturas. Las comprobaciones de HTML y servidor se complementan con la revisión manual de la interfaz y los RNF indicados allí.

### Pruebas HTTP con SQLite

La suite de `composer test` incluye `FlujoHttpTest`: inicia un servidor con el mismo PHP que ejecuta PHPUnit y comprueba POST → 303 → GET y la recarga sin duplicar turnos. Usa una copia temporal de la entrada web, el constructor real de servicios, una base SQLite independiente y sesiones aisladas. Comprueba el recorrido completo, rechazos, fallo de escritura, archivo corrupto y recuperación tras detener y volver a iniciar el servidor PHP. Al terminar detiene el servidor y elimina los archivos temporales; nunca usa la base del operador. No necesita Python ni Node.

```sh
docker compose exec app composer test -- --filter FlujoHttpTest
```

Esta prueba requiere las funciones estándar de PHP para procesos y conexiones HTTP locales, disponibles en el contenedor acordado. No ejecuta JavaScript ni sustituye la revisión de controles en un navegador o la demostración de reinicio del contenedor.

## Estructura y acuerdos de implementación propuestos

| Directorio | Responsabilidad |
|---|---|
| public/ | Entrada web, controles en español y presentación del resultado |
| src/Aplicacion/ | Coordinar cada operación, el dominio y el guardado |
| src/Dominio/ | Turnos, secuencia FIFO, asignaciones y transiciones comprobables sin interfaz ni SQLite |
| src/Infraestructura/ | Acceso a SQLite, transacciones y recuperación |
| tests/ | Pruebas unitarias del dominio y de integración con almacenamiento |

El código PHP y sus pruebas siguen PSR-12. Usaremos nombres del dominio en español.

### Contratos de operaciones propuestos

La interfaz invoca estas operaciones de la capa de aplicación. En la tabla, un turno contiene `id`, `secuencia`, `fechaHoraRegistro`, `estado` y `ventanillaAsignada`. Este último campo vale `null` si el turno nunca se asignó. Los estados son En espera, En atención, Atendido y Cancelado.

| Operación | Entrada | Salida si tiene éxito | Rechazo o condición | ERS | Backend y PHPUnit |
|---|---|---|---|---|---|
| `registrarTurno()` | Ninguna | Turno nuevo en espera, con ID y secuencia únicos, fecha/hora de registro y ventanilla sin asignar. | Se confirma después de guardar. | RF-02 | Fabio |
| `consultarFila()` | Ninguna | Lista de turnos en espera ordenados por secuencia ascendente. | Devuelve una lista vacía si no hay pendientes. | RF-03 | Fabio |
| `consultarVentanillas()` | Ninguna | Lista de V01, V02 y V03 con `id` y `turnoActual`. Una ventanilla libre tiene `turnoActual` igual a `null`. | La ocupación se obtiene de los turnos en atención. | RF-01 | Ramón |
| `asignarSiguienteTurno(ventanillaId)` | ID de ventanilla como cadena | Turno pendiente de menor secuencia, ahora en atención en la ventanilla solicitada. | Ventanilla inválida u ocupada, o fila vacía. | RF-04, RF-05 | Ramón |
| `finalizarAtencion(ventanillaId)` | ID de ventanilla como cadena | Turno actual actualizado a atendido. La ventanilla queda libre y el turno conserva su ventanilla en el historial. | Ventanilla inválida o libre. | RF-06, RF-07 | Ramón |
| `cancelarTurno(turnoId)` | ID de turno como cadena | Turno pendiente actualizado a cancelado. Sale de la fila y queda en el historial. | La interfaz pide confirmación antes de invocar. Se rechaza un ID inválido, inexistente o de un turno que ya no está en espera. | RF-08, RF-09, RNF-U04 | Fabio |
| `consultarHistorial()` | Ninguna | Lista de todos los turnos, con ID, fecha/hora, estado y ventanilla cuando exista. | Devuelve una lista vacía si aún no hay turnos. | RF-10 | Fabio |

La aplicación procesa una operación a la vez. El dominio valida las reglas incluso cuando se invoca directamente. Una operación rechazada conserva el estado previo y comunica a la interfaz el motivo y el identificador implicado cuando corresponda. La interfaz muestra el resultado en español y confirma los cambios después de guardar. Un fallo de escritura conserva el último estado confirmado y se comunica como error. Si al iniciar los datos son ilegibles o inválidos, se informa el problema y se preserva el almacenamiento existente.

## Colaboración y plan breve

### Reparto propuesto

| Integrante | Responsabilidad | Evidencia prevista |
|---|---|---|
| **Ramón** | Implementar el backend de ventanillas, asignación y finalización, con pruebas unitarias de su bloque. | Asignación FIFO desde distintas ventanillas, límite de tres turnos en atención, finalización y rechazos que preservan los datos. |
| **Fabio** | Implementar el backend de registro, fila, cancelación e historial, con pruebas unitarias de su bloque. | Orden por secuencia cuando los registros comparten hora, cancelación solo de pendientes e historial con los cuatro estados. |
| **Nico** | Implementar la interfaz web de las siete operaciones, incluidos los mensajes en español y la confirmación de cancelación. | Recorrido desde el navegador con actualización coherente de la fila, las ventanillas y el historial. |
| **Said — Director del proyecto** | Coordinar el trabajo del equipo y los entregables. Preparar el entorno, implementar la persistencia SQLite y verificar la integración. | Arranque y PHPUnit desde un clon limpio por otro integrante. Pruebas de reinicio, continuidad de IDs y secuencias, datos inválidos y fallo de escritura. Matriz, evidencias y commit de entrega. |

### Orden de trabajo

1. Validar los contratos y el reparto. Crear en GitHub un issue por tarea con responsable, requisitos, criterios de aceptación y dependencias. Issues reúne la información de las tareas y Projects muestra su estado en `Por hacer`, `En progreso`, `En revisión` y `Hecho`.
2. Crear cada rama desde `main` actualizado. Ramón y Fabio pueden probar sus reglas con datos en memoria mientras Nico construye la interfaz con datos de ejemplo y Said prepara SQLite.
3. Integrar primero el recorrido de registrar un turno y verlo en la fila. Usar ese recorrido como referencia para conectar las demás operaciones.
4. Ejecutar PHPUnit antes de subir cada cambio y enlazar el PR con su issue. Otro integrante revisa el código, los criterios y la evidencia. Si solicita cambios, el autor actualiza el mismo PR y repite las pruebas. Integrar en `main` cuando el PR esté aprobado y sus dependencias estén resueltas.
5. Verificar el sistema completo y preparar la entrega con las aportaciones de los cuatro. Incluir la prueba de desempeño con 200 turnos, la matriz de cumplimiento, la revisión final de calidad y el commit usado en la demostración.

[Proceso y contribuciones del equipo](docs/proceso_contribuciones.md) reúne el seguimiento de los issues, las revisiones, las integraciones y la validación del uso de IA.
