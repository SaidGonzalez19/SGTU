# Estándar PHP y revisión de calidad del SGTU

Este documento presenta el estándar de codificación adoptado por el equipo y su aplicación en el SGTU. Se describen los resultados de la revisión final de calidad y las oportunidades de refactorización identificadas en el código, con su justificación y sin implementarlas.

## Estándar adoptado

El equipo adoptó **PSR-12** para el código PHP y sus pruebas, conforme a [Estándar PHP del equipo](recursos/Estandar_PHP.pdf) y al requisito RNF-M02 de la [ERS](recursos/ERS_Sistema_Gestion_Turnos_ADA09.pdf). Su aplicación se observa en estos ejemplos:

- **Nombres:** `ServicioVentanillas` usa PascalCase y `asignarSiguienteTurno()` usa camelCase. Son reglas de PSR-1 que PSR-12 incorpora. Usar términos del sistema en español, como «turno» y «ventanilla», es una convención del equipo.
- **Formato:** en [`Ventanilla.php`](../src/Dominio/Ventanilla.php) se usan cuatro espacios por nivel, llaves de clase y método en su propia línea y tipos como `string` en minúsculas. PSR-12 recomienda líneas de hasta 80 caracteres, con 120 como límite suave, no como máximo obligatorio.
- **Namespaces e imports:** [`ServicioVentanillas.php`](../src/Aplicacion/ServicioVentanillas.php) separa con líneas en blanco los bloques de `declare`, `namespace` y `use`, en ese orden. La distribución por capas y el mapeo de `Sgtu\` a `src/` y `Sgtu\Tests\` a `tests/` son decisiones del proyecto configuradas en [Composer](../composer.json); la autocarga corresponde a PSR-4, no a PSR-12.

El [registro de proceso y contribuciones](proceso_contribuciones.md) reúne las comprobaciones de estilo y revisión documentadas por el equipo.

## Revisión final de calidad

Se revisó por lectura del código integrado el recorrido de **Asignar siguiente**, desde el formulario hasta SQLite. También se revisaron la construcción de los servicios, el tratamiento de errores y las pruebas relacionadas.

1. **Interfaz.** [`tablero.php`](../public/vistas/tablero.php) envía la ventanilla elegida. [`controlador.php`](../public/controlador.php) valida el tipo del dato y llama al servicio; no decide qué turno es el siguiente. [`index.php`](../public/index.php) redirige con `303` después del POST para que la recarga consulte la vista sin repetir la operación.
2. **Aplicación.** [`ServicioVentanillas::asignarSiguienteTurno()`](../src/Aplicacion/ServicioVentanillas.php) consulta el repositorio, llama al dominio y guarda el resultado antes de devolverlo. Depende de `RepositorioTurnos`, no de PDO ni de HTML. Los nombres y tipos hacen visible esa secuencia.
3. **Dominio.** [`Ventanilla::asignarSiguiente()`](../src/Dominio/Ventanilla.php) comprueba que la ventanilla esté libre, busca el turno en espera con menor secuencia y devuelve el turno en atención. El orden FIFO no depende del navegador ni de ordenar folios como texto.
4. **Persistencia.** [`servicios.php`](../src/Infraestructura/servicios.php) conecta los dos servicios al mismo repositorio. [`RepositorioTurnosSQLite::guardar()`](../src/Infraestructura/RepositorioTurnosSQLite.php) usa consultas preparadas y una transacción; si falla, intenta revertirla y devuelve un error en lugar de confirmar la escritura. El controlador distingue el rechazo de una regla (`422`) de un fallo de almacenamiento (`503`) y no muestra detalles de PDO al operador.

**Alcance de la comprobación.** En el clon limpio de la versión integrada, la suite de Docker dio `OK (93 tests, 612 assertions)`. Incluye casos de [recarga sin duplicados y rechazos HTTP](../tests/Integracion/FlujoHttpTest.php) y de [reversión ante un fallo de escritura](../tests/FuncionalidadNegocio/PersistenciaSQLiteTest.php). La revisión de estilo fue por muestreo: se revisaron ejemplos de formato y encabezados y se comprobó el uso de finales LF en los archivos versionados de la muestra. PHPUnit respalda el comportamiento probado; no certifica la legibilidad ni el cumplimiento completo de PSR-12. Los resultados y capturas están en [Pruebas y matriz de trazabilidad](cumplimiento_requisitos_pruebas.md).

## Oportunidades de refactorización

| Ubicación | Observación | Mejora propuesta | Beneficio |
|---|---|---|---|
| `public/controlador.php` · `prepararInterfaz()` | La función prepara fila, ventanillas e historial en cada consulta, aunque cada vista muestra solo parte de esos datos. | Cargar solo los datos de la vista solicitada, conservando el manejo de errores. | Evitar lecturas y validaciones innecesarias de SQLite. |
| `src/Infraestructura/RepositorioTurnosSQLite.php` · `listar()` | El mismo método consulta filas, construye objetos y valida su integridad individual y conjunta. | Separar la conversión de una fila a `Turno` de las comprobaciones del conjunto. | Hacer más fácil seguir cada validación y mantener el mensaje de error correspondiente. |
| `src/Dominio/Ventanilla.php` y `src/Infraestructura/RepositorioTurnosSQLite.php` | Los identificadores `V01`, `V02` y `V03` se repiten en `Ventanilla::IDS` y `validarTurno()`. | Evaluar una definición compartida del dominio para las validaciones PHP. | Reducir el riesgo de que las capas acepten listas diferentes ante un cambio. |

Estas propuestas no se implementaron; la revisión no modificó el código de la aplicación.
