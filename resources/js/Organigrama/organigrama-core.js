import { COLORES_RELACIONES, TEMA } from './colores.js';
import { normalizarBusqueda } from './busqueda.js';

export { normalizarBusqueda };

export const OPCIONES_DAGRE = {
    name: 'dagre', rankDir: 'TB', nodeSep: 64, rankSep: 108, edgeSep: 28,
    ranker: 'network-simplex', fit: false, animate: false,
    nodeDimensionsIncludeLabels: false, useDagreEdgeControlPoints: true,
};


export const ANCHO_NODO = 320;
export const ALTO_NODO = 150;
export const ZOOM_VISTA_REDUCIDA = 0.4;

// Mayor resolución de origen sin cambiar las dimensiones visuales del nodo.
const ESCALA_SVG = 4;


const PALETA = [
    TEMA.greenDark,
    TEMA.primary,
    TEMA.secondary,
    TEMA.dark,
    TEMA.greenLight,
    TEMA.yellowLight,
];

function recortar(value, limit) {
    const characters = Array.from(String(value ?? ''));
    return characters.length > limit ? characters.slice(0, limit - 1).join('') + '…' : characters.join('');
}

export function inicialesEmpleado(nombre) {
    const words = String(nombre ?? '').trim().split(/\s+/).filter(Boolean);
    const initials = words.length ? Array.from(words[0])[0] + (words.length > 1 ? Array.from(words.at(-1))[0] : '') : '—';
    return initials.toLocaleUpperCase('es');
}

export function avatarSvg(nombre) {
    const safe = inicialesEmpleado(nombre).replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&apos;' })[character]);
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${48 * ESCALA_SVG}" height="${48 * ESCALA_SVG}" viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="${nombre ? TEMA.greenSelected : TEMA.yellowSoft}"/><text x="24" y="25" dominant-baseline="middle" text-anchor="middle" font-family="Segoe UI, sans-serif" font-size="17" font-weight="600" fill="${TEMA.greenInk}">${safe}</text></svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
}



function colorDepartamento(departamento) {
    const nombre = String(departamento ?? '');
    const indice = [...nombre].reduce(
        (suma, letra) => suma + letra.codePointAt(0),
        0
    );

    return PALETA[indice % PALETA.length];
}

// Apariencia compartida por las tarjetas en pantalla y la exportación PDF.
export function aparienciaNodo(nodo) {
    const inactivo = nodo.estado_actual === 'inactivo';
    return {
        colorDepartamento: colorDepartamento(nodo.departamento),
        fondo: nodo.vacante ? TEMA.yellowSoft : TEMA.white,
        borde: inactivo ? TEMA.muted : nodo.vacante ? TEMA.yellowLight : TEMA.border,
        bordeDiscontinuo: nodo.vacante || inactivo,
        estado: nodo.vacante ? 'VACANTE' : inactivo ? 'INACTIVO' : nodo.estado_actual === 'activo' ? 'ACTIVO' : '',
        fondoEstado: nodo.vacante ? TEMA.yellowSoft : inactivo ? TEMA.background : TEMA.greenSoft,
        textoEstado: nodo.vacante ? TEMA.dark : inactivo ? TEMA.muted : TEMA.greenInk,
    };
}

// Evita que caracteres especiales rompan el SVG
function escaparSvg(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&apos;');
}

function crearFranjaSvg(nodo) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${ANCHO_NODO * ESCALA_SVG}" height="${ALTO_NODO * ESCALA_SVG}" viewBox="0 0 ${ANCHO_NODO} ${ALTO_NODO}">
        <rect width="${ANCHO_NODO}" height="6" fill="${colorDepartamento(nodo.departamento)}" />
    </svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
}

