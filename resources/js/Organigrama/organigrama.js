import cytoscape from 'cytoscape';
import dagre from 'cytoscape-dagre';
import { subscribeAppearance } from '../lib/appearance';
import { normalizarBusqueda } from '../lib/busqueda.js';
import { temaGrafico } from './colores';
import {
    crearElementos,
    estilosGrafo,
    imagenesNodo,
    ZOOM_VISTA_REDUCIDA,
} from './organigrama-core';
import {
    actualizarRutasCompactas,
    distribuirOrganigrama,
} from './organigrama-layout';

cytoscape.use(dagre);

function element(tag, classes = '', text = '') {
    const result = document.createElement(tag);
    result.className = classes;
    result.textContent = text;
    return result;
}

function link(text, url, classes = 'text-link') {
    const result = element('a', classes, text);
    const target = new URL(url, window.location.href);
    if (
        target.origin === window.location.origin &&
        ['http:', 'https:'].includes(target.protocol)
    )
        result.href = target.href;
    return result;
}

const date = (value) =>
    value ? value.split('-').reverse().join('/') : 'Sin finalizar';

function detailField(label, value) {
    const group = element('div');
    group.append(
        element('dt', 'detail-label', label),
        element('dd', 'detail-value', value),
    );
    return group;
}

function relationsSection(title, relations) {
    const section = element('section', 'mt-6 border-t border-border pt-5');
    section.append(
        element(
            'h3',
            'text-sm font-semibold text-foreground',
            `${title} (${relations.length})`,
        ),
    );
    if (!relations.length) {
        section.append(
            element(
                'p',
                'mt-2 text-xs text-muted-foreground',
                'Sin relaciones vigentes en la fecha consultada.',
            ),
        );
        return section;
    }
    const list = element('ul', 'mt-3 space-y-4');
    for (const relation of relations) {
        const row = element('li', 'text-sm');
        row.append(
            relation.url
                ? link(relation.cargo, relation.url)
                : element(
                      'span',
                      'font-semibold text-foreground',
                      relation.cargo,
                  ),
        );
        if (relation.empleado)
            row.append(
                element('p', 'mt-1 text-sm text-foreground', relation.empleado),
            );
        row.append(
            element(
                'p',
                'mt-1 text-xs leading-relaxed text-muted-foreground',
                `${relation.departamento} · ${relation.tipo}`,
            ),
        );
        if (!relation.visible)
            row.append(
                element(
                    'p',
                    'mt-1 text-xs text-foreground',
                    'Fuera de la vista actual',
                ),
            );
        list.append(row);
    }
    section.append(list);
    return section;
}

function showDetails(container, node, referenceDate) {
    const fragment = document.createDocumentFragment();
    fragment.append(
        element('p', 'eyebrow text-green-ink', 'DETALLE DEL PUESTO'),
    );
    fragment.append(
        element(
            'h2',
            'mt-2 text-lg font-bold break-words text-foreground',
            node.cargo,
        ),
    );

    const person = element(
        'div',
        'mt-5 flex items-center gap-3 rounded-xl bg-background p-3',
    );
    if (node.fotografia_url) {
        const photo = element(
            'img',
            'h-[64px] w-[48px] shrink-0 rounded-lg object-cover',
        );
        photo.src = node.fotografia_url;
        photo.alt = `Fotografía de ${node.empleado}`;
        person.append(photo);
    }
    const personText = element('div', 'min-w-0');
    personText.append(
        element(
            'p',
            'text-xs text-muted-foreground',
            node.vacante
                ? 'Sin ocupante en esta fecha'
                : 'Ocupante en esta fecha',
        ),
    );
    personText.append(
        node.empleado_url
            ? link(
                  node.empleado,
                  node.empleado_url,
                  'text-link mt-1 block break-words text-sm',
              )
            : element(
                  'p',
                  'mt-1 text-sm font-semibold break-words text-foreground',
                  node.empleado ?? 'Vacante',
              ),
    );
    if (node.empleado_estado_actual === 'inactivo')
        personText.append(
            element(
                'p',
                'mt-1 text-xs text-muted-foreground',
                'Empleado actualmente inactivo',
            ),
        );
    person.append(personText);
    fragment.append(person);

    const info = element('dl', 'mt-5 space-y-4');
    info.append(
        detailField('Departamento', node.departamento),
        detailField('Fecha consultada', date(referenceDate)),
        detailField(
            'Estado actual del puesto',
            node.estado_actual === 'activo' ? 'Activo' : 'Inactivo',
        ),
    );
    if (node.nivel != null)
        info.append(detailField('Nivel jerárquico', `Nivel ${node.nivel}`));
    if (node.asignacion) {
        info.append(
            detailField(
                'Asignación',
                `${date(node.asignacion.fecha_inicio)} — ${date(node.asignacion.fecha_fin)}`,
            ),
        );
        info.append(
            detailField(
                'Puesto principal en esta asignación',
                node.asignacion.principal ? 'Sí' : 'No',
            ),
        );
    }
    if (node.descripcion)
        info.append(detailField('Descripción', node.descripcion));
    fragment.append(info);
    if (node.url)
        fragment.append(
            link(
                'Abrir ficha del puesto',
                node.url,
                'button-secondary mt-5 w-full',
            ),
        );
    fragment.append(
        relationsSection('Superiores', node.superiores),
        relationsSection('Subordinados', node.subordinados),
    );
    container.replaceChildren(fragment);
}

