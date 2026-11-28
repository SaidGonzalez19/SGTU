# Issue #4 · Registro, fila FIFO, cancelación e historial

`ServicioTurnos` y `ServicioVentanillas` reciben el mismo `RepositorioTurnos`. El registro suma uno a la secuencia máxima de todo el historial. La fila conserva el orden por secuencia de `listar()` y selecciona los turnos En espera. Una cancelación válida guarda una nueva versión del turno y conserva el registro anterior como objeto inmutable. El historial muestra el estado vigente de cada turno.

| Requisitos y casos | Comprobación en PHPUnit |
|---|---|
| RF-02, RF-03, RN-01, RN-02 | Tres registros generan T01, T02 y T03. T98, T99 y T100, con idéntica fecha y hora y guardados en desorden, se consultan en orden numérico. |
| RF-02, RN-02 | Otra instancia del servicio sobre el mismo repositorio continúa en T100 si el mayor registro guardado es T99, tanto Atendido como Cancelado. |
| RF-08, RN-07, CV-05 | Tras cancelar T01, la fila contiene T02. El servicio de ventanillas asigna T02 y el historial conserva T01 como Cancelado. |
| RF-09, RN-07, CV-06 | Los ID vacíos, malformados, inexistentes y los estados En atención, Atendido o Cancelado producen un rechazo en español. Se comparan la fila, todos los turnos y la ocupación de las tres ventanillas. También se prueba una llamada directa al dominio. |
| RF-10, RN-09, CV-10 | El historial devuelve los cuatro estados con ID, secuencia, fecha/hora y ventanilla. El turno Atendido conserva su ventanilla. Las consultas vacías devuelven `[]`. |
| Fallo de escritura | Se simula un error al guardar un registro y una cancelación. El servicio propaga la excepción. El último turno confirmado permanece En espera. |

## Verificación con PHP CLI

Ejecución con las dependencias de `composer.lock`, PHP 8.4.28 y PHPUnit 12.5.45.

| Ejecución | Resultado |
|---|---|
| `composer test` | 40 pruebas, 220 aserciones |
| `composer test -- --filter 'RegistroYFilaTest\|CancelacionEHistorialTest'` | 21 pruebas, 123 aserciones |
| `composer test -- --filter EntornoTest` | 1 prueba, 1 aserción |

Se comprobó PSR-12 con PHP_CodeSniffer en los cinco archivos PHP del cambio. La ejecución terminó sin errores ni advertencias.

## Registro de comprobación de Docker Desktop

- **Issue vinculado:** #4.
- **Tiempo de preparación del entorno:** 2.02 minutos (`docker compose up -d --build` y `docker compose exec app composer install`).
- **Uso de IA:** Codex apoyó en la implementación de las cuatro operaciones, la preparación de las pruebas y la verificación con PHP CLI.
- [x] **Entrada válida.** Se comprobaron el registro, el orden FIFO, la cancelación de un turno pendiente y la consulta del historial.
- [x] **Entrada inválida.** Se comprobaron los rechazos por ID o estado y que la fila, el historial y las ventanillas conservaran sus datos.
- **Evidencia:**

  ```text
  docker compose exec app composer test
  PHPUnit 12.5.45 by Sebastian Bergmann and contributors.

  Runtime:       PHP 8.4.28
  Configuration: /app/phpunit.xml

  ........................................ 40 / 40 (100%)

  Time: 00:00.046, Memory: 16.00 MB

  OK (40 tests, 220 assertions)
  ```
