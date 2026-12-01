# Proceso y contribuciones del SGTU

Este documento presenta el proceso de colaboración seguido durante el desarrollo del Sistema de Gestión de Turnos Universitarios. Se describen la organización de tareas, las revisiones e integraciones, la aplicación de las herramientas seleccionadas en ADA-08 y las aportaciones de cada integrante. También se registra el uso de Codex y la verificación de sus aportes.

## De la tarea a la integración

El equipo tomó como referencia el flujo de trabajo acordado en ADA-08 y distribuyó las tareas mediante GitHub Issues. Se trabajó en ramas y se utilizaron pull requests para revisar e integrar los cambios a `main`.

### Ejemplo del flujo de trabajo: operaciones de ventanillas

El [issue #3](https://github.com/SaidGonzalez19/SGTU/issues/3) muestra la aplicación de este flujo. La tarea se asignó a Ramón, quien implementó las operaciones de ventanillas en la rama `feature/ventanillas-3` y abrió el [PR #7](https://github.com/SaidGonzalez19/SGTU/pull/7). Said reprodujo las pruebas y solicitó ajustes en la autoría de los commits, la evidencia de ejecución en Docker y la descripción del PR. Ramón incorporó las correcciones en la misma rama y, tras la aprobación de Said, se integró el cambio a `main`. [Solicitud de cambios](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095545450) · [Aprobación](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095774394).

### Evidencias del proyecto

Las capturas siguientes muestran la asignación de la documentación en el issue #14, el registro de comprobación del PR #7 y el seguimiento de las tareas del equipo en GitHub Projects.

![Issue 14 con el responsable, el entregable y sus criterios](evidencias/proceso/issue-14.png)

*El issue #14 asigna a Ramón el punto 5 de ADA-09, identifica el archivo de entrega y especifica las evidencias requeridas.* [Issue #14](https://github.com/SaidGonzalez19/SGTU/issues/14).

![Registro de comprobación del PR #7](evidencias/proceso/pr-7.png)

*PR #7. La captura muestra el vínculo con el issue, la declaración de Codex y la salida de PHPUnit con 19 pruebas y 97 aserciones.* [PR #7](https://github.com/SaidGonzalez19/SGTU/pull/7).

![Tablero SGTU - ADA9 con tareas en progreso y terminadas](evidencias/proceso/tablero.png)

*GitHub Projects. En la captura del equipo aparecen dos tareas en progreso (#13 y #14), ninguna en revisión y cinco en Hecho. Las tarjetas visibles vinculan #3 con #7, #4 con #8 y #5 con #9. La captura corresponde al estado del tablero en ese momento.* [Tablero](https://github.com/users/SaidGonzalez19/projects/1/views/1).

## Revisiones e integraciones

Said integró en `main` los seis PR de la tabla. La tabla indica quién abrió cada propuesta y qué comprobaciones y revisiones quedaron registradas.

| Issue / PR | Autor | Cambio integrado | Revisión o comprobación registrada | Merge |
|---|---|---|---|---|
| [#1](https://github.com/SaidGonzalez19/SGTU/issues/1) / [PR #2](https://github.com/SaidGonzalez19/SGTU/pull/2) | Said | Entorno PHP, contratos y reparto | Prueba de conexión con SQLite, 1 prueba y 1 aserción. Sin revisión formal registrada. | [db675ed](https://github.com/SaidGonzalez19/SGTU/commit/db675ed0dafc956800263f1514344b96e602e7a0) |
| [#3](https://github.com/SaidGonzalez19/SGTU/issues/3) / [PR #7](https://github.com/SaidGonzalez19/SGTU/pull/7) | Ramón | Ventanillas, FIFO y finalización | Said solicitó cambios y aprobó después. La ejecución en Docker quedó registrada en el PR. | [9216514](https://github.com/SaidGonzalez19/SGTU/commit/9216514e9b85be702ed13fb0c56b54fe88609fae) |
| [#4](https://github.com/SaidGonzalez19/SGTU/issues/4) / [PR #8](https://github.com/SaidGonzalez19/SGTU/pull/8) | Fabio | Registro, fila, cancelación e historial | El PR registra 40 pruebas y 220 aserciones. Sin revisión formal registrada. | [7e79609](https://github.com/SaidGonzalez19/SGTU/commit/7e79609fea28e50fe55be5ec828f2a1ea8e2b6ff) |
| [#5](https://github.com/SaidGonzalez19/SGTU/issues/5) / [PR #9](https://github.com/SaidGonzalez19/SGTU/pull/9) | Nico | Interfaz de las siete operaciones | Said solicitó corregir el reenvío al recargar. El commit c87e824 incorporó la corrección. Consta la solicitud de cambios y el merge, sin aprobación formal posterior registrada. | [64ab945](https://github.com/SaidGonzalez19/SGTU/commit/64ab945e01da78c35e988010e1c133486c5e022f) |
| [#6](https://github.com/SaidGonzalez19/SGTU/issues/6) / [PR #10](https://github.com/SaidGonzalez19/SGTU/pull/10) | Said | Persistencia SQLite y flujo HTTP | La prueba HTTP pasó de Python a PHPUnit. El PR registra 71 pruebas y 499 aserciones. Sin revisión formal registrada. | [ce94c4f](https://github.com/SaidGonzalez19/SGTU/commit/ce94c4fd7c25e7cfd467e53116d60cedb742bbc5) |
| [#11](https://github.com/SaidGonzalez19/SGTU/issues/11) / [PR #12](https://github.com/SaidGonzalez19/SGTU/pull/12) | Said | Reorganización, trazabilidad y rendimiento | El PR registra 93 pruebas y 612 aserciones, incluidas mediciones con 200 turnos. Sin revisión formal registrada. | [d3728ec](https://github.com/SaidGonzalez19/SGTU/commit/d3728ece553eb3f3c46c8c5c87c1eabf0beb2222) |

## Del entorno propuesto en ADA-08 al utilizado en ADA-09

| Herramienta | Propuesta de ADA-08 | Uso en ADA-09 |
|---|---|---|
| GitHub | Versionar en ramas y revisar antes de integrar. | El equipo trabajó en ramas e integró los cambios mediante PR. La revisión formal varió entre entregas, como muestran #7 y #9 frente a #10 y #12. Véase la tabla anterior. |
| GitHub Issues y Projects | Asignar responsables y mover tareas entre estados. | Se asignaron responsables mediante issues y se dio seguimiento al avance en Projects. Las tarjetas de tareas integradas enlazan a sus PR. [Tablero](https://github.com/users/SaidGonzalez19/projects/1/views/1) |
| PhpStorm | Editar PHP y usar el intérprete del contenedor. | Se utilizó PhpStorm para editar PHP y se configuró en el IDE el intérprete de PHP del contenedor Docker, conforme a lo propuesto en ADA-08. La ejecución de PHPUnit registrada para ventanillas se hizo desde la terminal con `docker compose exec app composer test`. [Evidencia de ejecución](https://github.com/SaidGonzalez19/SGTU/pull/7) |
| Docker Desktop y Compose | Compartir el entorno de ejecución. | Se utilizó Compose para construir el servicio PHP y montar el volumen de datos de SQLite. También se registró una ejecución con PHP local. [Configuración](../compose.yaml) · [README](../README.md) |
| Composer | Instalar las mismas dependencias y ejecutar las pruebas. | Se mantuvieron el archivo de bloqueo y el script de pruebas. Fabio registró el comando que ejecutó en Compose. [Definición](../composer.json) · [Registro](https://github.com/SaidGonzalez19/SGTU/pull/8) |
| PHPUnit | Comprobar entradas válidas e inválidas. | Se amplió la cobertura a persistencia, HTTP y rendimiento. La prueba HTTP se migró a PHPUnit para ejecutarla con las demás pruebas. [Integración](https://github.com/SaidGonzalez19/SGTU/pull/10) · [Trazabilidad](cumplimiento_requisitos_pruebas.md) |
| ChatGPT con Codex | Apoyar implementación y pruebas con revisión humana. | Se declaró el uso de Codex y se registraron los resultados de las comprobaciones. La revisión manual varió entre entregas, como se detalla en el registro de IA. |

[Propuesta original y flujo de diez pasos en ADA-08](recursos/ADA8_Equipo2.pdf).

## Aportaciones por integrante

| Integrante | Responsabilidad y aporte efectivo | Evidencia |
|---|---|---|
| Said González | Director del proyecto. Preparó el entorno y el reparto, revisó ventanillas e interfaz e integró las ramas. Implementó SQLite, el recorrido HTTP y la reorganización de pruebas con trazabilidad y medición de rendimiento. | [Entorno](https://github.com/SaidGonzalez19/SGTU/pull/2) · [SQLite](https://github.com/SaidGonzalez19/SGTU/pull/10) · [Pruebas](https://github.com/SaidGonzalez19/SGTU/pull/12) |
| Ramón Pacheco | Implementó consulta de ventanillas, asignación y finalización, preparó pruebas y actualizó la evidencia de Docker tras revisión. Documentó el proceso de colaboración del equipo. | [Ventanillas](https://github.com/SaidGonzalez19/SGTU/pull/7) · [Proceso](https://github.com/SaidGonzalez19/SGTU/issues/14) |
| Fabio González | Implementó registro, fila por secuencia, cancelación e historial. Probó fechas iguales, estados terminales y rechazos. | [Backend y comprobación](https://github.com/SaidGonzalez19/SGTU/pull/8) |
| Nico | Implementó la interfaz y corrigió el reenvío de operaciones al recargar. También se le asignaron el README y la revisión de calidad. | [Interfaz](https://github.com/SaidGonzalez19/SGTU/pull/9) · [Documentación](https://github.com/SaidGonzalez19/SGTU/issues/13) |

## Uso y validación de IA

El equipo utilizó Codex como apoyo para implementar, preparar pruebas y redactar documentación. En la siguiente tabla se registran las comprobaciones y revisiones de cada entrega.

| Responsable / tarea | Aporte de Codex | Revisión humana y verificación documentadas |
|---|---|---|
| Said · entorno, SQLite y pruebas | Preparación de contratos, persistencia, pruebas HTTP, escenarios y documentación. | #2 y #10 registran pruebas y dejan sin marcar la revisión manual del diff. #12 marca la revisión y documenta PHPUnit, PSR-12 y capturas. [#2](https://github.com/SaidGonzalez19/SGTU/pull/2) · [#10](https://github.com/SaidGonzalez19/SGTU/pull/10) · [#12](https://github.com/SaidGonzalez19/SGTU/pull/12) |
| Ramón · ventanillas | Implementación de operaciones, pruebas y documentación. | Said reprodujo 19 pruebas y 97 aserciones, pidió ajustes y aprobó la actualización. [Revisión](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095545450) · [Docker](https://github.com/SaidGonzalez19/SGTU/pull/7) |
| Fabio · turnos | Implementación de cuatro operaciones, pruebas y registro de verificación. | El PR marca la revisión manual y presenta el resultado de Docker, 40 pruebas y 220 aserciones. [#8](https://github.com/SaidGonzalez19/SGTU/pull/8) |
| Nico · interfaz | Apoyo en PHP, CSS y JavaScript, redirección tras POST y pruebas. | #9 registra 50 pruebas y 277 aserciones. La casilla de revisión aparece marcada con la nota «pendiente de revisión humana». Said sí dejó una solicitud formal de cambios. [Revisión](https://github.com/SaidGonzalez19/SGTU/pull/9#pullrequestreview-6104246613) |
| Ramón · este documento | Apoyo para organizar las evidencias, comparar el uso de las herramientas con ADA-08 y redactar el documento. | En la revisión del PR #15 se comprobó que el documento incluía los apartados y las evidencias del issue #14. A partir de los comentarios, se ajustó la redacción, se aclaró el uso de PhpStorm y se corrigió el número de pasos de ADA-08. [PR #15](https://github.com/SaidGonzalez19/SGTU/pull/15) |

## Referencias

- [Repositorio del SGTU](https://github.com/SaidGonzalez19/SGTU) y [historial de `main`](https://github.com/SaidGonzalez19/SGTU/commits/main/).
- [Issues](https://github.com/SaidGonzalez19/SGTU/issues?q=is%3Aissue) y [pull requests](https://github.com/SaidGonzalez19/SGTU/pulls?q=is%3Apr).
- [Tablero SGTU - ADA9](https://github.com/users/SaidGonzalez19/projects/1/views/1).
