# Proceso y contribuciones del SGTU

**ADA-09 · Equipo 2 · Entregable 5.** La rama de integración es `main`. Este documento cubre hasta la integración del PR #12 en `d3728ec`. En ese corte los issues documentales #13 y #14 seguían abiertos. [Repositorio](https://github.com/SaidGonzalez19/SGTU) · [Historial del corte](https://github.com/SaidGonzalez19/SGTU/commits/d3728ece553eb3f3c46c8c5c87c1eabf0beb2222) · [Issues](https://github.com/SaidGonzalez19/SGTU/issues?q=is%3Aissue) · [Pull requests](https://github.com/SaidGonzalez19/SGTU/pulls?q=is%3Apr).

## De la tarea a la integración

El equipo repartió el trabajo mediante issues. Para ventanillas, Ramón llevó el #3 a la rama `feature/ventanillas-3` y abrió el PR #7 con su registro de comprobación. Said reprodujo las pruebas y pidió corregir la autoría, registrar la ejecución en Docker y resumir el cambio. La rama incorporó la evidencia en `07d6e9b`. GitHub registra la solicitud de cambios, la aprobación posterior y la integración en `main`. [Solicitud de cambios](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095545450) · [Aprobación](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095774394).

![Issue 14 con el responsable, el entregable y sus criterios](evidencias/proceso/issue-14.png)

*El issue #14 asigna a Ramón el punto 5 de ADA-09, identifica el archivo de entrega y especifica las evidencias requeridas.* [Issue #14](https://github.com/SaidGonzalez19/SGTU/issues/14).

![Registro de comprobación aportado por Ramón](evidencias/proceso/pr-7.png)

*PR #7. La captura aportada por Ramón muestra el vínculo con el issue, la declaración de Codex y la salida de PHPUnit con 19 pruebas y 97 aserciones. La aprobación del revisor se consulta en el enlace anterior.* [PR #7](https://github.com/SaidGonzalez19/SGTU/pull/7).

![Tablero SGTU - ADA9 con tareas en progreso y terminadas](evidencias/proceso/tablero.png)

