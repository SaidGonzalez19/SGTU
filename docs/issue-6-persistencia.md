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

## Pendiente en los siguientes bloques

- Crear `src/Infraestructura/servicios.php` para conectar ambos servicios al mismo repositorio según `SGTU_DB_PATH` e integrar la interfaz.
- Verificar el recorrido HTTP y de navegador, reinicio del contenedor y mensajes de error con SQLite.
- Documentar arranque limpio con Docker y PHP local, medir las operaciones con 200 turnos y completar las evidencias y entregables del issue.

Reabrir conexiones en PHPUnit comprueba recuperación desde disco, pero no sustituye la demostración de reinicio del contenedor ni la revisión en navegador. El issue #6 permanece abierto.
