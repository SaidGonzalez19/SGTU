# Sistema de Gestión de Turnos Universitarios

Proyecto ADA-09 del Equipo 2. La referencia funcional es ERS-SGTU-001 v1.0. Esta versión inicial permite abrir la página local y probar la conexión de PHP con SQLite.

## Preparar, ejecutar y probar

Desde la raíz del repositorio, con Docker Desktop iniciado y Compose disponible:

```sh
docker compose up -d --build
docker compose exec app composer install
docker compose exec app composer test
```

Abrir http://localhost:8080. Si el puerto está ocupado, definir SGTU_PORT antes de iniciar. La primera preparación requiere conexión para descargar las imágenes y dependencias. El contenedor incluye PHP 8.4, PDO SQLite y Composer. Se versiona composer.lock para instalar las mismas dependencias. Para detener el entorno, ejecutar `docker compose down`. El volumen datos conserva el directorio /datos al recrear el contenedor. La ruta prevista para la aplicación es /datos/sgtu.sqlite. Las pruebas deben usar bases independientes.

## Estructura y acuerdos de implementación propuestos

La suite de `composer test` incluye `RegistroHttpTest`: inicia un servidor con el mismo PHP que ejecuta PHPUnit y comprueba POST → 303 → GET y la recarga sin duplicar turnos. Prepara una copia temporal de la entrada web, sesiones aisladas y un repositorio de prueba que conserva el escenario entre peticiones; al terminar detiene el servidor y elimina esos archivos. No necesita Python, Node ni una base SQLite de la aplicación. Esta prueba requiere las funciones estándar de PHP para procesos y conexiones HTTP locales, disponibles en el contenedor acordado. No valida persistencia real ni reinicios de SQLite.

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
