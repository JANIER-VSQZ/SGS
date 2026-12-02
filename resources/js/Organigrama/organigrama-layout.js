import { OPCIONES_DAGRE } from './organigrama-core.js';

const ordenarPuestos = (a, b) =>
    String(a.data('codigo') ?? a.id()).localeCompare(
        String(b.data('codigo') ?? b.id()),
        'es',
        { numeric: true },
    ) || a.id().localeCompare(b.id());

function ramasJerarquicas(cy) {
    // Validate the full graph before choosing one visual parent for each post.
    const pendientes = new Map(),
        cola = [];
    for (const nodo of cy.nodes()) {
        const cantidad = nodo.incomers('node').length;
        pendientes.set(nodo.id(), cantidad);
        if (!cantidad) cola.push(nodo);
    }
    for (let indice = 0; indice < cola.length; indice++) {
        for (const hijo of cola[indice].outgoers('node')) {
            pendientes.set(hijo.id(), pendientes.get(hijo.id()) - 1);
            if (!pendientes.get(hijo.id())) cola.push(hijo);
        }
    }
    if (cola.length !== cy.nodes().length) return null;

    const hijos = new Map(cy.nodes().map((nodo) => [nodo.id(), []])),
        padres = new Map(),
        raices = [];
    const prioridad = { directa: 0, funcional: 1, proyecto: 2 };
    for (const nodo of cy.nodes()) {
        const referencia = nodo.data('padre_referencia_id');
        if (referencia !== undefined) {
            const padre = nodo
                .incomers('node')
                .filter((superior) => superior.id() === `puesto-${referencia}`)
                .first();
            if (padre.length) {
                padres.set(nodo.id(), padre.id());
                hijos.get(padre.id()).push(nodo);
            } else raices.push(nodo);
            continue;
        }
        const departamento =
            nodo.data('departamento_id') ?? nodo.data('departamento');
        const mismaArea = (arista) =>
            departamento != null &&
            (arista.source().data('departamento_id') ??
                arista.source().data('departamento')) === departamento;
        const relaciones = nodo
            .incomers('edge')
            .toArray()
            .sort(
                (a, b) =>
                    (prioridad[a.data('tipo')] ?? 3) -
                        (prioridad[b.data('tipo')] ?? 3) ||
                    Number(mismaArea(b)) - Number(mismaArea(a)) ||
                    ordenarPuestos(a.source(), b.source()),
            );
        if (relaciones.length) {
            const padre = relaciones[0].source();
            padres.set(nodo.id(), padre.id());
            hijos.get(padre.id()).push(nodo);
        } else raices.push(nodo);
    }
    for (const grupo of hijos.values()) grupo.sort(ordenarPuestos);
    raices.sort(ordenarPuestos);
    return { hijos, padres, raices };
}