*GitHub Projects. En la captura del equipo aparecen dos tareas en progreso (#13 y #14), ninguna en revisión y cinco en Hecho. Las tarjetas visibles vinculan #3 con #7, #4 con #8 y #5 con #9. La captura acredita el estado de esa vista en ese momento. El tablero requiere acceso.* [Tablero](https://github.com/users/SaidGonzalez19/projects/1/views/1).

## Revisiones e integraciones

Said integró los seis PR. La columna de autor identifica a quien abrió cada propuesta. Los enlaces de la última columna fijan la versión que entró a `main`.

| Issue / PR | Autor | Cambio integrado | Revisión o comprobación registrada | Merge |
|---|---|---|---|---|
| [#1](https://github.com/SaidGonzalez19/SGTU/issues/1) / [PR #2](https://github.com/SaidGonzalez19/SGTU/pull/2) | Said | Entorno PHP, contratos y reparto | Prueba de conexión con SQLite, 1 prueba y 1 aserción. Sin revisión formal registrada. | [db675ed](https://github.com/SaidGonzalez19/SGTU/commit/db675ed0dafc956800263f1514344b96e602e7a0) |
| [#3](https://github.com/SaidGonzalez19/SGTU/issues/3) / [PR #7](https://github.com/SaidGonzalez19/SGTU/pull/7) | Ramón | Ventanillas, FIFO y finalización | Said solicitó cambios y aprobó después. La ejecución en Docker quedó en el documento del issue. | [9216514](https://github.com/SaidGonzalez19/SGTU/commit/9216514e9b85be702ed13fb0c56b54fe88609fae) |
| [#4](https://github.com/SaidGonzalez19/SGTU/issues/4) / [PR #8](https://github.com/SaidGonzalez19/SGTU/pull/8) | Fabio | Registro, fila, cancelación e historial | El PR registra 40 pruebas y 220 aserciones. Sin revisión formal registrada. | [7e79609](https://github.com/SaidGonzalez19/SGTU/commit/7e79609fea28e50fe55be5ec828f2a1ea8e2b6ff) |
| [#5](https://github.com/SaidGonzalez19/SGTU/issues/5) / [PR #9](https://github.com/SaidGonzalez19/SGTU/pull/9) | Nico | Interfaz de las siete operaciones | Said solicitó corregir el reenvío al recargar. El commit c87e824 incorporó la corrección. Consta la solicitud de cambios y el merge, sin aprobación formal posterior registrada. | [64ab945](https://github.com/SaidGonzalez19/SGTU/commit/64ab945e01da78c35e988010e1c133486c5e022f) |
| [#6](https://github.com/SaidGonzalez19/SGTU/issues/6) / [PR #10](https://github.com/SaidGonzalez19/SGTU/pull/10) | Said | Persistencia SQLite y flujo HTTP | La prueba HTTP pasó de Python a PHPUnit. El PR registra 71 pruebas y 499 aserciones. Sin revisión formal registrada. | [ce94c4f](https://github.com/SaidGonzalez19/SGTU/commit/ce94c4fd7c25e7cfd467e53116d60cedb742bbc5) |
| [#11](https://github.com/SaidGonzalez19/SGTU/issues/11) / [PR #12](https://github.com/SaidGonzalez19/SGTU/pull/12) | Said | Reorganización, trazabilidad y rendimiento | El PR registra 93 pruebas y 612 aserciones, incluidas mediciones con 200 turnos. Sin revisión formal registrada. | [d3728ec](https://github.com/SaidGonzalez19/SGTU/commit/d3728ece553eb3f3c46c8c5c87c1eabf0beb2222) |

## Del entorno propuesto en ADA-08 al utilizado en ADA-09

| Herramienta | Propuesta de ADA-08 | Uso observado y adaptación |
|---|---|---|
| GitHub | Versionar en ramas y revisar antes de integrar. | Se conservaron ramas y PR. La revisión formal varió entre entregas, como muestran #7 y #9 frente a #10 y #12. Véase la tabla anterior. |
| GitHub Issues y Projects | Asignar responsables y mover tareas entre estados. | Las tarjetas enlazan tareas con PR. La vista capturada muestra tres columnas y permite verificar el avance documental. [Tablero](https://github.com/users/SaidGonzalez19/projects/1/views/1) |
| PhpStorm | Editar PHP y usar el intérprete del contenedor. | La ejecución de PHP en Docker está documentada. Los registros consultados dejan pendiente confirmar con los integrantes qué IDE e intérprete usaron al editar. |
| Docker Desktop y Compose | Compartir el entorno de ejecución. | Compose construye el servicio PHP y monta el volumen de datos. SQLite proporciona la persistencia local dentro del entorno. También se documentó una ejecución con PHP local. [Configuración](../compose.yaml) · [README](../README.md) |
| Composer | Instalar las mismas dependencias y ejecutar las pruebas. | Se mantuvo el archivo de bloqueo y el script de pruebas. El registro de Fabio incluye el comando ejecutado en Compose. [Definición](../composer.json) · [Registro](issue-4-turnos.md) |
| PHPUnit | Comprobar entradas válidas e inválidas. | Se amplió la cobertura a persistencia, HTTP y rendimiento. El equipo migró la prueba HTTP a PHPUnit para ejecutarla dentro de la misma suite. [Integración](issue-6-persistencia.md) · [Trazabilidad](pruebas.md) |
| ChatGPT con Codex | Apoyar implementación y pruebas con revisión humana. | Los PR incluyen declaraciones de uso y resultados. El grado de revisión manual declarado varía por entrega. Véase el registro de IA. |

[Propuesta original y flujo de ocho pasos en ADA-08](ADA8_Equipo2.pdf).

## Aportaciones por integrante

| Integrante | Responsabilidad y aporte efectivo | Evidencia |
|---|---|---|
| Said González | Director del proyecto. Preparó el entorno y el reparto, revisó ventanillas e interfaz e integró las ramas. Implementó SQLite, el recorrido HTTP y la reorganización de pruebas con trazabilidad y medición de rendimiento. | [Entorno](https://github.com/SaidGonzalez19/SGTU/pull/2) · [SQLite](https://github.com/SaidGonzalez19/SGTU/pull/10) · [Pruebas](https://github.com/SaidGonzalez19/SGTU/pull/12) |
| Ramón Pacheco | Implementó consulta de ventanillas, asignación y finalización, preparó pruebas y actualizó la evidencia de Docker tras revisión. Reúne las evidencias de colaboración en el issue documental. | [Ventanillas](https://github.com/SaidGonzalez19/SGTU/pull/7) · [Proceso](https://github.com/SaidGonzalez19/SGTU/issues/14) |
| Fabio González | Implementó registro, fila por secuencia, cancelación e historial. Probó fechas iguales, estados terminales y rechazos. | [Backend](https://github.com/SaidGonzalez19/SGTU/pull/8) · [Comprobación](issue-4-turnos.md) |
| Nico | Implementó la interfaz y corrigió el reenvío de operaciones al recargar. El README y la revisión de calidad figuraban en progreso al corte. | [Interfaz](https://github.com/SaidGonzalez19/SGTU/pull/9) · [Documentación](https://github.com/SaidGonzalez19/SGTU/issues/13) |

## Uso y validación de IA

| Responsable / tarea | Aporte de Codex | Revisión humana y verificación documentadas |
|---|---|---|
| Said · entorno, SQLite y pruebas | Preparación de contratos, persistencia, pruebas HTTP, escenarios y documentación. | #2 y #10 registran pruebas y dejan sin marcar la revisión manual del diff. #12 marca la revisión y documenta PHPUnit, PSR-12 y capturas. [#2](https://github.com/SaidGonzalez19/SGTU/pull/2) · [#10](https://github.com/SaidGonzalez19/SGTU/pull/10) · [#12](https://github.com/SaidGonzalez19/SGTU/pull/12) |
| Ramón · ventanillas | Implementación de operaciones, pruebas y documentación. | Said reprodujo 19 pruebas y 97 aserciones, pidió ajustes y aprobó la actualización. [Revisión](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095545450) · [Docker](issue-3-ventanillas.md) |
| Fabio · turnos | Implementación de cuatro operaciones, pruebas y registro de verificación. | El PR marca la revisión manual y presenta el resultado de Docker, 40 pruebas y 220 aserciones. [#8](https://github.com/SaidGonzalez19/SGTU/pull/8) |
| Nico · interfaz | Apoyo en PHP, CSS y JavaScript, redirección tras POST y pruebas. | #9 registra 50 pruebas y 277 aserciones. La casilla de revisión aparece marcada con la nota «pendiente de revisión humana». Said sí dejó una solicitud formal de cambios. [Revisión](https://github.com/SaidGonzalez19/SGTU/pull/9#pullrequestreview-6104246613) |
| Ramón · este documento | Consulta del historial y registros públicos, comparación con ADA-08 y redacción. | Codex contrastó los seis merges con las revisiones disponibles y la captura que aportó Ramón. La lectura del diff por Ramón y la revisión del PR documental quedan pendientes al preparar el cambio. [#14](https://github.com/SaidGonzalez19/SGTU/issues/14) |
