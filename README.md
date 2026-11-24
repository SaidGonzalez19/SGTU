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

Si Docker en macOS informa un error de permisos de Buildx al construir desde una ruta con acentos, ejecutar desde la raíz:

```sh
docker build -t sgtu-app - < Dockerfile
docker compose up -d --no-build
docker compose exec app composer install
docker compose exec app composer test
```

## Estructura y acuerdos de implementación propuestos

| Directorio | Responsabilidad |
|---|---|
| public/ | Entrada web, controles en español y presentación del resultado |
| src/Aplicacion/ | Coordinar cada operación, el dominio y el guardado |
| src/Dominio/ | Turnos, secuencia FIFO, asignaciones y transiciones comprobables sin interfaz ni SQLite |
| src/Infraestructura/ | Acceso a SQLite, transacciones y recuperación |
| tests/ | Pruebas unitarias del dominio y de integración con almacenamiento |

El código PHP y sus pruebas siguen PSR-12. Usaremos nombres del dominio en español. Los nombres de operación siguientes son un acuerdo inicial para revisión del equipo.

| Operación | Entrada | Resultado esperado |
|---|---|---|
| registrarTurno | Ninguna | Turno en espera con ID y secuencia únicos, fecha y hora y ventanilla libre de asignación |
| consultarFila | Ninguna | Pendientes en secuencia ascendente, con ID y fecha/hora |
| consultarVentanillas | Ninguna | V01, V02 y V03 con su turno actual o libres |
| asignarSiguienteTurno | ID de ventanilla | Asigna el pendiente de menor secuencia e inicia su atención. Rechaza ventanilla inválida, ocupada o fila vacía |
| finalizarAtencion | ID de ventanilla | Marca como atendido el turno actual y libera la ventanilla. Rechaza ventanilla inválida o libre |
| cancelarTurno | ID de turno | Tras confirmación explícita en la interfaz, cancela únicamente un pendiente. Rechaza ID inválido, inexistente o estado incompatible |
| consultarHistorial | Ninguna | Todos los turnos con ID, fecha/hora, estado y ventanilla cuando exista |

La aplicación procesa una operación a la vez. El dominio valida los cambios incluso si se invocan directamente. Ante un rechazo, se conserva el estado previo. La interfaz confirma el éxito después de guardar y explica los errores con el identificador cuando corresponda. Si los datos guardados son ilegibles o inválidos al iniciar, se informa el problema y se preserva el almacenamiento existente.

## Colaboración y plan breve

Said se encarga del entorno, la persistencia SQLite y la verificación de integración. Las otras tres asignaciones propuestas son registro y fila, ventanillas y asignación, y finalización, cancelación e historial. Cada autor desarrolla su operación con sus pruebas. El equipo acuerda los responsables restantes al crear los issues.

1. Registrar cada tarea y sus criterios en un issue. Se sustituye instrucciones.md por Issues para mantener una sola descripción por tarea. Seguir el avance en Projects con Por hacer, En progreso, En revisión y Hecho.
2. Crear la rama de la tarea desde main actualizado. Coordinar las dependencias en el issue. Primero preparar el entorno y el contrato común, luego construir y probar el núcleo, integrar interfaz y SQLite y verificar el conjunto.
3. Ejecutar PHPUnit y abrir un PR vinculado al issue. Otro integrante revisa el diff, los requisitos y la evidencia. Si solicita cambios, actualizar el mismo PR y repetir las pruebas.
4. Integrar en main una vez aprobado y resueltas sus dependencias. Si main cambió, actualizar la rama y repetir las pruebas. Registrar la versión entregada, las contribuciones y la matriz de cumplimiento al cierre.

### Primeras tareas propuestas

- Entorno reproducible. Said prepara Docker, Composer y PHPUnit. Un segundo integrante valida los comandos desde un clon limpio.
- Registro y fila. Verificar RF-02 y RF-03 con tres registros que comparten hora y conservan su secuencia.
- Consulta y asignación de ventanillas. Verificar RF-01, RF-04 y RF-05, incluida la asignación con tres ventanillas ocupadas.
- Finalización, cancelación e historial. Verificar RF-06 a RF-10 y confirmación explícita de cancelación.
- Persistencia e integración. Said verifica RF-11, RF-12 y RD-01 a RD-03 con reinicio, secuencias, archivo inválido y fallo controlado de guardado.
- Verificación final. Distribuir pruebas de interfaz, medición con 200 turnos, matriz, revisión de calidad y demostración.