function planificarRamas({ hijos, raices }) {
    const memoria = new Map(),
        anchosMinimos = new Map();

    function anchoMinimo(nodo) {
        if (anchosMinimos.has(nodo.id())) return anchosMinimos.get(nodo.id());
        const subordinados = hijos.get(nodo.id()),
            anchos = subordinados.map(anchoMinimo);
        const tienenEquipos = subordinados.some(
            (hijo) => hijos.get(hijo.id()).length,
        );
        // Small groups of teams belong beside each other so one team's entire
        // subtree never pushes the next supervisor far below their common parent.
        const minimo =
            tienenEquipos && subordinados.length <= 3
                ? anchos.reduce((total, ancho) => total + ancho, 0)
                : !tienenEquipos &&
                    subordinados.length >= 3 &&
                    subordinados.length <= 6
                  ? 2
                  : Math.max(1, ...anchos);
        anchosMinimos.set(nodo.id(), Math.max(1, minimo));
        return anchosMinimos.get(nodo.id());
    }

    function acomodarGrupos(perfiles, columnas, encabezado) {
        const anchos = Array(columnas).fill(0),
            altos = Array(Math.ceil(perfiles.length / columnas)).fill(0);
        perfiles.forEach((perfil, indice) => {
            anchos[indice % columnas] = Math.max(
                anchos[indice % columnas],
                perfil.ancho,
            );
            altos[Math.floor(indice / columnas)] = Math.max(
                altos[Math.floor(indice / columnas)],
                perfil.alto,
            );
        });
        const desplazamientosX = [0],
            desplazamientosY = [encabezado];
        for (const ancho of anchos)
            desplazamientosX.push(desplazamientosX.at(-1) + ancho);
        for (const alto of altos)
            desplazamientosY.push(desplazamientosY.at(-1) + alto);
        const ancho = desplazamientosX.at(-1),
            alto = desplazamientosY.at(-1),
            raizX = Math.floor((ancho - 1) / 2);
        const grupos = perfiles.map((perfil, indice) => ({
            perfil,
            x: desplazamientosX[indice % columnas],
            y: desplazamientosY[Math.floor(indice / columnas)],
        }));
        const distancia = grupos.reduce(
            (total, grupo) =>
                total +
                grupo.perfil.distancia +
                (encabezado
                    ? Math.hypot(grupo.x + grupo.perfil.raizX - raizX, grupo.y)
                    : 0),
            0,
        );
        return { ancho, alto, raizX, grupos, distancia };
    }

    function perfilRama(nodo, limite) {
        limite = Math.max(limite, anchoMinimo(nodo));
        const clave = `${nodo.id()}:${limite}`;
        if (memoria.has(clave)) return memoria.get(clave);
        const subordinados = hijos.get(nodo.id());
        let mejor;
        if (!subordinados.length)
            mejor = { ancho: 1, alto: 1, raizX: 0, grupos: [], distancia: 0 };
        else {
            for (
                let columnas = 1;
                columnas <= Math.min(subordinados.length, limite);
                columnas++
            ) {
                const espacioHijo = Math.floor(limite / columnas);
                const propuesta = acomodarGrupos(
                    subordinados.map((hijo) => perfilRama(hijo, espacioHijo)),
                    columnas,
                    1,
                );
                if (propuesta.ancho > limite) continue;
                if (
                    !mejor ||
                    propuesta.alto < mejor.alto ||
                    (propuesta.alto === mejor.alto &&
                        propuesta.distancia < mejor.distancia)
                )
                    mejor = propuesta;
            }
        }
        mejor = { ...mejor, id: nodo.id() };
        memoria.set(clave, mejor);
        return mejor;
    }

    function tamanoRama(nodo) {
        return (
            1 +
            hijos
                .get(nodo.id())
                .reduce((total, hijo) => total + tamanoRama(hijo), 0)
        );
    }
    const pesos = raices.map((raiz) => Math.sqrt(tamanoRama(raiz)));

    return (limite) => {
        // Keep the roots side by side when possible, giving large trees more room.
        if (raices.length <= limite) {
            const espacios = raices.map(anchoMinimo);
            for (
                let resto =
                    limite -
                    espacios.reduce((total, espacio) => total + espacio, 0);
                resto > 0;
                resto--
            ) {
                let elegida = 0;
                for (let indice = 1; indice < raices.length; indice++) {
                    if (
                        pesos[indice] / espacios[indice] >
                        pesos[elegida] / espacios[elegida]
                    )
                        elegida = indice;
                }
                espacios[elegida]++;
            }
            return acomodarGrupos(
                raices.map((raiz, indice) =>
                    perfilRama(raiz, espacios[indice]),
                ),
                raices.length,
                0,
            );
        }
        return acomodarGrupos(
            raices.map((raiz) => perfilRama(raiz, 1)),
            limite,
            0,
        );
    };
}

