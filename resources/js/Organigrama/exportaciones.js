export function iniciarExportaciones() {
    const graph = document.querySelector('[data-organigrama]');
    const graphButton = graph?.querySelector('[data-graph-export]');
    const graphMode = graph?.querySelector('[data-pdf-mode]');
    const graphNodeStyle = graph?.querySelector('[data-pdf-node-style]');
    if (graphMode && graphNodeStyle) {
        const actualizarEstiloDisponible = () => {
            graphNodeStyle.disabled = graphMode.value === 'detalles';
        };
        graphMode.addEventListener('change', actualizarEstiloDisponible);
        actualizarEstiloDisponible();
    }

    graphButton?.addEventListener('click', async () => {
        const status = graph.querySelector('[data-export-status]');
        graphButton.disabled = true;
        status.textContent = 'Preparando el PDF…';
        try {
            const { datos } = graph.organigrama;
            const modo = graphMode.value;
            const estiloNodos = graphNodeStyle.value;
            const opciones = {
                formato: graph.querySelector('[data-pdf-format]').value,
                orientacion: graph.querySelector('[data-pdf-orientation]')
                    .value,
                modo,
                estiloNodos,
            };
            const { generarOrganigramaPdf } =
                await import('./organigrama-pdf.js');
            const doc = await generarOrganigramaPdf(datos, opciones);
            const sufijo =
                modo === 'detalles'
                    ? '-detalles'
                    : modo === 'ambos'
                      ? '-con-detalles'
                      : '';
            const sufijoNodos =
                modo !== 'detalles' && estiloNodos === 'simplificados'
                    ? '-nodos-simplificados'
                    : '';
            await doc.save(
                `organigrama-${datos.fecha}${datos.departamento ? '-departamento-' + datos.departamento.id : ''}${datos.nivel != null ? '-hasta-nivel-' + datos.nivel : ''}${sufijo}${sufijoNodos}.pdf`,
                { returnPromise: true },
            );
            status.textContent = `PDF descargado · ${doc.getNumberOfPages()} ${doc.getNumberOfPages() === 1 ? 'página' : 'páginas'}.`;
        } catch (error) {
            status.textContent =
                'No se pudo generar el PDF. Vuelve a intentarlo.';
            console.error('Error al exportar el organigrama:', error);
        } finally {
            graphButton.disabled = false;
        }
    });

    const calendar = document.querySelector('[data-calendario]');
    const buttons = calendar?.querySelectorAll('[data-calendar-export]') ?? [];
    for (const button of buttons)
        button.addEventListener('click', async () => {
            const status = calendar.querySelector('[data-export-status]');
            const distribucion =
                button.dataset.calendarExport === 'anual'
                    ? (calendar.querySelector('[data-calendar-pdf-layout]')
                          ?.value ?? 'mes_por_pagina')
                    : 'mes_por_pagina';
            buttons.forEach((item) => {
                item.disabled = true;
            });
            status.textContent = 'Preparando el calendario PDF…';
            try {
                const response = await fetch(button.dataset.url, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok)
                    throw new Error(
                        `No se pudo consultar el calendario (${response.status}).`,
                    );
                const datos = await response.json();
                const { generarCalendarioPdf } =
                    await import('./calendario-pdf.js');
                const doc = await generarCalendarioPdf(datos, { distribucion });
                await doc.save(
                    `cumpleanos-${datos.anio}${datos.vista === 'mensual' ? '-' + String(datos.mes).padStart(2, '0') : '-anual'}${datos.departamento ? '-departamento-' + datos.departamento.id : ''}.pdf`,
                    { returnPromise: true },
                );
                status.textContent = `PDF descargado · ${doc.getNumberOfPages()} ${doc.getNumberOfPages() === 1 ? 'página' : 'páginas'}.`;
            } catch (error) {
                status.textContent =
                    'No se pudo generar el calendario PDF. Vuelve a intentarlo.';
                console.error('Error al exportar el calendario:', error);
            } finally {
                buttons.forEach((item) => {
                    item.disabled = false;
                });
            }
        });
}
