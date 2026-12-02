import { coloresRelaciones, TEMA } from './colores.js';
import { normalizarBusqueda } from './busqueda.js';

export { normalizarBusqueda };

export const OPCIONES_DAGRE = {
    name: 'dagre',
    rankDir: 'TB',
    nodeSep: 64,
    rankSep: 108,
    edgeSep: 28,
    ranker: 'network-simplex',
    fit: false,
    animate: false,
    nodeDimensionsIncludeLabels: false,
    useDagreEdgeControlPoints: true,
};

export const ANCHO_NODO = 320;
export const ALTO_NODO = 150;
export const ZOOM_VISTA_REDUCIDA = 0.4;

// Mayor resolución de origen sin cambiar las dimensiones visuales del nodo.
const ESCALA_SVG = 4;

function recortar(value, limit) {
    const characters = Array.from(String(value ?? ''));
    return characters.length > limit
        ? characters.slice(0, limit - 1).join('') + '…'
        : characters.join('');
}

export function inicialesEmpleado(nombre) {
    const words = String(nombre ?? '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    const initials = words.length
        ? Array.from(words[0])[0] +
          (words.length > 1 ? Array.from(words.at(-1))[0] : '')
        : '—';
    return initials.toLocaleUpperCase('es');
}

function avatarSvg(nombre, tema) {
    const safe = inicialesEmpleado(nombre).replace(
        /[&<>"']/g,
        (character) =>
            ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&apos;',
            })[character],
    );
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${48 * ESCALA_SVG}" height="${48 * ESCALA_SVG}" viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="${nombre ? tema.greenSelected : tema.yellowSoft}"/><text x="24" y="25" dominant-baseline="middle" text-anchor="middle" font-family="Segoe UI, sans-serif" font-size="17" font-weight="600" fill="${tema.greenInk}">${safe}</text></svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
}

function colorDepartamento(departamento, tema) {
    const paleta = [
        tema.greenDark,
        tema.primary,
        tema.secondary,
        tema.dark,
        tema.greenLight,
        tema.yellowLight,
    ];
    const nombre = String(departamento ?? '');

    let indice = 0;

    for (const letra of nombre) {
        indice += letra.codePointAt(0);
    }

    return paleta[indice % paleta.length];
}

