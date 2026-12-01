# Evidencia del issue #3 · Ventanillas y atención

| ERS | Cómo se verifica en `tests/Unitarios/ServicioVentanillasTest.php` |
|---|---|
| RF-01, RN-03 | La consulta devuelve V01, V02 y V03 en ese orden. Un turno atendido queda en el historial y su ventanilla aparece libre. |
| RF-04, RN-05, RN-06, CV-01 | Se asigna el pendiente de menor secuencia desde V02 o V03 y después desde V01. La asignación deja el turno En atención. Una prueba directa compara T99 con T100 y descarta un turno cancelado con menor secuencia. |
| RF-05, RN-04, RN-10, CV-02, CV-03 | Se rechazan una ventanilla ocupada, una cuarta atención y una fila sin pendientes. Se compara la lista de turnos antes y después de cada rechazo. |
| RF-06, RF-07, RN-08, CV-04 | Finalizar libera solo la ventanilla elegida, conserva su ID en el turno Atendido y permite una nueva asignación. Finalizar una ventanilla libre se rechaza. |
| RNF-S01, RNF-S04, RNF-R02 | Se prueban llamadas directas al dominio, identificadores inválidos y la preservación del estado ante un rechazo. |
| RD-02, RF-12 | Una prueba de aplicación simula un fallo de guardado y comprueba que el servicio propaga la excepción. La verificación del archivo SQLite y el mensaje en pantalla se realiza en la integración del equipo. |

## Ejecutar las pruebas

Con el entorno del README iniciado y las dependencias instaladas:

```sh
docker compose exec app composer test
docker compose exec app composer test -- --filter ServicioVentanillasTest
```

En Docker Compose se instalaron las dependencias de `composer.lock` con `docker compose exec app composer install` y se ejecutó la suite completa con `docker compose exec app composer test`. PHPUnit 12.5.45 usó PHP 8.4.28 y la configuración `/app/phpunit.xml`.

```text
Time: 00:00.316, Memory: 14.00 MB

OK (19 tests, 97 assertions)
```

| Ejecución | Resultado |
|---|---|
| Suite completa en Docker Compose | 19 pruebas, 97 aserciones |
| Solo el issue #3 en PHP local | 18 pruebas, 96 aserciones |

## Integrar el cambio

`Ventanilla` obtiene la ocupación de los turnos En atención. Cada transición devuelve una copia del turno con su nuevo estado. `ServicioVentanillas` guarda esa copia antes de devolverla. Esto deja una sola fuente de datos para la fila, la ocupación y el historial.

El primer commit aporta `Turno`, `EstadoTurno`, `RepositorioTurnos` y el repositorio en memoria porque el ZIP de base todavía no los incluye. Si Fabio y Said ya integraron sus versiones, se deben conservar sus archivos compartidos y verificar que los nombres, las propiedades y las firmas coincidan con `acuerdos.md`.

## Registro de uso de IA

| Tarea | Aporte utilizado | Verificación |
|---|---|---|
| Implementar y probar el issue #3 | Codex revisó la ERS y los contratos, implementó las reglas de ventanillas y preparó pruebas y la matriz anterior. | Revisión del diff, análisis de sintaxis PHP y ejecución de PHPUnit 12.5.45 con PHP 8.4.28. La suite completa también pasó en Docker Compose con 19 pruebas y 97 aserciones. |
