(() => {
    const caja = document.getElementById('catalogo');
    const panel = document.getElementById('panel-catalogo');
    const hoja = panel.querySelector('[role="dialog"]');
    const cabeceras = { 'X-Requested-With': 'XMLHttpRequest' };
    let pedido = null;
    let espera = null;
    let origen = null;
    let enviando = false;

    // SweetAlert interpreta el título como HTML y los mensajes llevan nombres escritos por usuarios.
    const escapar = (texto) => {
        const nodo = document.createElement('div');
        nodo.textContent = texto;
        return nodo.innerHTML;
    };
    const avisar = (texto, icon = 'success') => window.showToast({ icon, title: escapar(texto) });

    async function cargar(url, guardar = true) {
        pedido?.abort();
        pedido = new AbortController();
        const actual = pedido;
        caja.classList.add('cargando');
        try {
            const res = await fetch(url, { headers: cabeceras, signal: pedido.signal });
            if (!res.ok || res.redirected) return location.assign(url);

            const activo = document.activeElement?.id === 'buscar-catalogo';
            const texto = document.getElementById('buscar-catalogo')?.value ?? '';
            caja.innerHTML = await res.text();
            if (guardar) history.pushState({}, '', url);
            if (activo) {
                const campo = document.getElementById('buscar-catalogo');
                campo.value = texto;
                campo.focus();
            }
        } catch (e) {
            if (e.name !== 'AbortError') location.assign(url);
        } finally {
            if (actual === pedido) caja.classList.remove('cargando');
        }
    }

    async function abrirPanel(url) {
        origen = document.activeElement;
        const res = await fetch(url, { headers: cabeceras });
        if (!res.ok || res.redirected) return avisar('No se pudo abrir. Recarga la página.', 'error');
        hoja.innerHTML = await res.text();
        panel.classList.add('abierto');
        hoja.scrollTop = 0;
        hoja.querySelectorAll('form').forEach((form) => (form.noValidate = true));
        revisarEnsayos();
        avisarOculto();
        (hoja.querySelector('input:not([type="hidden"])') ?? hoja).focus();
    }

    function cerrarPanel() {
        panel.classList.remove('abierto');
        // Se vacía al terminar la animación, salvo que ya se haya vuelto a abrir.
        setTimeout(() => panel.classList.contains('abierto') || (hoja.innerHTML = ''), 250);
        origen?.focus?.();
    }

    /** Envía un cambio. Devuelve el mensaje de error, o null si se guardó. */
    async function enviar(url, cuerpo, form = null) {
        if (enviando) return null;
        enviando = true;
        const guardar = form && panel.contains(form) ? form.querySelector('button[type="submit"]') : null;
        guardar?.classList.add('ocupado');
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    ...cabeceras,
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: cuerpo,
            });
            const json = await res.json().catch(() => null);

            if (res.ok && !res.redirected && json) {
                if (form === null || panel.contains(form)) cerrarPanel();
                await cargar(json.url ?? location.href, Boolean(json.url));
                if (json.fila) caja.querySelector(`tr[data-id="${json.fila}"]`)?.classList.add('resaltar');
                avisar(json.message);
                return null;
            }
            if (res.status === 422 && json) {
                if (form && panel.contains(form)) mostrarErrores(form, json.errors);
                return Object.values(json.errors)[0][0];
            }
            return res.status === 403 ? 'No tienes permiso para esta acción.' :
                'No se pudo guardar. Recarga la página e intenta de nuevo.';
        } catch (e) {
            return 'Sin conexión con el servidor.';
        } finally {
            enviando = false;
            guardar?.classList.remove('ocupado');
        }
    }

    function mostrarErrores(form, errores) {
        const sueltos = [];
        Object.entries(errores).forEach(([clave, textos]) => {
            const [base, ...resto] = clave.split('.');
            const campo = form.querySelector(`[name="${base}${resto.map((p) => `[${p}]`).join('')}"]:not([type="hidden"])`);
            campo ? marcar(campo, textos[0]) : sueltos.push(...textos);
        });
        const zona = form.querySelector('[data-errores]');
        zona.replaceChildren(...sueltos.map((texto) => {
            const linea = document.createElement('p');
            linea.textContent = texto;
            return linea;
        }));
        zona.classList.toggle('hidden', !sueltos.length);
        (form.querySelector('.con-error') ?? zona).scrollIntoView({ block: 'nearest' });
    }

    /** Muestra u oculta (texto vacío) el error bajo un campo. */
    function marcar(campo, texto) {
        const caja = campo.closest('[data-ensayo]') ?? campo.closest('label, div, section');
        caja.querySelector(':scope > .error-campo')?.remove();
        campo.classList.toggle('con-error', Boolean(texto));
        campo.setAttribute('aria-invalid', Boolean(texto));
        if (!texto) return;
        const error = document.createElement('p');
        error.className = 'error-campo';
        error.textContent = texto;
        caja.append(error);
    }

    function errorDe(campo, form) {
        const v = campo.validity;
        if (v.badInput) return 'Número inválido';
        if (campo.required && !campo.value.trim()) return 'Requerido';
        if (v.rangeUnderflow) return `Mínimo ${campo.min}`;
        if (v.rangeOverflow) return `Máximo ${campo.max}`;
        if (v.stepMismatch) return 'Sin decimales';
        // Solo lo nuevo o renombrado: hay ensayos repetidos antiguos que se pueden guardar.
        if (campo.closest('[data-ensayo]') && campo.value !== campo.defaultValue) {
            const nombre = campo.value.trim().toLowerCase();
            const iguales = [...form.querySelectorAll('[data-ensayos] input[maxlength]')]
                .filter((otro) => otro.value.trim().toLowerCase() === nombre);
            if (iguales.length > 1) return 'Repetido';
        }
        return '';
    }

    const campos = (form) => [...form.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]), select')];

    function validar(form) {
        campos(form).forEach((campo) => marcar(campo, errorDe(campo, form)));
        const primero = form.querySelector('.con-error');
        primero?.focus();
        return !primero;
    }

    /** Aviso corto cuando un paquete activo no se verá en inscripciones. */
    function avisarOculto() {
        const nota = hoja.querySelector('[data-oculto]');
        if (!nota) return;
        const faltan = [
            hoja.querySelector('input[name="tipos[]"]:checked') ? '' : 'tipo de laboratorio',
            Number(hoja.querySelector('input[name="max_participantes"]').value) > 0 ? '' : 'cupo',
        ].filter(Boolean);
        const visible = faltan.length && hoja.querySelector('[data-paquete-activo]').checked;
        nota.textContent = visible ? `No se verá en inscripciones: falta ${faltan.join(' y ')}` : '';
        nota.classList.toggle('hidden', !visible);
    }

    /** Sin ensayo activo no se puede marcar el paquete como activo. */
    function revisarEnsayos() {
        const activo = hoja.querySelector('[data-paquete-activo]');
        if (!activo) return;
        const marcas = [...hoja.querySelectorAll('[data-ensayos] [data-ensayo-activo]')];
        const activos = marcas.filter((m) => m.checked).length;
        hoja.querySelector('[data-resumen-ensayos]').textContent = `${activos}/${marcas.length} activos`;
        const hay = activos > 0;
        activo.disabled = !hay;
        if (!hay) activo.checked = false;
        hoja.querySelector('[data-sin-ensayo]').classList.toggle('hidden', hay);
    }

    async function accion(boton) {
        const { accion: metodo, url, datos, confirmar, desactivar } = boton.dataset;
        if (confirmar) {
            const r = await window.confirmDialog({ title: '¿Confirmar?', text: confirmar, confirmText: 'Sí, continuar' });
            if (!r.isConfirmed) return;
        }
        const cuerpo = new FormData();
        cuerpo.append('_method', metodo);
        Object.entries(JSON.parse(datos ?? '{}')).forEach(([k, v]) => cuerpo.append(k, v));

        const error = await enviar(url, cuerpo);
        if (!error) return;
        if (!desactivar) return avisar(error, 'error');

        const r = await window.confirmDialog({ title: 'No se puede eliminar', text: error, confirmText: 'Desactivar en su lugar' });
        if (!r.isConfirmed) return;
        const cambio = new FormData();
        cambio.append('_method', 'PATCH');
        cambio.append('activo', 0);
        const fallo = await enviar(desactivar, cambio);
        if (fallo) avisar(fallo, 'error');
    }

    const urlBusqueda = (form) => form.action + '?' + new URLSearchParams(new FormData(form));
    const libre = (e) => !(e.ctrlKey || e.metaKey || e.shiftKey);

    [caja, panel].forEach((raiz) => {
        raiz.addEventListener('click', async (e) => {
            const destino = e.target.closest('a[data-panel], a[data-catalogo], [data-accion], [data-cerrar], [data-quitar-fila], [data-agregar-fila]');
            if (!destino) return;

            if (destino.matches('a[data-panel]')) {
                if (!libre(e)) return;
                e.preventDefault();
                abrirPanel(destino.dataset.panel);
            } else if (destino.matches('a[data-catalogo]')) {
                if (!libre(e)) return;
                e.preventDefault();
                clearTimeout(espera);
                cargar(destino.href);
            } else if (destino.matches('[data-accion]')) {
                accion(destino);
            } else if (destino.matches('[data-cerrar]')) {
                cerrarPanel();
            } else if (destino.matches('[data-quitar-fila]')) {
                destino.closest('[data-ensayo]').remove();
                revisarEnsayos();
            } else {
                const plantilla = hoja.querySelector('[data-fila-ensayo]').innerHTML.replaceAll('__i__', Date.now());
                const lista = hoja.querySelector('[data-ensayos]');
                lista.insertAdjacentHTML('beforeend', plantilla);
                lista.lastElementChild.querySelector('input:not([type="hidden"])').focus();
                revisarEnsayos();
            }
        });

        raiz.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            if (!form.matches('[data-enviar]')) {
                clearTimeout(espera);
                return cargar(urlBusqueda(form));
            }
            if (panel.contains(form) && !validar(form)) return;
            const error = await enviar(form.action, new FormData(form), form);
            if (error && !panel.contains(form)) avisar(error, 'error');
            else if (error && form.querySelector('[data-errores]').classList.contains('hidden') && !form.querySelector('.con-error')) avisar(error, 'error');
        });
    });

    caja.addEventListener('change', (e) => {
        if (e.target.matches('[data-filtro]')) e.target.form.requestSubmit();
    });
    caja.addEventListener('input', (e) => {
        if (e.target.id !== 'buscar-catalogo') return;
        clearTimeout(espera);
        espera = setTimeout(() => cargar(urlBusqueda(e.target.form)), 300);
    });

    // Toda la fila abre el paquete, salvo sus botones o al seleccionar texto.
    caja.addEventListener('click', (e) => {
        const fila = e.target.closest('tr[data-id]');
        if (!fila || e.target.closest('a, button, input, select, label') || String(window.getSelection())) return;
        fila.querySelector('a[data-panel]')?.click();
    });

    hoja.addEventListener('input', (e) => {
        const copia = hoja.querySelector('[data-copia]');
        if (e.target.matches('[data-nombre]') && copia) copia.value = e.target.value;
        if (e.target === copia) copia.removeAttribute('data-copia');
    });
    hoja.addEventListener('change', () => {
        revisarEnsayos();
        avisarOculto();
    });
    // Un campo con error se vuelve a revisar mientras se corrige; los demás, al salir de ellos.
    const revisar = (e) => {
        const form = e.target.closest('form');
        if (!form || !campos(form).includes(e.target)) return;
        if (e.type === 'focusout' && !e.target.value) return;
        if (e.type === 'focusout' || e.target.classList.contains('con-error')) marcar(e.target, errorDe(e.target, form));
    };
    hoja.addEventListener('input', revisar);
    hoja.addEventListener('focusout', revisar);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && panel.classList.contains('abierto') && !document.querySelector('.swal2-container')) cerrarPanel();
    });
    window.addEventListener('popstate', () => cargar(location.href, false));
})();
