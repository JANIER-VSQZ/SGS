import { normalizarBusqueda } from './busqueda.js';

export function iniciarCombobox(contenedor) {
    const select = contenedor.querySelector('select');
    const control = contenedor.querySelector('[data-combobox-control]');
    const input = control.querySelector('input');
    const menu = control.querySelector('[data-combobox-menu]');
    const lista = menu.querySelector('[role="listbox"]');
    const sinResultados = menu.querySelector('[data-combobox-empty]');
    const placeholder = input.placeholder;
    const requerido = select.required;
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
                'cursor-pointer break-words rounded-md px-3 py-2 text-sm hover:bg-green-soft aria-selected:bg-green-soft';
            fila.setAttribute('role', 'option');
            fila.setAttribute('aria-selected', 'false');
            fila.textContent = opcion.label;
            return { fila, texto: normalizarBusqueda(opcion.label) };
        });
    lista.append(...opciones.map(({ fila }) => fila));

    let visibles = [];
    let activa = null;

    function destacar(fila, desplazar = false) {
        activa?.setAttribute('aria-selected', 'false');
        activa = fila ?? null;
        if (!activa) {
            input.removeAttribute('aria-activedescendant');
            return;
        }

        activa.setAttribute('aria-selected', 'true');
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
                          select.value && fila.dataset.valor === select.value,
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
        input.value = select.value ? select.selectedOptions[0].label : '';
        input.setAttribute('aria-expanded', 'false');
        input.setCustomValidity(
            requerido && !select.value
                ? 'Selecciona una opción de la lista.'
                : '',
        );
        destacar(null);
    }

    function elegir(fila) {
        const anterior = select.value;
        select.value = fila.dataset.valor;
        cerrar();
        input.select();
        if (select.value !== anterior)
            select.dispatchEvent(new Event('change', { bubbles: true }));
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
    select.addEventListener('change', cerrar);
    select.form?.addEventListener('reset', () => requestAnimationFrame(cerrar));

    for (const label of select.labels) label.htmlFor = input.id;
    input.disabled = select.disabled;
    input.required = requerido;
    select.required = false;
    select.hidden = true;
    control.hidden = false;
    cerrar();
}