function crearTarjetaSvg(nodo) {
    const { colorDepartamento: color, estado, fondoEstado, textoEstado } = aparienciaNodo(nodo);

    const cargo = escaparSvg(recortar(nodo.cargo, 38));
    const empleado = escaparSvg(
        recortar(nodo.empleado ?? 'Puesto vacante', 29)
    );
    const departamento = escaparSvg(
        recortar(nodo.departamento ?? 'Sin departamento', 35)
    );
    const etiquetaEstado = estado ? `
        <line x1="16" y1="112" x2="304" y2="112"
              stroke="${TEMA.border}" stroke-width="1" />
        <rect x="222" y="122"
              width="82" height="20" rx="10"
              fill="${fondoEstado}" />
        <text x="263" y="135.5"
              font-size="10" font-weight="600"
              text-anchor="middle"
              fill="${textoEstado}">${estado}</text>
    ` : '';

    const svg = `
    <?xml version="1.0" encoding="UTF-8"?>
    <!DOCTYPE svg>
    <svg xmlns="http://www.w3.org/2000/svg"
         width="${ANCHO_NODO * ESCALA_SVG}" height="${ALTO_NODO * ESCALA_SVG}"
         viewBox="0 0 ${ANCHO_NODO} ${ALTO_NODO}">

        <!-- Franja identificadora del departamento -->
        <rect width="320" height="6"
              fill="${color}" />

        <!-- Nombre del cargo -->
        <text x="16" y="30"
              font-family="Segoe UI, Arial, sans-serif"
              font-size="14" font-weight="600"
              fill="${TEMA.dark}">${cargo}</text>

        <!-- Fondo del avatar -->
        <rect x="16" y="50" width="48" height="48"
              rx="9" fill="${TEMA.border}" />

        <!-- Nombre del empleado -->
        <text x="78" y="68"
              font-family="Segoe UI, Arial, sans-serif"
              font-size="13" font-weight="600"
              fill="${TEMA.dark}">${empleado}</text>

        <!-- Departamento -->
        <text x="78" y="88"
              font-family="Segoe UI, Arial, sans-serif"
              font-size="11"
              fill="${TEMA.muted}">${departamento}</text>

        <!-- Estado -->
        ${etiquetaEstado}
    </svg>`;

    return 'data:image/svg+xml;charset=utf-8,' +
        encodeURIComponent(svg.trim());
}



export function crearElementos(datos) {
    return [
        ...datos.nodos.map(nodo => ({
            group: 'nodes',
            data: {
                ...nodo,

                label: `${recortar(nodo.cargo, 46)}\n${recortar(nodo.empleado ?? 'Vacante', 44)}\n${recortar(nodo.departamento, 42)}${nodo.estado_actual === 'inactivo' ? '\nInactivo hoy' : ''}`,
                etiquetaReducida: `${recortar(nodo.cargo, 38)}\n${recortar(nodo.empleado ?? 'Puesto vacante', 44)}`,

                // Nuevo diseño SVG
                tarjetaSvg: crearTarjetaSvg(nodo),
                franjaSvg: crearFranjaSvg(nodo),

                // Fotografía o avatar predeterminado
                imagen: nodo.fotografia_url ||
                    avatarSvg(nodo.empleado),

                // Mantener funcionalidad de búsqueda
                busqueda: normalizarBusqueda(
                    `${nodo.cargo} ${nodo.empleado ?? 'Vacante'} ${nodo.departamento}`
                ),
            },
            classes: [
                nodo.vacante ? 'vacante' : '',
                nodo.estado_actual === 'inactivo'
                    ? 'inactivo'
                    : '',
            ].filter(Boolean).join(' '),
        })),

        ...datos.conexiones.map(arista => ({
            group: 'edges',
            data: { ...arista },
            selectable: false,
        })),
    ];
}


