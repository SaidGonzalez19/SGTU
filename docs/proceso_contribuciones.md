# Proceso y contribuciones del SGTU

**ADA-09 · Equipo 2 · Entregable 5.** La rama de integración es `main`. Este documento cubre hasta la integración del PR #12 en `d3728ec`. En ese corte los issues documentales #13 y #14 seguían abiertos. [Repositorio](https://github.com/SaidGonzalez19/SGTU) · [Historial del corte](https://github.com/SaidGonzalez19/SGTU/commits/d3728ece553eb3f3c46c8c5c87c1eabf0beb2222) · [Issues](https://github.com/SaidGonzalez19/SGTU/issues?q=is%3Aissue) · [Pull requests](https://github.com/SaidGonzalez19/SGTU/pulls?q=is%3Apr).

## De la tarea a la integración

El equipo repartió el trabajo mediante issues. Para ventanillas, Ramón llevó el #3 a la rama `feature/ventanillas-3` y abrió el PR #7 con su registro de comprobación. Said reprodujo las pruebas y pidió corregir la autoría, registrar la ejecución en Docker y resumir el cambio. La rama incorporó la evidencia en `07d6e9b`. GitHub registra la solicitud de cambios, la aprobación posterior y la integración en `main`. [Solicitud de cambios](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095545450) · [Aprobación](https://github.com/SaidGonzalez19/SGTU/pull/7#pullrequestreview-6095774394).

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
