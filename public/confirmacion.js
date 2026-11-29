'use strict';

const dialogo = document.querySelector('.dialogo');
let pendiente = null;

document.addEventListener('submit', (evento) => {
    const formulario = evento.target;
    const folio = formulario.dataset.cancelarTurno;
    if (!folio || formulario.elements.confirmada.value === '1') {
        return;
    }

    evento.preventDefault();
    pendiente = { formulario, boton: evento.submitter };
    dialogo.returnValue = '';
    dialogo.querySelector('#texto-dialogo').textContent = `¿Cancelar el turno ${folio}?`;
    dialogo.showModal();
});

dialogo.addEventListener('close', () => {
    const seleccion = pendiente;
    pendiente = null;
    if (!seleccion || dialogo.returnValue !== 'cancelar') {
        return;
    }

    const { formulario, boton } = seleccion;
    formulario.elements.confirmada.value = '1';
    formulario.requestSubmit(boton);
    formulario.elements.confirmada.value = '';
});

const siguienteTurno = document.querySelector('.boleto-datos[draggable="true"]');
if (siguienteTurno) {
    const destinos = document.querySelectorAll('.ventanilla button[value="asignar"]:enabled');
    let arrastrando = false;
    const limpiar = () => {
        arrastrando = false;
        destinos.forEach((boton) => boton.closest('.ventanilla').classList.remove('destino-turno', 'sobre-destino'));
    };

    siguienteTurno.addEventListener('dragstart', (evento) => {
        if (!destinos.length) {
            evento.preventDefault();
            return;
        }
        arrastrando = true;
        evento.dataTransfer.effectAllowed = 'move';
        evento.dataTransfer.setData('text/plain', siguienteTurno.querySelector('.folio').textContent);
        destinos.forEach((boton) => boton.closest('.ventanilla').classList.add('destino-turno'));
    });
    siguienteTurno.addEventListener('dragend', limpiar);

    destinos.forEach((boton) => {
        const tarjeta = boton.closest('.ventanilla');
        tarjeta.addEventListener('dragover', (evento) => {
            if (!arrastrando) return;
            evento.preventDefault();
            evento.dataTransfer.dropEffect = 'move';
            tarjeta.classList.add('sobre-destino');
        });
        tarjeta.addEventListener('dragleave', (evento) => {
            if (!tarjeta.contains(evento.relatedTarget)) tarjeta.classList.remove('sobre-destino');
        });
        tarjeta.addEventListener('drop', (evento) => {
            if (!arrastrando) return;
            evento.preventDefault();
            limpiar();
            boton.form.requestSubmit(boton);
        });
    });
}

const resultado = document.querySelector('#resultado-operacion');
const pista = document.querySelector('.terminal-pista');
// Solo conserva avisos visuales en esta pestaña, nunca guarda turnos ni su estado.
const clave = `sgtu-avisos:${location.pathname}`;
const tonos = ['espera', 'atencion', 'atendido', 'cancelado'];
const actual = resultado ? { texto: resultado.textContent, tono: resultado.dataset.tono } : null;
let avisos = [];
try {
    const guardados = JSON.parse(sessionStorage.getItem(clave) ?? '[]');
    if (Array.isArray(guardados)) {
        avisos = guardados.filter((aviso) => typeof aviso?.texto === 'string' && tonos.includes(aviso.tono));
    }
} catch {
    // El aviso de la respuesta actual sigue disponible si el navegador bloquea el almacenamiento.
}
if (actual && avisos[0]?.texto !== actual.texto) {
    avisos.unshift(actual);
}
avisos = avisos.slice(0, 4);
if (avisos.length) {
    try {
        sessionStorage.setItem(clave, JSON.stringify(avisos));
    } catch {
        // El almacenamiento solo afecta a los avisos al navegar.
    }
    pista.replaceChildren();
    for (const [indice, { texto, tono }] of avisos.entries()) {
        if (indice > 0) {
            pista.append('   ◆   ');
        }
        const mensaje = document.createElement('span');
        mensaje.className = tono;
        mensaje.textContent = texto;
        pista.append(mensaje);
    }
    pista.parentElement.classList.add('en-marcha');
}