export const ESTILOS_GRAFO = [

    {
        selector: 'node',
        style: {
            'shape': 'round-rectangle',
            'width': ANCHO_NODO,
            'height': ALTO_NODO,
            'background-color': TEMA.white,

            'border-width': 1.5,
            'border-color': TEMA.border,
            'background-image': ele => [
                ele.data('tarjetaSvg'),
                ele.data('imagen'),
            ],


            'background-fit': ['none', 'none'],
            'background-repeat': ['no-repeat', 'no-repeat'],
            'background-width': ['100%', '48px'],
            'background-height': ['100%', '64px'],
            'background-position-x': ['50%', '16px'],
            'background-position-y': ['50%', '40px'],

            'background-image-crossorigin': [
                'anonymous',
                'anonymous',
            ],

            'label': '',
            'overlay-opacity': 0,
            'transition-property':
                'border-color, border-width, background-color',
            'transition-duration': '180ms',
        }
    },

    {
        selector: 'node.vista-reducida',
        style: {
            'background-image': 'data(franjaSvg)',
            'label': 'data(etiquetaReducida)',
            'font-family': 'Segoe UI, Arial, sans-serif',
            'font-size': 25,
            'font-weight': 600,
            'line-height': 1.25,
            'color': TEMA.dark,
            'text-valign': 'center',
            'text-halign': 'center',
            'text-justification': 'center',
            'text-wrap': 'wrap',
            'text-overflow-wrap': 'anywhere',
            'text-max-width': ANCHO_NODO - 32,
        },
    },

    { selector: 'node.vacante', style: { 'background-color': TEMA.yellowSoft, 'border-color': TEMA.yellowLight, 'border-style': 'dashed' } },
    { selector: 'node.inactivo', style: { 'border-style': 'dashed', 'border-color': TEMA.muted } },
    { selector: 'node.coincidencia', style: { 'border-width': 3, 'border-color': TEMA.primary } },
    {
        selector: 'node.resaltado', style: {
            'border-width': 2.5, 'border-color': TEMA.greenDark, 'background-color': TEMA.greenSoft,
            'underlay-color': TEMA.greenLight, 'underlay-opacity': 0.18,
            'underlay-padding': 7, 'underlay-shape': 'round-rectangle',
        }
    },
    { selector: 'node.enfocado', style: { 'border-width': 3.5, 'border-color': TEMA.greenDark, 'background-color': TEMA.greenSelected, 'underlay-opacity': 0.3 } },
    { selector: 'node.resaltado.vacante', style: { 'border-color': TEMA.primary, 'background-color': TEMA.yellowSoft, 'underlay-color': TEMA.yellowLight } },
    { selector: 'node:selected', style: { 'border-width': 3.5, 'border-color': TEMA.greenDark, 'background-color': TEMA.greenSoft } },
    {
        selector: 'edge', style: {
            'width': 1.8, 'curve-style': 'bezier', 'target-arrow-shape': 'triangle',
            'line-color': COLORES_RELACIONES.directa, 'target-arrow-color': COLORES_RELACIONES.directa, 'arrow-scale': 1,
            'opacity': 0.75, 'overlay-opacity': 0,
        }
    },
    { selector: 'edge[tipo = "funcional"]', style: { 'line-style': 'dashed', 'line-color': COLORES_RELACIONES.funcional, 'target-arrow-color': COLORES_RELACIONES.funcional } },
    { selector: 'edge[tipo = "proyecto"]', style: { 'line-style': 'dotted', 'line-color': COLORES_RELACIONES.proyecto, 'target-arrow-color': COLORES_RELACIONES.proyecto } },
    {
        selector: 'edge.compacta', style: {
            'curve-style': 'segments', 'edge-distances': 'node-position',
            'segment-weights': 'data(pesosSegmentos)', 'segment-distances': 'data(distanciasSegmentos)',
            'source-endpoint': '0% 50%', 'target-endpoint': '0% -50%',
        }
    },
    { selector: 'edge.compacta.ascendente', style: { 'source-endpoint': '0% -50%', 'target-endpoint': '0% 50%' } },
    { selector: 'edge.compacta.lateral', style: { 'source-endpoint': '0% -50%', 'target-endpoint': '0% -50%' } },
    { selector: 'edge.destacada', style: { 'width': 3, 'opacity': 1 } },
    { selector: '.atenuado', style: { 'opacity': 1 } },
    {
        selector: 'edge.hover', style: {
            'label': 'data(etiqueta)', 'font-size': 11, 'color': TEMA.dark,
            'text-background-color': TEMA.white, 'text-background-opacity': 1, 'text-background-padding': 5,
        }
    },
];
