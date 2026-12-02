import cytoscape from 'cytoscape';
import dagre from 'cytoscape-dagre';
import { COLORES_RELACIONES, TEMA } from './colores.js';
import {
    ALTO_NODO,
    ANCHO_NODO,
    aparienciaNodo,
    inicialesEmpleado,
} from './organigrama-core.js';
import { distribuirOrganigrama } from './organigrama-layout.js';
import { bloque, cabecera, crearDocumento, lineas, pies } from './pdf-base.js';

cytoscape.use(dagre);
const COLORES = COLORES_RELACIONES;
const TIPOS = {
    directa: 'Directa',
    funcional: 'Funcional',
    proyecto: 'Por proyecto',
};

async function normalizarFotografia(blob) {
    if (typeof document === 'undefined')
        return new Uint8Array(await blob.arrayBuffer());
    const url = URL.createObjectURL(blob);
    try {
        const imagen = new Image();
        imagen.src = url;
        await imagen.decode();
        // Browser decoding applies EXIF rotation and mirroring. Baking the
        // decoded pixels into a thumbnail keeps that orientation in the PDF.
        const scale = Math.min(
            1,
            256 / Math.max(imagen.naturalWidth, imagen.naturalHeight),
        );
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(imagen.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(imagen.naturalHeight * scale));
        canvas
            .getContext('2d')
            .drawImage(imagen, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/png');
    } finally {
        URL.revokeObjectURL(url);
    }
}

async function cargarFotografias(doc, nodos) {
    const urls = [
        ...new Set(nodos.map((node) => node.fotografia_url).filter(Boolean)),
    ];
    return new Map(
        await Promise.all(
            urls.map(async (url) => {
                try {
                    const response = await fetch(url, {
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });
                    if (!response.ok) return [url, null];
                    const imageData = await normalizarFotografia(
                        await response.blob(),
                    );
                    const { width, height, fileType } =
                        doc.getImageProperties(imageData);
                    if (!(width > 0 && height > 0)) return [url, null];
                    return [url, { imageData, width, height, fileType }];
                } catch {
                    // A missing or invalid photograph must not prevent the export.
                    return [url, null];
                }
            }),
        ),
    );
}

function dibujarFotografia(doc, fotos, url, x, y, size, alto = size) {
    const foto = fotos.get(url);
    if (!foto) return;
    const scale = Math.min(size / foto.width, alto / foto.height);
    const width = foto.width * scale,
        height = foto.height * scale;
    doc.addImage(
        foto.imageData,
        foto.fileType,
        x + (size - width) / 2,
        y + (alto - height) / 2,
        width,
        height,
        `fotografia:${url}`,
        'FAST',
    );
}

function prepararTarjetaPdf(doc, nodo) {
    const apariencia = aparienciaNodo(nodo);
    const cargo = lineas(doc, nodo.cargo, ANCHO_NODO - 32, 14);
    const empleado = lineas(
        doc,
        nodo.empleado ?? 'Puesto vacante',
        ANCHO_NODO - 94,
        13,
    );
    const departamento = lineas(
        doc,
        nodo.departamento ?? 'Sin departamento',
        ANCHO_NODO - 94,
        11,
    );
    const extraCargo = (cargo.length - 1) * 18;
    const avatarY = 40 + extraCargo;
    const empleadoY = 68 + extraCargo;
    const departamentoY = empleadoY + empleado.length * 18 + 2;
    const separadorY = Math.max(
        112 + extraCargo,
        departamentoY + (departamento.length - 1) * 15 + 24,
    );
    const bloques = [
        {
            rows: cargo,
            x: 16,
            y: 30,
            size: 14,
            interlineado: 18,
            color: TEMA.dark,
            destacado: true,
        },
        {
            rows: empleado,
            x: 78,
            y: empleadoY,
            size: 13,
            interlineado: 18,
            color: TEMA.dark,
            destacado: true,
        },
        {
            rows: departamento,
            x: 78,
            y: departamentoY,
            size: 11,
            interlineado: 15,
            color: TEMA.muted,
        },
    ];
    return {
        ...nodo,
        apariencia,
        bloques,
        rows: bloques.flatMap((bloque) => bloque.rows),
        avatarY,
        separadorY,
        width: ANCHO_NODO,
        height: Math.max(ALTO_NODO, separadorY + (apariencia.estado ? 38 : 0)),
    };
}

function prepararTarjetaSimplificadaPdf(doc, nodo) {
    const width = 256,
        margen = 14;
    const cargo = lineas(doc, nodo.cargo, width - 2 * margen, 14);
    const empleado = lineas(
        doc,
        nodo.empleado ?? 'Puesto vacante',
        width - 2 * margen,
        13,
    );
    const empleadoY = 28 + cargo.length * 18 + 2;
    const bloques = [
        {
            rows: cargo,
            x: margen,
            y: 28,
            size: 14,
            interlineado: 18,
            color: TEMA.dark,
            destacado: true,
        },
        {
            rows: empleado,
            x: margen,
            y: empleadoY,
            size: 13,
            interlineado: 17,
            color: TEMA.dark,
        },
    ];
    return {
        ...nodo,
        apariencia: aparienciaNodo(nodo),
        bloques,
        rows: bloques.flatMap((bloque) => bloque.rows),
        width,
        height: empleadoY + (empleado.length - 1) * 17 + 15,
    };
}

function dibujarTarjetaPdf(doc, nodo, fotos, x, y, scale) {
    const { apariencia, width, height } = nodo;
    const rectangulo = (estilo) =>
        doc.roundedRect(
            x,
            y,
            width * scale,
            height * scale,
            8 * scale,
            8 * scale,
            estilo,
        );
    doc.saveGraphicsState();
    rectangulo(null).clip().discardPath();
    doc.setFillColor(apariencia.fondo).rect(
        x,
        y,
        width * scale,
        height * scale,
        'F',
    );
    doc.setFillColor(apariencia.colorDepartamento).rect(
        x,
        y,
        width * scale,
        6 * scale,
        'F',
    );
    doc.restoreGraphicsState();
    doc.setDrawColor(apariencia.borde)
        .setLineWidth(1.5 * scale)
        .setLineDashPattern(
            apariencia.bordeDiscontinuo ? [5 * scale, 3 * scale] : [],
            0,
        );
    rectangulo('S');
    doc.setLineDashPattern([], 0);

    if (nodo.avatarY != null) {
        const avatarX = x + 16 * scale,
            avatarY = y + nodo.avatarY * scale;
        const tieneFoto = fotos.get(nodo.fotografia_url);
        doc.setFillColor(
            tieneFoto
                ? TEMA.border
                : nodo.empleado
                  ? TEMA.greenSelected
                  : TEMA.yellowSoft,
        ).roundedRect(
            avatarX,
            avatarY,
            48 * scale,
            64 * scale,
            12 * scale,
            12 * scale,
            'F',
        );
        if (tieneFoto) {
            dibujarFotografia(
                doc,
                fotos,
                nodo.fotografia_url,
                avatarX,
                avatarY,
                48 * scale,
                64 * scale,
            );
        } else {
            doc.setTextColor(TEMA.greenInk)
                .setFontSize(17 * scale)
                .text(
                    inicialesEmpleado(nodo.empleado),
                    avatarX + 24 * scale,
                    avatarY + 38 * scale,
                    { align: 'center', renderingMode: 'fill' },
                );
        }
    }

    for (const bloque of nodo.bloques) {
        doc.setTextColor(bloque.color)
            .setDrawColor(bloque.color)
            .setLineWidth(0.18 * scale)
            .setFontSize(bloque.size * scale)
            .text(bloque.rows, x + bloque.x * scale, y + bloque.y * scale, {
                lineHeightFactor: bloque.interlineado / bloque.size,
                renderingMode: bloque.destacado ? 'fillThenStroke' : 'fill',
            });
    }
    if (nodo.separadorY != null && apariencia.estado) {
        const separadorY = y + nodo.separadorY * scale;
        doc.setDrawColor(TEMA.border)
            .setLineWidth(scale)
            .line(
                x + 16 * scale,
                separadorY,
                x + (width - 16) * scale,
                separadorY,
            );
        const estadoX = x + 222 * scale,
            estadoY = separadorY + 10 * scale;
        doc.setFillColor(apariencia.fondoEstado).roundedRect(
            estadoX,
            estadoY,
            82 * scale,
            20 * scale,
            10 * scale,
            10 * scale,
            'F',
        );
        doc.setTextColor(apariencia.textoEstado)
            .setDrawColor(apariencia.textoEstado)
            .setLineWidth(0.15 * scale)
            .setFontSize(10 * scale)
            .text(
                apariencia.estado,
                estadoX + 41 * scale,
                estadoY + 13.5 * scale,
                { align: 'center', renderingMode: 'fillThenStroke' },
            );
    }
}

// Use complete, wrapped labels and a fresh layout: screen zoom, search and
// manually dragged positions never crop or change the exported structure.
export function prepararGrafoPdf(
    doc,
    datos,
    {
        ancho = doc.internal.pageSize.getWidth(),
        alto = doc.internal.pageSize.getHeight(),
        estiloNodos = 'completos',
    } = {},
) {
    const prepararTarjeta =
        estiloNodos === 'simplificados'
            ? prepararTarjetaSimplificadaPdf
            : prepararTarjetaPdf;
    const nodos = datos.nodos.map((node) => prepararTarjeta(doc, node));
    const cy = cytoscape({
        headless: true,
        styleEnabled: true,
        elements: [
            ...nodos.map((node) => ({
                data: {
                    id: node.id,
                    codigo: node.codigo,
                    padre_referencia_id: node.padre_referencia_id,
                    departamento_id: node.departamento_id,
                    departamento: node.departamento,
                    width: node.width,
                    height: node.height,
                },
            })),
            ...datos.conexiones.map((edge) => ({ data: { ...edge } })),
        ],
        style: [
            {
                selector: 'node',
                style: { width: 'data(width)', height: 'data(height)' },
            },
        ],
        layout: { name: 'preset' },
    });
    try {
        distribuirOrganigrama(cy, { ancho, alto, margen: 0 });
        const puestos = nodos.map((node) => ({
            ...node,
            ...cy.getElementById(node.id).position(),
        }));
        const porId = new Map(puestos.map((node) => [node.id, node]));
        const conexiones = datos.conexiones.map((edge) => {
            const source = porId.get(edge.source),
                target = porId.get(edge.target);
            const arista = cy.getElementById(edge.id);
            if (arista.hasClass('compacta'))
                return { ...edge, puntos: arista.scratch('rutaCompacta') };
            const scratch = arista.scratch();
            const dx = target.x - source.x,
                dy = target.y - source.y,
                length = Math.hypot(dx, dy) || 1;
            const controls = (scratch.controlPointWeights ?? []).map(
                (weight, index) => ({
                    x:
                        source.x +
                        dx * weight -
                        (dy / length) * scratch.controlPointDistances[index],
                    y:
                        source.y +
                        dy * weight +
                        (dx / length) * scratch.controlPointDistances[index],
                }),
            );
            return {
                ...edge,
                puntos: [
                    { x: source.x, y: source.y + source.height / 2 },
                    ...controls,
                    { x: target.x, y: target.y - target.height / 2 },
                ],
            };
        });
        const points = [
            ...puestos.flatMap((n) => [
                { x: n.x - n.width / 2, y: n.y - n.height / 2 },
                { x: n.x + n.width / 2, y: n.y + n.height / 2 },
            ]),
            ...conexiones.flatMap((e) => e.puntos),
        ];
        return {
            nodos: puestos,
            conexiones,
            minX: Math.min(...points.map((p) => p.x)) - 8,
            minY: Math.min(...points.map((p) => p.y)) - 8,
            maxX: Math.max(...points.map((p) => p.x)) + 8,
            maxY: Math.max(...points.map((p) => p.y)) + 8,
        };
    } finally {
        cy.destroy();
    }
}

function detalles(
    doc,
    datos,
    subtitle,
    fotos,
    reutilizarPrimeraPagina = false,
) {
    const width = doc.internal.pageSize.getWidth(),
        height = doc.internal.pageSize.getHeight();
    const describirRelacion = (relacion) =>
        [
            [relacion.cargo, relacion.empleado, relacion.tipo]
                .filter(Boolean)
                .join(' · '),
            relacion.departamento +
                (relacion.visible ? '' : ' · Fuera de la vista actual'),
        ].join('\n');
    let primeraPagina = reutilizarPrimeraPagina;
    for (const node of datos.nodos) {
        let y;
        const newPage = () => {
            if (!primeraPagina) doc.addPage();
            primeraPagina = false;
            y = cabecera(doc, node.cargo, subtitle);
        };
        newPage();
        if (fotos.get(node.fotografia_url)) {
            dibujarFotografia(doc, fotos, node.fotografia_url, 36, y, 64);
            y += 76;
        }
        const rows = [
            `Ocupante: ${node.empleado ?? 'Vacante'}`,
            `Departamento: ${node.departamento}`,
            ...(node.nivel != null ? [`Nivel jerárquico: ${node.nivel}`] : []),
            ...(node.estado_actual === 'inactivo'
                ? ['Puesto actualmente inactivo']
                : []),
            `Superiores: ${node.superiores.length}`,
            ...node.superiores.map(describirRelacion),
            `Subordinados: ${node.subordinados.length}`,
            ...node.subordinados.map(describirRelacion),
        ];
        for (const row of rows) {
            const lines = lineas(doc, row, width - 72, 11);
            // Every relationship is kept together; a repeated position header
            // identifies continuations without cutting a node or an edge label.
            const space = lines.length * 14.85 + 12;
            if (y + space > height - 42) newPage();
            y = bloque(doc, row, 36, y, width - 72, 11) + 12;
        }
    }
}

function dibujarVistaGeneral(
    doc,
    datos,
    subtitle,
    fotos,
    incluirDetalles,
    estiloNodos,
) {
    const width = doc.internal.pageSize.getWidth(),
        height = doc.internal.pageSize.getHeight();
    const top = cabecera(doc, 'Organigrama institucional', subtitle);
    const graph = prepararGrafoPdf(doc, datos, {
        ancho: width - 72,
        alto: height - top - 106,
        estiloNodos,
    });
    const scale = Math.min(
        (width - 72) / (graph.maxX - graph.minX),
        (height - top - 106) / (graph.maxY - graph.minY),
        1.4,
    );
    const ox =
        (width - (graph.maxX - graph.minX) * scale) / 2 - graph.minX * scale;
    const oy = top + 8 - graph.minY * scale;
    const point = (p) => ({ x: ox + p.x * scale, y: oy + p.y * scale });
    for (const edge of graph.conexiones) {
        const points = edge.puntos.map(point);
        doc.setDrawColor(COLORES[edge.tipo])
            .setFillColor(COLORES[edge.tipo])
            .setLineWidth(1.5 * scale);
        doc.setLineDashPattern(
            edge.tipo === 'funcional'
                ? [5 * scale, 4 * scale]
                : edge.tipo === 'proyecto'
                  ? [1.5 * scale, 3 * scale]
                  : [],
            0,
        );
        for (let i = 1; i < points.length; i++)
            doc.line(
                points[i - 1].x,
                points[i - 1].y,
                points[i].x,
                points[i].y,
            );
        doc.setLineDashPattern([], 0);
        const end = points.at(-1),
            before = points.at(-2),
            angle = Math.atan2(end.y - before.y, end.x - before.x),
            size = 7 * scale;
        doc.triangle(
            end.x,
            end.y,
            end.x - size * Math.cos(angle - 0.45),
            end.y - size * Math.sin(angle - 0.45),
            end.x - size * Math.cos(angle + 0.45),
            end.y - size * Math.sin(angle + 0.45),
            'F',
        );
    }
    for (const node of graph.nodos) {
        const center = point(node),
            x = center.x - (node.width / 2) * scale,
            y = center.y - (node.height / 2) * scale;
        dibujarTarjetaPdf(doc, node, fotos, x, y, scale);
    }
    Object.entries(TIPOS).forEach(([type, name], index) => {
        const x = 28 + index * 130;
        doc.setDrawColor(COLORES[type])
            .setLineWidth(1.5)
            .setLineDashPattern(
                type === 'funcional'
                    ? [5, 4]
                    : type === 'proyecto'
                      ? [1, 3]
                      : [],
                0,
            )
            .line(x, height - 68, x + 22, height - 68);
        doc.setLineDashPattern([], 0)
            .setTextColor(TEMA.muted)
            .setFontSize(9)
            .text(name, x + 28, height - 65);
    });
    bloque(
        doc,
        incluirDetalles
            ? 'Vista general. Las páginas siguientes contienen el detalle legible de cada puesto y todas sus relaciones.'
            : 'Flechas del superior al subordinado. Las vacantes se muestran en amarillo.',
        28,
        height - 48,
        width - 56,
        8,
    );
}

export async function generarOrganigramaPdf(datos, opciones = {}) {
    if (!datos.nodos.length) throw new Error('No hay puestos para exportar.');
    const modo = opciones.modo ?? 'organigrama';
    const estiloNodos = opciones.estiloNodos ?? 'completos';
    if (!['organigrama', 'detalles', 'ambos'].includes(modo))
        throw new Error('El contenido del PDF no es válido.');
    if (!['completos', 'simplificados'].includes(estiloNodos))
        throw new Error('El estilo de los nodos del PDF no es válido.');
    const doc = crearDocumento({ formato: 'a3', ...opciones });
    const fotos =
        modo === 'organigrama' && estiloNodos === 'simplificados'
            ? new Map()
            : await cargarFotografias(doc, datos.nodos);
    doc.setProperties({
        title: `${modo === 'detalles' ? 'Detalles del organigrama' : 'Organigrama'} ${datos.fecha}`,
    });
    const subtitle = `${datos.departamento?.nombre ?? 'Estructura completa'}${datos.nivel != null ? ' · Hasta nivel ' + datos.nivel : ''} · Fecha: ${datos.fecha.split('-').reverse().join('/')} · ${datos.nodos.length} puestos · ${datos.conexiones.length} relaciones`;
    if (modo !== 'detalles')
        dibujarVistaGeneral(
            doc,
            datos,
            subtitle,
            fotos,
            modo === 'ambos',
            estiloNodos,
        );
    if (modo !== 'organigrama')
        detalles(doc, datos, subtitle, fotos, modo === 'detalles');
    pies(
        doc,
        'Organigrama · Ocupaciones y supervisiones por fecha; nombres, departamentos y estados actuales',
    );
    return doc;
}
