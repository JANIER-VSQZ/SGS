function siguienteIndice(list) {
    return (
        1 +
        Math.max(
            list.children.length - 1,
            ...Array.from(list.children, (item) => {
                const index = Number(item.dataset.repeaterIndex);
                return Number.isSafeInteger(index) ? index : -1;
            }),
        )
    );
}

function sustituirIndice(fragment, token, index) {
    const attributes = [
        'name',
        'id',
        'for',
        'aria-describedby',
        'data-repeater-index',
    ];
    fragment
        .querySelectorAll(
            '[name], [id], [for], [aria-describedby], [data-repeater-index]',
        )
        .forEach((element) => {
            for (const attribute of attributes) {
                const value = element.getAttribute(attribute);
                if (value?.includes(token))
                    element.setAttribute(
                        attribute,
                        value.replaceAll(token, String(index)),
                    );
            }
        });
    fragment
        .querySelectorAll('template')
        .forEach((template) => sustituirIndice(template.content, token, index));
}

function iniciarTelefonosContacto(contacto) {
    const list = contacto.querySelector('[data-contact-phone-list]');
    const template = contacto.querySelector('[data-contact-phone-template]');
    const add = contacto.querySelector('[data-contact-phone-add]');
    let nextIndex = siguienteIndice(list);

    add.addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        sustituirIndice(fragment, '__PHONE__', nextIndex++);
        const input = fragment.querySelector('input[type="tel"]');
        list.append(fragment);
        input.focus();
    });

    list.addEventListener('click', (event) => {
        const row = event.target
            .closest('[data-contact-phone-remove]')
            ?.closest('[data-contact-phone-row]');
        if (row) {
            row.remove();
            add.focus();
        }
    });

    list.addEventListener('change', (event) => {
        if (!event.target.matches('[data-contact-phone-primary]:checked'))
            return;
        list.querySelectorAll('[data-contact-phone-primary]:checked').forEach(
            (input) => {
                if (input !== event.target) input.checked = false;
            },
        );
    });
}

function iniciarResidencia(residencia) {
    const departamento = residencia.querySelector('[data-departamento-select]');
    const municipio = residencia.querySelector('[data-municipio-select]');

    const actualizarMunicipios = () => {
        const departamentoId = departamento.value;
        const departamentoActual =
            municipio.selectedOptions[0]?.dataset.departamento;
        if (
            departamentoActual &&
            departamentoId &&
            departamentoActual !== departamentoId
        )
            municipio.value = '';

        for (const option of municipio.options) {
            const coincide =
                !departamentoId ||
                !option.dataset.departamento ||
                option.dataset.departamento === departamentoId;
            option.hidden = !coincide;
            option.disabled = !coincide;
        }
    };

    departamento.addEventListener('change', () => {
        if (!departamento.value) municipio.value = '';
        actualizarMunicipios();
    });
    municipio.addEventListener('change', () => {
        const departamentoId =
            municipio.selectedOptions[0]?.dataset.departamento;
        if (departamentoId) departamento.value = departamentoId;
        actualizarMunicipios();
    });
    actualizarMunicipios();
}

export function iniciarFormularioEmpleado(root = document) {
    root.querySelectorAll('[data-contacto-emergencia]').forEach(
        iniciarTelefonosContacto,
    );
    root.querySelectorAll('[data-residencia-selects]').forEach(
        iniciarResidencia,
    );

    root.querySelectorAll('[data-repeater-add]').forEach((button) => {
        const key = button.dataset.repeaterAdd;
        const list = root.querySelector(`[data-repeater-list="${key}"]`);
        const template = root.querySelector(
            `template[data-repeater-template="${key}"]`,
        );
        const limit = key === 'contactos_emergencia' ? 2 : 10;
        if (!list || !template) return;
        let nextIndex = siguienteIndice(list);

        const refresh = () => {
            button.disabled = list.children.length >= limit;
            button.setAttribute(
                'aria-disabled',
                button.disabled ? 'true' : 'false',
            );
        };

        button.addEventListener('click', () => {
            if (list.children.length >= limit) return;
            const fragment = template.content.cloneNode(true);
            sustituirIndice(fragment, '__INDEX__', nextIndex++);
            fragment
                .querySelectorAll('[data-contacto-emergencia]')
                .forEach(iniciarTelefonosContacto);
            fragment
                .querySelectorAll('[data-residencia-selects]')
                .forEach(iniciarResidencia);
            list.append(fragment);
            refresh();
        });

        list.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-repeater-remove]');
            if (!remove) return;
            remove.closest('[data-repeater-item]')?.remove();
            refresh();
        });

        refresh();
    });
}
