import { normalizarBusqueda } from '../lib/busqueda.js';

export function iniciarCombobox(contenedor) {
    const select = contenedor.querySelector('select');
    const control = contenedor.querySelector('[data-combobox-control]');
    const input = control.querySelector('input');
    const menu = control.querySelector('[data-combobox-menu]');
    const lista = menu.querySelector('[role="listbox"]');
    const sinResultados = menu.querySelector('[data-combobox-empty]');
    const seleccion = contenedor.querySelector('[data-combobox-selection]');
    const resumen = seleccion?.querySelector('[data-combobox-summary]');
    const limpiar = seleccion?.querySelector('[data-combobox-clear]');
    const placeholder = input.placeholder;
    const requerido = select.required;
    const multiple = select.multiple;
    const opciones = Array.from(select.options)
        .filter(
            (opcion) =>
                !opcion.disabled &&
                !opcion.hidden &&
                (opcion.value || !requerido),
        )
        .map((opcion, indice) => {
            const fila = document.createElement('li');
            fila.id = lista.id + '-' + indice;
            fila.dataset.valor = opcion.value;
            fila.className =
                'cursor-pointer wrap-anywhere rounded-md px-3 py-2 text-sm hover:bg-green-soft aria-selected:bg-green-soft aria-selected:font-semibold data-activa:bg-green-soft/70 data-activa:outline-1 data-activa:-outline-offset-1 data-activa:outline-green-dark';
            fila.setAttribute('role', 'option');
            fila.textContent = opcion.label;
            return { fila, opcion, texto: normalizarBusqueda(opcion.label) };
        });
    lista.append(...opciones.map(({ fila }) => fila));

    let visibles = [];
    let activa = null;

    function actualizarSeleccion() {
        for (const { fila, opcion } of opciones) {
            fila.setAttribute('aria-selected', String(opcion.selected));
        }
        input.setCustomValidity(
            requerido && !select.value
                ? 'Selecciona una opción de la lista.'
                : '',
        );

        if (seleccion) {
            const nombres = Array.from(
                select.selectedOptions,
                ({ label }) => label,
            );
            resumen.textContent = nombres.join(', ') || 'Sin selección';
            limpiar.hidden = nombres.length === 0;
        }
    }

    function destacar(fila, desplazar = false) {
        activa?.removeAttribute('data-activa');
        activa = fila ?? null;
        if (!activa) {
            input.removeAttribute('aria-activedescendant');
            return;
        }

        activa.setAttribute('data-activa', '');
        input.setAttribute('aria-activedescendant', activa.id);
        if (desplazar) {
            const arriba = activa.offsetTop;
            const abajo = arriba + activa.offsetHeight;
            if (arriba < menu.scrollTop) menu.scrollTop = arriba;
            else if (abajo > menu.scrollTop + menu.clientHeight)
                menu.scrollTop = abajo - menu.clientHeight;
        }
    }

    function filtrar(busqueda) {
        const palabras = normalizarBusqueda(busqueda)
            .split(/\s+/)
            .filter(Boolean);
        visibles = opciones
            .filter(({ fila, texto }) => {
                fila.hidden = !palabras.every((palabra) =>
                    texto.includes(palabra),
                );
                return !fila.hidden;
            })
            .map(({ fila }) => fila);
        sinResultados.hidden = visibles.length > 0;
        menu.scrollTop = 0;
        destacar(
            palabras.length
                ? visibles[0]
                : visibles.find(
                      (fila) =>
                          fila.dataset.valor &&
                          fila.getAttribute('aria-selected') === 'true',
                  ),
            true,
        );
    }

    function abrir() {
        if (!menu.hidden) return;
        menu.hidden = false;
        input.placeholder = 'Escribe para buscar…';
        input.setAttribute('aria-expanded', 'true');
        filtrar('');
        input.select();
    }

    function cerrar() {
        menu.hidden = true;
        input.placeholder = placeholder;
        input.value =
            !multiple && select.value ? select.selectedOptions[0].label : '';
        input.setAttribute('aria-expanded', 'false');
        actualizarSeleccion();
        destacar(null);
    }

    function elegir(fila) {
        const opcion = opciones.find((item) => item.fila === fila)?.opcion;
        if (!opcion) return;

        const anterior = opcion.selected;
        opcion.selected = !multiple || !anterior;

        if (multiple) {
            destacar(fila);
        } else {
            cerrar();
            input.select();
        }

        if (opcion.selected !== anterior) {
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    input.addEventListener('focus', abrir);
    input.addEventListener('click', abrir);
    input.addEventListener('input', () => {
        abrir();
        filtrar(input.value);
    });
    input.addEventListener('blur', cerrar);
    input.addEventListener('keydown', (event) => {
        if (event.isComposing) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            abrir();
            const actual = visibles.indexOf(activa);
            const destino =
                event.key === 'ArrowDown'
                    ? Math.min(actual + 1, visibles.length - 1)
                    : actual < 0
                      ? visibles.length - 1
                      : Math.max(actual - 1, 0);
            destacar(visibles[destino], true);
        } else if (event.key === 'Enter' && !menu.hidden) {
            event.preventDefault();
            if (activa) elegir(activa);
        } else if (event.key === 'Escape' && !menu.hidden) {
            event.preventDefault();
            cerrar();
        }
    });

    lista.addEventListener('mousedown', (event) => event.preventDefault());
    lista.addEventListener('click', (event) => {
        const fila = event.target.closest('[role="option"]');
        if (fila) elegir(fila);
    });
    select.addEventListener('change', multiple ? actualizarSeleccion : cerrar);
    select.form?.addEventListener('reset', () => requestAnimationFrame(cerrar));
    limpiar?.addEventListener('click', () => {
        select.selectedIndex = -1;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        input.focus();
    });

    for (const label of select.labels) label.htmlFor = input.id;
    input.disabled = select.disabled;
    input.required = requerido;
    select.required = false;
    select.hidden = true;
    control.hidden = false;
    if (seleccion) seleccion.hidden = false;
    cerrar();
}