// Apariencia compartida por las tarjetas en pantalla y la exportación PDF.
export function aparienciaNodo(nodo, tema = TEMA) {
    const inactivo = nodo.estado_actual === 'inactivo';
    return {
        colorDepartamento: colorDepartamento(nodo.departamento, tema),
        fondo: nodo.vacante ? tema.yellowSoft : tema.white,
        borde: inactivo
            ? tema.muted
            : nodo.vacante
              ? tema.yellowLight
              : tema.border,
        bordeDiscontinuo: nodo.vacante || inactivo,
        estado: nodo.vacante
            ? 'VACANTE'
            : inactivo
              ? 'INACTIVO'
              : nodo.estado_actual === 'activo'
                ? 'ACTIVO'
                : '',
        fondoEstado: nodo.vacante
            ? tema.yellowSoft
            : inactivo
              ? tema.background
              : tema.greenSoft,
        textoEstado: nodo.vacante
            ? tema.dark
            : inactivo
              ? tema.muted
              : tema.greenInk,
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

function crearFranjaSvg(nodo, tema) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${ANCHO_NODO * ESCALA_SVG}" height="${ALTO_NODO * ESCALA_SVG}" viewBox="0 0 ${ANCHO_NODO} ${ALTO_NODO}">
        <rect width="${ANCHO_NODO}" height="6" fill="${colorDepartamento(nodo.departamento, tema)}" />
    </svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
}

function crearTarjetaSvg(nodo, tema) {
    const {
        colorDepartamento: color,
        estado,
        fondoEstado,
        textoEstado,
    } = aparienciaNodo(nodo, tema);

    const cargo = escaparSvg(recortar(nodo.cargo, 38));
    const empleado = escaparSvg(
        recortar(nodo.empleado ?? 'Puesto vacante', 29),
    );
    const departamento = escaparSvg(
        recortar(nodo.departamento ?? 'Sin departamento', 35),
    );
    const etiquetaEstado = estado
        ? `
        <line x1="16" y1="112" x2="304" y2="112"
              stroke="${tema.border}" stroke-width="1" />
        <rect x="222" y="122"
              width="82" height="20" rx="10"
              fill="${fondoEstado}" />
        <text x="263" y="135.5"
              font-size="10" font-weight="600"
              text-anchor="middle"
              fill="${textoEstado}">${estado}</text>
    `
        : '';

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
              fill="${tema.dark}">${cargo}</text>

        <!-- Fondo del avatar -->
        <rect x="16" y="50" width="48" height="48"
              rx="9" fill="${tema.border}" />

        <!-- Nombre del empleado -->
        <text x="78" y="68"
              font-family="Segoe UI, Arial, sans-serif"
              font-size="13" font-weight="600"
              fill="${tema.dark}">${empleado}</text>

        <!-- Departamento -->
        <text x="78" y="88"
              font-family="Segoe UI, Arial, sans-serif"
              font-size="11"
              fill="${tema.muted}">${departamento}</text>

        <!-- Estado -->
        ${etiquetaEstado}
    </svg>`;

    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg.trim());
}

export function imagenesNodo(nodo, tema) {
    return {
        tarjetaSvg: crearTarjetaSvg(nodo, tema),
        franjaSvg: crearFranjaSvg(nodo, tema),
        imagen: nodo.fotografia_url || avatarSvg(nodo.empleado, tema),
    };
}

export function crearElementos(datos, tema) {
    return [
        ...datos.nodos.map((nodo) => ({
            group: 'nodes',
            data: {
                ...nodo,

                label: `${recortar(nodo.cargo, 46)}\n${recortar(nodo.empleado ?? 'Vacante', 44)}\n${recortar(nodo.departamento, 42)}${nodo.estado_actual === 'inactivo' ? '\nInactivo hoy' : ''}`,
                etiquetaReducida: `${recortar(nodo.cargo, 38)}\n${recortar(nodo.empleado ?? 'Puesto vacante', 44)}`,

                ...imagenesNodo(nodo, tema),

                // Mantener funcionalidad de búsqueda
                busqueda: normalizarBusqueda(
                    `${nodo.cargo} ${nodo.empleado ?? 'Vacante'} ${nodo.departamento}`,
                ),
            },
            classes: [
                nodo.vacante ? 'vacante' : '',
                nodo.estado_actual === 'inactivo' ? 'inactivo' : '',
            ]
                .filter(Boolean)
                .join(' '),
        })),

        ...datos.conexiones.map((arista) => ({
            group: 'edges',
            data: { ...arista },
            selectable: false,
        })),
    ];
}

export function estilosGrafo(tema) {
    const relaciones = coloresRelaciones(tema);

    return [
        {
            selector: 'node',
            style: {
                shape: 'round-rectangle',
                width: ANCHO_NODO,
                height: ALTO_NODO,
                'background-color': tema.white,

                'border-width': 1.5,
                'border-color': tema.border,
                'background-image': (ele) => [
                    ele.data('tarjetaSvg'),
                    ele.data('imagen'),
                ],

                'background-fit': ['none', 'none'],
                'background-repeat': ['no-repeat', 'no-repeat'],
                'background-width': ['100%', '48px'],
                'background-height': ['100%', '64px'],
                'background-position-x': ['50%', '16px'],
                'background-position-y': ['50%', '40px'],

                'background-image-crossorigin': ['anonymous', 'anonymous'],

                label: '',
                'overlay-opacity': 0,
                'transition-property':
                    'border-color, border-width, background-color',
                'transition-duration': '180ms',
            },
        },

        {
            selector: 'node.vista-reducida',
            style: {
                'background-image': 'data(franjaSvg)',
                label: 'data(etiquetaReducida)',
                'font-family': 'Segoe UI, Arial, sans-serif',
                'font-size': 25,
                'font-weight': 600,
                'line-height': 1.25,
                color: tema.dark,
                'text-valign': 'center',
                'text-halign': 'center',
                'text-justification': 'center',
                'text-wrap': 'wrap',
                'text-overflow-wrap': 'anywhere',
                'text-max-width': ANCHO_NODO - 32,
            },
        },

        {
            selector: 'node.vacante',
            style: {
                'background-color': tema.yellowSoft,
                'border-color': tema.yellowLight,
                'border-style': 'dashed',
            },
        },
        {
            selector: 'node.inactivo',
            style: { 'border-style': 'dashed', 'border-color': tema.muted },
        },
        {
            selector: 'node.coincidencia',
            style: { 'border-width': 3, 'border-color': tema.primary },
        },
        {
            selector: 'node.resaltado',
            style: {
                'border-width': 2.5,
                'border-color': tema.greenDark,
                'background-color': tema.greenSoft,
                'underlay-color': tema.greenLight,
                'underlay-opacity': 0.18,
                'underlay-padding': 7,
                'underlay-shape': 'round-rectangle',
            },
        },
        {
            selector: 'node.enfocado',
            style: {
                'border-width': 3.5,
                'border-color': tema.greenDark,
                'background-color': tema.greenSelected,
                'underlay-opacity': 0.3,
            },
        },
        {
            selector: 'node.resaltado.vacante',
            style: {
                'border-color': tema.primary,
                'background-color': tema.yellowSoft,
                'underlay-color': tema.yellowLight,
            },
        },
        {
            selector: 'node:selected',
            style: {
                'border-width': 3.5,
                'border-color': tema.greenDark,
                'background-color': tema.greenSoft,
            },
        },
        {
            selector: 'edge',
            style: {
                width: 1.8,
                'curve-style': 'bezier',
                'target-arrow-shape': 'triangle',
                'line-color': relaciones.directa,
                'target-arrow-color': relaciones.directa,
                'arrow-scale': 1,
                opacity: 0.75,
                'overlay-opacity': 0,
            },
        },
        {
            selector: 'edge[tipo = "funcional"]',
            style: {
                'line-style': 'dashed',
                'line-color': relaciones.funcional,
                'target-arrow-color': relaciones.funcional,
            },
        },
        {
            selector: 'edge[tipo = "proyecto"]',
            style: {
                'line-style': 'dotted',
                'line-color': relaciones.proyecto,
                'target-arrow-color': relaciones.proyecto,
            },
        },
        {
            selector: 'edge.compacta',
            style: {
                'curve-style': 'segments',
                'edge-distances': 'node-position',
                'segment-weights': 'data(pesosSegmentos)',
                'segment-distances': 'data(distanciasSegmentos)',
                'source-endpoint': '0% 50%',
                'target-endpoint': '0% -50%',
            },
        },
        {
            selector: 'edge.compacta.ascendente',
            style: {
                'source-endpoint': '0% -50%',
                'target-endpoint': '0% 50%',
            },
        },
        {
            selector: 'edge.compacta.lateral',
            style: {
                'source-endpoint': '0% -50%',
                'target-endpoint': '0% -50%',
            },
        },
        { selector: 'edge.destacada', style: { width: 3, opacity: 1 } },
        { selector: '.atenuado', style: { opacity: 1 } },
        {
            selector: 'edge.hover',
            style: {
                label: 'data(etiqueta)',
                'font-size': 11,
                color: tema.dark,
                'text-background-color': tema.white,
                'text-background-opacity': 1,
                'text-background-padding': 5,
            },
        },
    ];
}
