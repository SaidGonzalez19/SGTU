# Issue #6 · Persistencia e integración

## Bloque 1: repositorio SQLite

`src/Infraestructura/RepositorioTurnosSQLite.php` implementa el contrato existente `listar()` / `guardar(Turno)`. Recibe la ruta del archivo por constructor y utiliza PDO SQLite, sin dependencias nuevas. El esquema está en `src/Infraestructura/esquema.sql`.

- Una ruta inexistente crea una base con esquema versión 1. El directorio padre debe existir y permitir escritura.
- Un archivo existente no se reinicializa: se comprueban versión, integridad SQLite y coherencia de los turnos. También se rechaza un archivo existente vacío. No se intenta reparar ni borrar datos automáticamente.
- Los IDs y secuencias son únicos; las consultas se ordenan por secuencia numérica. Los servicios conservan la responsabilidad de FIFO y transiciones.
- Las actualizaciones conservan secuencia y fecha originales. Se guardan microsegundos y desplazamiento horario; no se conserva el nombre regional de la zona horaria.
- Cada guardado usa una transacción. Un índice único impide dos turnos En atención en la misma ventanilla. Los fallos se propagan como `RuntimeException` con un mensaje apto para el operador, sin mostrar SQL ni rutas internas.
- Se conserva todo el historial para que `ServicioTurnos` pueda continuar la numeración después de reabrir la base.

El alcance sigue siendo una instancia local y una operación a la vez. Este bloque no añade soporte para varios operadores concurrentes.

## Pruebas del bloque

```sh
docker compose exec app composer test -- --filter RepositorioTurnosSQLiteTest
```

Las pruebas crean archivos independientes en el directorio temporal y los eliminan al terminar. Verifican los cuatro estados tras cerrar y reabrir conexiones, ocupación de ventanillas, continuidad de IDs, fechas, orden numérico, conservación del archivo corrupto y recuperación tras fallos reales de escritura provocados con triggers SQLite. Una prueba fuerza un cambio parcial antes del error para comprobar el rollback.

## Bloque 2: conexión con la interfaz

`src/Infraestructura/servicios.php` entrega las claves `turnos` y `ventanillas` que espera la interfaz de Nico. Ambos servicios comparten una instancia de `RepositorioTurnosSQLite`. Respeta `SGTU_DB_PATH`; sin esa variable usa `datos/sgtu.sqlite` en la raíz del proyecto. Prepara el directorio si falta y rechaza una configuración vacía o en memoria. No se cambiaron los contratos del backend ni las operaciones de la interfaz.

`RegistroHttpTest` ahora usa este constructor real y una base SQLite temporal. Se eliminó `tests/Soporte/serviciosHttp.php`, que serializaba el repositorio en memoria exclusivamente para las pruebas HTTP anteriores. El repositorio en memoria sigue siendo útil para las pruebas unitarias y de presentación.

Las pruebas HTTP comprueban:

- Registro, fila, asignación, finalización, cancelación e historial mediante peticiones a `public/index.php`.
- Redirección 303 y recarga sin repetir operaciones.
- Cinco rechazos representativos sin modificar el historial y cancelación sin confirmación sin cambios.
- Conservación de los cuatro estados y ventanillas tras reiniciar el proceso servidor PHP, con continuidad de IDs y sin depender de la cookie anterior.
- Error de escritura real de SQLite sin éxito falso, y base corrupta sin sobrescritura ni exposición de rutas.

## Pendiente en los siguientes bloques

- Verificar controles y confirmación en navegador con SQLite y demostrar el reinicio del contenedor.
- Verificar una instalación limpia con Docker y PHP local siguiendo el README.
- Medir las operaciones con 200 turnos y completar las evidencias y entregables del issue.

Reabrir conexiones en PHPUnit comprueba recuperación desde disco, pero no sustituye la demostración de reinicio del contenedor ni la revisión en navegador. El issue #6 permanece abierto.
