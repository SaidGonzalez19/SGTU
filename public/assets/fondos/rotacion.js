'use strict';

(function () {
    const directorio = new URL('.', document.currentScript.src);
    const clave = 'sgtu-fondo-local';
    const intervalo = 26000;
    const fondoCss = (foto) => `linear-gradient(#07182755, #07182766), url("${new URL(foto, directorio)}")`;
    let actual;
    try {
        actual = JSON.parse(sessionStorage.getItem(clave));
        if (/^fondo-[0-9]+\.webp$/.test(actual?.foto)) {
            document.documentElement.style.setProperty('--fondo-local', fondoCss(actual.foto));
            document.documentElement.classList.add('fondo-local');
        }
    } catch {
        // Los fondos originales siguen disponibles sin sesión.
    }

    document.addEventListener('DOMContentLoaded', () => iniciar().catch(() => {}));

    async function iniciar() {
        const fondo = document.querySelector('.fondos');
        if (!fondo) return;

        const respuesta = await fetch(new URL('lista.json', directorio));
        if (!respuesta.ok) return;
        const fotos = (await respuesta.json()).filter((foto) => /^fondo-[0-9]+\.webp$/.test(foto));
        if (!fotos.length) return;

        const movimiento = matchMedia('(prefers-reduced-motion: reduce)');
        const capas = Array.from({ length: 2 }, () => {
            const capa = document.createElement('div');
            Object.assign(capa.style, {
                position: 'absolute', inset: '0', opacity: '0',
                backgroundSize: 'cover', backgroundPosition: 'center',
            });
            fondo.append(capa);
            return capa;
        });

        let activa = 0;
        let mostrada = false;

        async function mostrar(conservar) {
            const opciones = fotos.filter((foto) => foto !== actual?.foto);
            const foto = conservar ? actual.foto : (opciones.length ? opciones : fotos)[
                Math.floor(Math.random() * (opciones.length || fotos.length))
            ];
            const imagen = new Image();
            imagen.src = new URL(foto, directorio);
            try {
                await imagen.decode();
            } catch {
                if (!movimiento.matches) setTimeout(() => mostrar(false), intervalo);
                return;
            }

            const siguiente = mostrada ? 1 - activa : activa;
            const entrante = capas[siguiente];
            const saliente = capas[activa];
            const animar = mostrada && !movimiento.matches;
            entrante.style.transition = animar ? 'opacity 1.2s ease' : 'none';
            entrante.style.zIndex = '1';
            if (mostrada) saliente.style.zIndex = '0';
            entrante.style.backgroundImage = fondoCss(foto);
            entrante.style.opacity = '1';
            if (mostrada) setTimeout(() => { saliente.style.opacity = '0'; }, animar ? 1250 : 0);
            activa = siguiente;
            mostrada = true;
            actual = { foto, cambio: conservar ? actual.cambio : Date.now() + intervalo };
            try {
                sessionStorage.setItem(clave, JSON.stringify(actual));
            } catch {
                // Mantiene el fondo al navegar solo cuando el navegador lo permite.
            }
            if (!movimiento.matches && fotos.length > 1) {
                setTimeout(() => {
                    if (!movimiento.matches) mostrar(false);
                }, Math.max(0, actual.cambio - Date.now()));
            }
        }

        await mostrar(fotos.includes(actual?.foto) && (movimiento.matches || actual.cambio > Date.now()));
    }
})();
