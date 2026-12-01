# Sistema de Gestión de Turnos Universitarios

## Arrancar con Docker

1. Ten Git, acceso al repositorio, Docker Desktop con Compose v2 e internet para la primera instalación. Abre Docker Desktop.
2. Clona el repositorio y entra en la carpeta `SGTU`:

   ```sh
   git clone https://github.com/SaidGonzalez19/SGTU.git
   cd SGTU
   ```

3. Desde esa carpeta, inicia la aplicación e instala las dependencias:

   ```sh
   docker compose up -d --build
   docker compose exec app composer install
   ```

   Si `8080` está ocupado, antes de arrancar define otro puerto con `$env:SGTU_PORT = '18096'` en PowerShell o `export SGTU_PORT=18096` en Bash.
4. Abre [http://localhost:8080/](http://localhost:8080/) o usa el puerto que configuraste. Con una base nueva, pulsa **Registrar turno** y comprueba que `T01` aparece en la fila.

## Detener y volver a iniciar

1. Detén la app con `docker compose stop` y vuelve a iniciarla con `docker compose start`.
2. Si quieres retirar el contenedor, usa `docker compose down`; para volver a crearlo, usa `docker compose up -d`. Los turnos se conservan en `/datos/sgtu.sqlite`, dentro del volumen `datos`.
3. Usa `docker compose down -v` **solo si quieres borrar los turnos**: elimina el volumen.

## Ejecutar las pruebas

1. Con la app iniciada, ejecuta la suite desde la raíz de `SGTU`:

   ```sh
   docker compose exec app composer test
   ```

   Comprueba que termine con `OK (93 tests, 612 assertions)`.
2. Para probar solo un grupo o un archivo, elige uno de estos comandos:

   ```sh
   docker compose exec app composer test -- --group RF-04 --testdox
   docker compose exec app composer test -- tests/Integracion/FlujoHttpTest.php
   ```

3. Consulta [Pruebas y matriz de trazabilidad](docs/cumplimiento_requisitos_pruebas.md) para ver los requisitos, casos y evidencias, y [Estándar PHP y revisión de calidad](docs/estandar_calidad.md) para revisar el estilo y los hallazgos del código.

## Ejecutar sin Docker

1. Instala PHP 8.4 con PDO SQLite y Composer.
2. Desde la raíz de `SGTU`, instala las dependencias e inicia el servidor:

   ```sh
   composer install
   php -S 127.0.0.1:8080 -t public
   ```

3. Abre [http://localhost:8080/](http://localhost:8080/). Los turnos se guardan en `datos/sgtu.sqlite`; si usas `SGTU_DB_PATH`, indica una ruta absoluta con permisos de escritura.
4. Detén el servidor con `Ctrl+C`. Para ejecutar las pruebas sin Docker, usa `composer test` desde la raíz del repositorio.

[Documentación general](docs/documentacion.md) · [Proceso y contribuciones](docs/proceso_contribuciones.md)

## Entregables

| Entregable | Archivo o referencia |
|---|---|
| Producto ejecutable | ZIP del proyecto por incorporar. |
| Cumplimiento de requisitos | [Cumplimiento de requisitos y pruebas](docs/cumplimiento_requisitos_pruebas.md) |
| Pruebas | [Ejecución, resultados y evidencias](docs/cumplimiento_requisitos_pruebas.md#organización-de-las-pruebas) |
| Calidad y documentación | [Estándar y revisión de calidad](docs/estandar_calidad.md) · [README](README.md) |
| Proceso y contribuciones | [Proceso y contribuciones del equipo](docs/proceso_contribuciones.md) |

La estructura y organización del proyecto se describen en la [documentación general](docs/documentacion.md).