export function distribuirOrganigrama(
    cy,
    { ancho = cy.width(), alto = cy.height(), margen = 35 } = {},
) {
    cy.edges().removeClass('compacta ascendente lateral');
    cy.removeScratch('distribucionCompacta');
    cy.layout({ ...OPCIONES_DAGRE }).run();
    if (cy.nodes().length < 2) return false;

    const ramas = ramasJerarquicas(cy);
    if (!ramas) return false;
    const dimensiones = cy
        .nodes()
        .map((nodo) =>
            nodo.layoutDimensions({ nodeDimensionsIncludeLabels: false }),
        );
    const anchoNodo = Math.max(...dimensiones.map((d) => d.w));
    const altoNodo = Math.max(...dimensiones.map((d) => d.h));
    const pasoX = anchoNodo + 72,
        pasoY = altoNodo + 88;
    const disponibleX = Math.max(1, ancho - margen * 2),
        disponibleY = Math.max(1, alto - margen * 2);
    const limites = cy
        .nodes()
        .boundingBox({ includeLabels: false, includeOverlays: false });
    const escalaOriginal = Math.min(
        disponibleX / limites.w,
        disponibleY / limites.h,
    );
    const planificar = planificarRamas(ramas);
    let mejor;
    for (let columnas = 1; columnas <= cy.nodes().length; columnas++) {
        const perfil = planificar(columnas);
        const escala = Math.min(
            disponibleX / (perfil.ancho * pasoX - 72),
            disponibleY / (perfil.alto * pasoY - 88),
        );
        if (
            !mejor ||
            escala > mejor.escala ||
            (escala === mejor.escala &&
                perfil.distancia < mejor.perfil.distancia)
        )
            mejor = { perfil, escala };
    }
    const distanciaOriginal = [...ramas.padres].reduce(
        (total, [hijo, padre]) => {
            const a = cy.getElementById(hijo).position(),
                b = cy.getElementById(padre).position();
            return total + Math.hypot((a.x - b.x) / pasoX, (a.y - b.y) / pasoY);
        },
        0,
    );
    if (
        mejor.escala < escalaOriginal * 1.08 &&
        mejor.perfil.distancia >= distanciaOriginal * 0.85
    )
        return false;

    cy.batch(() => {
        function colocar(perfil, x = 0, y = 0) {
            if (perfil.id)
                cy.getElementById(perfil.id).position({
                    x: anchoNodo / 2 + (x + perfil.raizX) * pasoX,
                    y: altoNodo / 2 + y * pasoY,
                });
            for (const grupo of perfil.grupos)
                colocar(grupo.perfil, x + grupo.x, y + grupo.y);
        }
        colocar(mejor.perfil);
        cy.scratch('distribucionCompacta', {
            anchoNodo,
            altoNodo,
            pasoX,
            pasoY,
            columnas: mejor.perfil.ancho,
            padres: ramas.padres,
        });
        cy.edges().removeClass('useDagreEdgeControlPoints');
        actualizarRutasCompactas(cy);
    });
    return true;
}

