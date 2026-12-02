import { iniciarExportaciones } from './exportaciones';
import { iniciarCalendarioMensual } from './calendario';
import { iniciarCombobox } from './combobox';
import { iniciarFormularioEmpleado } from './empleado-form';
import {
    getAppearance,
    initializeTheme,
    isAppearance,
    subscribeAppearance,
    updateAppearance,
} from '../lib/appearance';

initializeTheme();
document.querySelectorAll('[data-appearance-select]').forEach((select) => {
    select.value = getAppearance();
    subscribeAppearance(() => {
        select.value = getAppearance();
    });
    select.addEventListener('change', () => {
        if (isAppearance(select.value)) updateAppearance(select.value);
    });
});

iniciarExportaciones();
document.querySelectorAll('[data-combobox]').forEach(iniciarCombobox);
iniciarFormularioEmpleado();
document.querySelector('[data-calendario]')?.addEventListener(
    'error',
    (event) => {
        if (event.target.matches('[data-calendar-avatar]'))
            event.target.hidden = true;
    },
    true,
);
const calendarioMensual = document.querySelector('[data-monthly-calendar]');
if (calendarioMensual) iniciarCalendarioMensual(calendarioMensual);

const organigrama = document.querySelector('[data-organigrama]');
if (organigrama?.querySelector('[data-graph-canvas]')) {
    import('./organigrama')
        .then(({ iniciarOrganigrama }) => iniciarOrganigrama(organigrama))
        .catch((error) => {
            const status = organigrama.querySelector('[data-graph-status]');
            status.textContent =
                'No se pudo cargar el organigrama. Vuelve a cargar la página e inténtalo de nuevo.';
            status.setAttribute('role', 'alert');
            console.error('Error al cargar el organigrama:', error);
        });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    const message =
        form.dataset.confirm ||
        (form.querySelector('[name="eliminar_fotografia"]:checked')
            ? '¿Retirar la fotografía actual del empleado?'
            : null);

    if (message && !window.confirm(message)) event.preventDefault();
});

const navigation = document.querySelector('[data-mobile-navigation]');

if (navigation) {
    document
        .querySelector('[data-open-navigation]')
        ?.addEventListener('click', () => {
            navigation.showModal();
        });

    navigation
        .querySelector('[data-close-navigation]')
        ?.addEventListener('click', () => {
            navigation.close();
        });

    navigation.addEventListener('click', (event) => {
        if (event.target !== navigation) return;

        const bounds = navigation.getBoundingClientRect();
        const outside =
            event.clientX < bounds.left ||
            event.clientX > bounds.right ||
            event.clientY < bounds.top ||
            event.clientY > bounds.bottom;

        if (outside) navigation.close();
    });
}