export function iniciarOrganigrama(root) {
    const canvas = root.querySelector('[data-graph-canvas]');
    if (!canvas) return null;
    const datos = JSON.parse(
        root.querySelector('[data-organigrama-datos]').textContent,
    );
    const details = root.querySelector('[data-node-details]');
    const layout = root.querySelector('[data-graph-layout]');
    const search = root.querySelector('[data-graph-search]');
    const picker = root.querySelector('[data-node-picker]');
    const status = root.querySelector('[data-search-status]');
    const graphStatus = root.querySelector('[data-graph-status]');
    const next = root.querySelector('[data-next-match]');
    const previous = root.querySelector('[data-previous-match]');
    const fullscreenButton = root.querySelector('[data-graph-fullscreen]');
    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    // Handle the wheel before Cytoscape: pan normally, zoom only with Ctrl.
    const desplazarConRueda = (event) => {
        event.preventDefault();
        event.stopImmediatePropagation();
        const unidadX =
            event.deltaMode === 1
                ? 16
                : event.deltaMode === 2
                  ? canvas.clientWidth
                  : 1;
        const unidadY =
            event.deltaMode === 1
                ? 16
                : event.deltaMode === 2
                  ? canvas.clientHeight
                  : 1;
        cy.stop();
        if (event.ctrlKey) {
            const delta = Math.max(-250, Math.min(250, event.deltaY * unidadY));
            const bounds = canvas.getBoundingClientRect();
            cy.zoom({
                level: Math.max(
                    cy.minZoom(),
                    Math.min(
                        cy.maxZoom(),
                        cy.zoom() * Math.exp(-delta * 0.002),
                    ),
                ),
                renderedPosition: {
                    x: event.clientX - bounds.left,
                    y: event.clientY - bounds.top,
                },
            });
            return;
        }
        const horizontal = event.shiftKey
            ? event.deltaX || event.deltaY
            : event.deltaX;
        cy.panBy({
            x: -horizontal * unidadX,
            y: event.shiftKey ? 0 : -event.deltaY * unidadY,
        });
    };
    canvas.addEventListener('wheel', desplazarConRueda, {
        capture: true,
        passive: false,
    });

    const tema = temaGrafico();
    const cy = cytoscape({
        container: canvas,
        elements: crearElementos(datos, tema),
        style: estilosGrafo(tema),
        layout: { name: 'preset' },
        minZoom: 0.02,
        maxZoom: 2.5,
        selectionType: 'single',
        boxSelectionEnabled: false,
        autoungrabify: root.hasAttribute('data-organigrama-publico'),
        textureOnViewport: false,
        // Supermuestreo en pantallas estándar; respetar la densidad de pantallas HiDPI.
        pixelRatio: Math.max(2, window.devicePixelRatio || 1),
    });
    const cancelarTema = subscribeAppearance(() => {
        const nuevoTema = temaGrafico();
        cy.batch(() => {
            cy.style(estilosGrafo(nuevoTema));
            cy.nodes().forEach((nodo) =>
                nodo.data(imagenesNodo(nodo.data(), nuevoTema)),
            );
        });
    });
    cy.one('destroy', cancelarTema);
    // Component API for consumers such as the forthcoming PDF export.
    root.organigrama = { cy, datos };
    let matches = [];
    let matchIndex = -1;
    let timer;
    let hoveredNode = null;
    let vistaReducida = false;

    function actualizarVistaPorZoom() {
        const reducir = cy.zoom() < ZOOM_VISTA_REDUCIDA;
        // Cambiar el estilo solo al cruzar el umbral, sin redistribuir los nodos.
        if (reducir !== vistaReducida) {
            vistaReducida = reducir;
            cy.nodes().toggleClass('vista-reducida', reducir);
        }
        root.querySelector('[data-zoom-label]').textContent =
            `${Math.round(cy.zoom() * 100)} %`;
    }

    function actualizarResaltado() {
        const node = hoveredNode ?? cy.$('node:selected').first();
        cy.batch(() => {
            cy.elements().removeClass('atenuado destacada resaltado enfocado');
            if (!node?.length) return;
            const neighborhood = node.closedNeighborhood();
            cy.elements().difference(neighborhood).addClass('atenuado');
            neighborhood.nodes().addClass('resaltado');
            neighborhood.edges().addClass('destacada');
            node.addClass('enfocado');
        });
    }

    function limpiarHover() {
        if (!hoveredNode) return;
        hoveredNode = null;
        actualizarResaltado();
    }

    function fit() {
        cy.resize();
        cy.fit(cy.elements(), 35);
        if (cy.zoom() > 1) cy.zoom(1).center();
    }

    function reorganizar() {
        limpiarHover();
        cy.resize();
        distribuirOrganigrama(cy);
        fit();
    }

    function clearSelection() {
        cy.stop();
        hoveredNode = null;
        cy.nodes().unselect();
        actualizarResaltado();
        picker.value = '';
        details.hidden = true;
        details.replaceChildren();
        layout.classList.remove('has-selection');
    }

    function selectNode(node, focus = true) {
        if (!node || !node.length) return;
        hoveredNode = null;
        cy.batch(() => {
            cy.nodes().unselect();
            node.select();
        });
        actualizarResaltado();
        picker.value = node.id();
        showDetails(details, node.data(), datos.fecha);
        details.hidden = false;
        layout.classList.add('has-selection');
        cy.resize();
        if (focus) {
            cy.stop();
            cy.animate(
                { center: { eles: node }, zoom: Math.max(cy.zoom(), 0.8) },
                { duration: reducedMotion ? 0 : 180 },
            );
        }
    }

    function updateMatchStatus() {
        const term = normalizarBusqueda(search.value);
        next.disabled = matches.length < 2;
        previous.disabled = matches.length < 2;
        status.textContent = !term
            ? 'Selecciona un puesto para ver sus detalles.'
            : !matches.length
              ? 'Sin coincidencias en los puestos visibles.'
              : `${matches.length} ${matches.length === 1 ? 'coincidencia' : 'coincidencias'} · ${matchIndex + 1} de ${matches.length}`;
    }

    function applySearch() {
        const term = normalizarBusqueda(search.value);
        cy.nodes().removeClass('coincidencia');
        clearSelection();
        matches = term
            ? cy
                  .nodes()
                  .filter((node) => node.data('busqueda').includes(term))
                  .toArray()
            : [];
        matchIndex = matches.length ? 0 : -1;
        cy.batch(() =>
            matches.forEach((node) => node.addClass('coincidencia')),
        );
        if (matches.length) selectNode(matches[0]);
        updateMatchStatus();
        const url = new URL(window.location.href);
        if (search.value.trim()) url.searchParams.set('q', search.value.trim());
        else url.searchParams.delete('q');
        window.history.replaceState(null, '', url);
    }

    function cycleMatches(step) {
        if (!matches.length) return;
        matchIndex = (matchIndex + step + matches.length) % matches.length;
        selectNode(matches[matchIndex]);
        updateMatchStatus();
    }

    cy.on('tap', 'node', (event) => selectNode(event.target));
    cy.on('tap', (event) => {
        if (event.target === cy) clearSelection();
    });
    cy.on('mouseover', 'node', (event) => {
        hoveredNode = event.target;
        actualizarResaltado();
    });
    cy.on('mouseout', 'node', (event) => {
        if (hoveredNode?.id() === event.target.id()) limpiarHover();
    });
    canvas.addEventListener('mouseleave', limpiarHover);
    cy.on('mouseover', 'edge', (event) => event.target.addClass('hover'));
    cy.on('mouseout', 'edge', (event) => event.target.removeClass('hover'));
    cy.on('dragfree', 'node', () => actualizarRutasCompactas(cy));
    cy.on('zoom', actualizarVistaPorZoom);
    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(applySearch, 160);
    });
    root.querySelector('[data-clear-search]').addEventListener('click', () => {
        clearTimeout(timer);
        search.value = '';
        applySearch();
    });
    next.addEventListener('click', () => cycleMatches(1));
    previous.addEventListener('click', () => cycleMatches(-1));
    picker.addEventListener('change', () =>
        picker.value
            ? selectNode(cy.getElementById(picker.value))
            : clearSelection(),
    );
    root.querySelector('[data-clear-selection]').addEventListener(
        'click',
        clearSelection,
    );
    root.querySelector('[data-fit]').addEventListener('click', fit);
    root.querySelector('[data-relayout]').addEventListener('click', () => {
        clearSelection();
        reorganizar();
    });
    for (const [selector, factor] of [
        ['[data-zoom-in]', 1.25],
        ['[data-zoom-out]', 0.8],
    ]) {
        root.querySelector(selector).addEventListener('click', () =>
            cy.zoom({
                level: cy.zoom() * factor,
                renderedPosition: { x: cy.width() / 2, y: cy.height() / 2 },
            }),
        );
    }

    let fullscreenFrame;
    let fullscreenActive = false;
    const actualizarPantallaCompleta = () => {
        limpiarHover();
        const active = document.fullscreenElement === layout;
        fullscreenButton.textContent = active
            ? 'Salir de pantalla completa'
            : 'Pantalla completa';
        fullscreenButton.setAttribute('aria-pressed', String(active));
        fullscreenButton.title = active
            ? 'Salir de pantalla completa (Esc)'
            : 'Ver el organigrama en pantalla completa';
        if (fullscreenActive && !active)
            fullscreenButton.focus({ preventScroll: true });
        fullscreenActive = active;
        cancelAnimationFrame(fullscreenFrame);
        fullscreenFrame = requestAnimationFrame(() => {
            cy.resize();
            const selected = cy.$(':selected');
            if (selected.length) cy.center(selected);
        });
    };
    fullscreenButton.disabled =
        !document.fullscreenEnabled || !layout.requestFullscreen;
    if (fullscreenButton.disabled)
        fullscreenButton.title =
            'Pantalla completa no disponible en este navegador';
    fullscreenButton.addEventListener('click', async () => {
        fullscreenButton.disabled = true;
        try {
            if (document.fullscreenElement === layout)
                await document.exitFullscreen();
            else await layout.requestFullscreen();
        } catch {
            graphStatus.textContent =
                'No se pudo cambiar a pantalla completa. Vuelve a intentarlo.';
        } finally {
            fullscreenButton.disabled = false;
        }
    });
    document.addEventListener('fullscreenchange', actualizarPantallaCompleta);
    const salirConEscape = (event) => {
        if (event.key === 'Escape' && document.fullscreenElement === layout) {
            event.preventDefault();
            document.exitFullscreen().catch(() => {});
        }
    };
    document.addEventListener('keydown', salirConEscape);

    reorganizar();
    actualizarVistaPorZoom();
    if (search.value.trim()) applySearch();
    if (root.dataset.nodoEnfocado) {
        selectNode(cy.getElementById(root.dataset.nodoEnfocado));
    }
    graphStatus.textContent =
        'Selecciona un puesto para consultar su información. Las flechas van del superior al subordinado.';
    root.dataset.graphReady = 'true';
    const exportButton = root.querySelector('[data-graph-export]');
    if (exportButton) exportButton.disabled = false;
    // Resizing the canvas must preserve manually positioned nodes, including
    // when the details panel opens or closes. Relayout is an explicit action.
    const observer = new ResizeObserver(() => cy.resize());
    observer.observe(canvas);
    window.addEventListener(
        'pagehide',
        () => {
            observer.disconnect();
            clearTimeout(timer);
            cancelAnimationFrame(fullscreenFrame);
            document.removeEventListener(
                'fullscreenchange',
                actualizarPantallaCompleta,
            );
            document.removeEventListener('keydown', salirConEscape);
            canvas.removeEventListener('wheel', desplazarConRueda, true);
            canvas.removeEventListener('mouseleave', limpiarHover);
            cy.destroy();
        },
        { once: true },
    );
    return cy;
}