export function actualizarRutasCompactas(cy) {
    const distribucion = cy.scratch('distribucionCompacta');
    if (!distribucion) return;

    const { anchoNodo = 160, pasoX = 220, pasoY = 120 } = distribucion;
    const margen = 10; // Espacio libre alrededor de cada nodo
    const giro = 22; // Coste adicional de cada codo
    const separacionPuerto = 14; // Separación entre conexiones de un mismo nodo
    const epsilon = 2;

    const nodos = cy
        .nodes()
        .filter((n) => n.visible())
        .toArray();
    const aristas = cy
        .edges()
        .filter((e) => e.visible())
        .toArray();
    const obstaculos = nodos.map((n) => {
        const p = n.position();
        const w = n.outerWidth() / 2 + margen;
        const h = n.outerHeight() / 2 + margen;
        return { l: p.x - w, r: p.x + w, t: p.y - h, b: p.y + h };
    });

    const salientes = new Map(),
        entrantes = new Map();
    for (const a of aristas) {
        const origen = a.source().id(),
            destino = a.target().id();
        if (!salientes.has(origen)) salientes.set(origen, []);
        if (!entrantes.has(destino)) entrantes.set(destino, []);
        salientes.get(origen).push(a);
        entrantes.get(destino).push(a);
    }
    const comparar = (a, b) => a.id().localeCompare(b.id());
    for (const lista of salientes.values()) {
        lista.sort(
            (a, b) =>
                a.target().position().x - b.target().position().x ||
                comparar(a, b),
        );
    }
    for (const lista of entrantes.values()) {
        lista.sort(
            (a, b) =>
                a.source().position().x - b.source().position().x ||
                comparar(a, b),
        );
    }

    function desplazamiento(lista, arista, ancho) {
        const cantidad = lista.length;
        if (cantidad === 1) return 0;
        const paso = Math.min(
            separacionPuerto,
            Math.max(0, ancho - 18) / (cantidad - 1),
        );
        return (lista.indexOf(arista) - (cantidad - 1) / 2) * paso;
    }

    function dentro(p, r) {
        return p.x > r.l && p.x < r.r && p.y > r.t && p.y < r.b;
    }

    function bloqueado(a, b) {
        // Ambos puntos están sobre una línea horizontal o vertical.
        for (const r of obstaculos) {
            if (a.y === b.y) {
                if (
                    a.y > r.t &&
                    a.y < r.b &&
                    Math.max(a.x, b.x) > r.l &&
                    Math.min(a.x, b.x) < r.r
                )
                    return true;
            } else if (a.x === b.x) {
                if (
                    a.x > r.l &&
                    a.x < r.r &&
                    Math.max(a.y, b.y) > r.t &&
                    Math.min(a.y, b.y) < r.b
                )
                    return true;
            }
        }
        return false;
    }

    // Segmentos ya enrutados: cada nueva arista intenta utilizar otros carriles.
    const usadosH = [],
        usadosV = [];
    function costeCruces(a, b) {
        let coste = 0;
        if (a.y === b.y) {
            const l = Math.min(a.x, b.x),
                r = Math.max(a.x, b.x);
            for (const s of usadosH) {
                if (Math.abs(s.y - a.y) < 7) {
                    const solape = Math.min(r, s.r) - Math.max(l, s.l);
                    if (solape > 0) coste += solape * 1.4 + 10;
                }
            }
            for (const s of usadosV) {
                if (s.x > l && s.x < r && a.y > s.t && a.y < s.b) coste += 26;
            }
        } else {
            const t = Math.min(a.y, b.y),
                bb = Math.max(a.y, b.y);
            for (const s of usadosV) {
                if (Math.abs(s.x - a.x) < 7) {
                    const solape = Math.min(bb, s.b) - Math.max(t, s.t);
                    if (solape > 0) coste += solape * 1.4 + 10;
                }
            }
            for (const s of usadosH) {
                if (s.y > t && s.y < bb && a.x > s.l && a.x < s.r) coste += 26;
            }
        }
        return coste;
    }

    function reservar(ruta) {
        for (let i = 1; i < ruta.length; i++) {
            const a = ruta[i - 1],
                b = ruta[i];
            if (a.y === b.y && a.x !== b.x) {
                usadosH.push({
                    y: a.y,
                    l: Math.min(a.x, b.x),
                    r: Math.max(a.x, b.x),
                });
            } else if (a.x === b.x && a.y !== b.y) {
                usadosV.push({
                    x: a.x,
                    t: Math.min(a.y, b.y),
                    b: Math.max(a.y, b.y),
                });
            }
        }
    }

    function simplificar(puntos) {
        const ruta = [];
        for (const p of puntos) {
            const n = ruta.length;
            if (n && ruta[n - 1].x === p.x && ruta[n - 1].y === p.y) continue;
            if (n >= 2) {
                const a = ruta[n - 2],
                    b = ruta[n - 1];
                if (
                    (a.x === b.x && b.x === p.x) ||
                    (a.y === b.y && b.y === p.y)
                ) {
                    ruta[n - 1] = p;
                    continue;
                }
            }
            ruta.push(p);
        }
        return ruta;
    }

    // Montículo mínimo para A* (evita ordenar la cola completa en cada paso).
    function crearCola() {
        const a = [];
        return {
            get length() {
                return a.length;
            },
            push(v) {
                let i = a.length;
                a.push(v);
                while (i > 0) {
                    const padre = (i - 1) >> 1;
                    if (a[padre].f <= v.f) break;
                    a[i] = a[padre];
                    i = padre;
                }
                a[i] = v;
            },
            pop() {
                if (!a.length) return null;
                const menor = a[0],
                    ultimo = a.pop();
                if (a.length) {
                    let i = 0;
                    while (true) {
                        let h = i * 2 + 1;
                        if (h >= a.length) break;
                        if (h + 1 < a.length && a[h + 1].f < a[h].f) h++;
                        if (a[h].f >= ultimo.f) break;
                        a[i] = a[h];
                        i = h;
                    }
                    a[i] = ultimo;
                }
                return menor;
            },
        };
    }

    // A* sobre las intersecciones de carriles horizontales y verticales.
    function buscarRuta(inicio, fin, soloCercanos) {
        const extensionX = Math.max(anchoNodo, pasoX || 0);
        const extensionY = Math.max(pasoY || 0, 80);
        const zona = {
            l: Math.min(inicio.x, fin.x) - extensionX,
            r: Math.max(inicio.x, fin.x) + extensionX,
            t: Math.min(inicio.y, fin.y) - extensionY,
            b: Math.max(inicio.y, fin.y) + extensionY,
        };
        const relevantes = soloCercanos
            ? obstaculos.filter(
                  (o) =>
                      o.l < zona.r &&
                      o.r > zona.l &&
                      o.t < zona.b &&
                      o.b > zona.t,
              )
            : obstaculos;

        const xx = [inicio.x, fin.x, (inicio.x + fin.x) / 2];
        const yy = [inicio.y, fin.y, (inicio.y + fin.y) / 2];
        for (const r of relevantes) {
            xx.push(r.l - epsilon, r.r + epsilon);
            yy.push(r.t - epsilon, r.b + epsilon);
        }
        if (!soloCercanos && obstaculos.length) {
            xx.push(Math.min(...obstaculos.map((o) => o.l)) - extensionX);
            xx.push(Math.max(...obstaculos.map((o) => o.r)) + extensionX);
            yy.push(Math.min(...obstaculos.map((o) => o.t)) - extensionY);
            yy.push(Math.max(...obstaculos.map((o) => o.b)) + extensionY);
        }
        const xs = [...new Set(xx)].sort((a, b) => a - b);
        const ys = [...new Set(yy)].sort((a, b) => a - b);
        const W = xs.length,
            H = ys.length;
        const inicioX = xs.indexOf(inicio.x),
            inicioY = ys.indexOf(inicio.y);
        const finX = xs.indexOf(fin.x),
            finY = ys.indexOf(fin.y);
        const celda = (x, y) => y * W + x;
        const estado = (x, y, d) => celda(x, y) * 3 + d; // d: 0 inicio, 1 horizontal, 2 vertical
        const bloqueadas = new Uint8Array(W * H);
        for (let y = 0; y < H; y++) {
            for (let x = 0; x < W; x++) {
                if (obstaculos.some((o) => dentro({ x: xs[x], y: ys[y] }, o))) {
                    bloqueadas[celda(x, y)] = 1;
                }
            }
        }
        if (
            bloqueadas[celda(inicioX, inicioY)] ||
            bloqueadas[celda(finX, finY)]
        )
            return null;

        const distancia = new Float64Array(W * H * 3).fill(Infinity);
        const anterior = new Int32Array(W * H * 3).fill(-1);
        const cola = crearCola();
        const primero = estado(inicioX, inicioY, 0);
        distancia[primero] = 0;
        cola.push({
            id: primero,
            g: 0,
            f: Math.abs(fin.x - inicio.x) + Math.abs(fin.y - inicio.y),
        });

        while (cola.length) {
            const actual = cola.pop();
            if (actual.g !== distancia[actual.id]) continue;
            const c = Math.floor(actual.id / 3),
                dAnterior = actual.id % 3;
            const x = c % W,
                y = Math.floor(c / W);
            if (x === finX && y === finY) {
                const puntos = [];
                for (let id = actual.id; id !== -1; id = anterior[id]) {
                    const cel = Math.floor(id / 3);
                    puntos.push({ x: xs[cel % W], y: ys[Math.floor(cel / W)] });
                }
                return simplificar(puntos.reverse());
            }

            const p = { x: xs[x], y: ys[y] };
            for (const [nx, ny, dir] of [
                [x - 1, y, 1],
                [x + 1, y, 1],
                [x, y - 1, 2],
                [x, y + 1, 2],
            ]) {
                if (
                    nx < 0 ||
                    nx >= W ||
                    ny < 0 ||
                    ny >= H ||
                    bloqueadas[celda(nx, ny)]
                )
                    continue;
                const q = { x: xs[nx], y: ys[ny] };
                if (bloqueado(p, q)) continue;
                const longitud = Math.abs(q.x - p.x) + Math.abs(q.y - p.y);
                const g =
                    actual.g +
                    longitud +
                    (dAnterior && dAnterior !== dir ? giro : 0) +
                    costeCruces(p, q);
                const id = estado(nx, ny, dir);
                if (g >= distancia[id]) continue;
                distancia[id] = g;
                anterior[id] = actual.id;
                const h = Math.abs(fin.x - q.x) + Math.abs(fin.y - q.y);
                cola.push({ id, g, f: g + h });
            }
        }
        return null;
    }

    const compararDistancias = (a, b) => {
        const pa = a.source().position(),
            qa = a.target().position();
        const pb = b.source().position(),
            qb = b.target().position();
        const da = Math.abs(pa.y - qa.y) + Math.abs(pa.x - qa.x);
        const db = Math.abs(pb.y - qb.y) + Math.abs(pb.x - qb.x);
        return da - db || comparar(a, b);
    };
    aristas.sort(compararDistancias);
    const noResueltas = [];

    cy.batch(() => {
        for (const arista of aristas) {
            const superior = arista.source(),
                subordinado = arista.target();
            if (superior.id() === subordinado.id()) {
                arista.style('curve-style', 'bezier');
                arista.removeClass('compacta');
                continue; // Un lazo requiere otro estilo.
            }
            const origen = superior.position(),
                destino = subordinado.position();
            const lateral = Math.abs(destino.y - origen.y) < 2;
            const ascendente = !lateral && destino.y < origen.y;
            const salidaDir = lateral || ascendente ? -1 : 1;
            const entradaDir = lateral ? -1 : -salidaDir;
            const offsetSalida = desplazamiento(
                salientes.get(superior.id()),
                arista,
                superior.outerWidth(),
            );
            const offsetEntrada = desplazamiento(
                entrantes.get(subordinado.id()),
                arista,
                subordinado.outerWidth(),
            );
            const salida = {
                x: origen.x + offsetSalida,
                y: origen.y + (salidaDir * superior.outerHeight()) / 2,
            };
            const entrada = {
                x: destino.x + offsetEntrada,
                y: destino.y + (entradaDir * subordinado.outerHeight()) / 2,
            };
            const inicio = {
                x: salida.x,
                y: salida.y + salidaDir * (margen + epsilon),
            };
            const fin = {
                x: entrada.x,
                y: entrada.y + entradaDir * (margen + epsilon),
            };

            const camino =
                buscarRuta(inicio, fin, true) || buscarRuta(inicio, fin, false);
            if (!camino) noResueltas.push(arista.id());
            const ruta = simplificar([
                salida,
                ...(camino || [inicio, { x: inicio.x, y: fin.y }, fin]),
                entrada,
            ]);
            const intermedios = ruta.slice(1, -1);
            const dx = destino.x - origen.x,
                dy = destino.y - origen.y;
            const norma2 = dx * dx + dy * dy || 1,
                norma = Math.sqrt(norma2);
            const pesosSegmentos = intermedios.map(
                (p) => ((p.x - origen.x) * dx + (p.y - origen.y) * dy) / norma2,
            );
            const distanciasSegmentos = intermedios.map(
                (p) => (dx * (p.y - origen.y) - dy * (p.x - origen.x)) / norma,
            );

            arista.data({ pesosSegmentos, distanciasSegmentos });
            arista.scratch('rutaCompacta', ruta);
            arista.toggleClass('lateral', lateral);
            arista.toggleClass('ascendente', ascendente);
            arista.toggleClass('rutaNoResuelta', !camino);
            arista.addClass('compacta');
            arista.style({
                'curve-style': 'segments',
                'edge-distances': 'node-position',
                'source-endpoint': `${offsetSalida}px ${(salidaDir * superior.outerHeight()) / 2}px`,
                'target-endpoint': `${offsetEntrada}px ${(entradaDir * subordinado.outerHeight()) / 2}px`,
                'segment-weights': pesosSegmentos,
                'segment-distances': distanciasSegmentos,
            });
            if (camino) reservar(ruta);
        }
    });
    cy.scratch('rutasNoResueltas', noResueltas);
}
