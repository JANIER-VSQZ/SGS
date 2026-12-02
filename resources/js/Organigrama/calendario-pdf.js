import { TEMA } from './colores.js';
import { bloque, cabecera, crearDocumento, lineas, pies } from './pdf-base.js';

const diasSemana = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
const notaFebrero =
    '* Fecha original: 29 de febrero; se muestra el 28 en años no bisiestos.';
const tituloCalendario = 'Cumpleaños y aniversarios';
const etiquetaEvento = (evento) =>
    evento.etiqueta ??
    (evento.tipo === 'aniversario'
        ? `Aniversario laboral · ${evento.anios} ${evento.anios === 1 ? 'año' : 'años'}`
        : 'Cumpleaños');
const nombreEvento = (evento) =>
    `${evento.nombre} · ${etiquetaEvento(evento)}${evento.ajustado ? ' *' : ''}`;
const resumenEventos = (eventos) =>
    `${eventos.filter((evento) => evento.tipo !== 'aniversario').length} cumpleaños · ${eventos.filter((evento) => evento.tipo === 'aniversario').length} aniversarios laborales`;
const detalleEvento = (evento, mes) =>
    `${evento.dia} de ${mes.nombre}: ${nombreEvento(evento)}${evento.ajustado ? ' (29 de febrero)' : ''}\n${evento.departamentos.join(' · ') || 'Sin departamento asignado'}`;

export async function generarCalendarioPdf(datos, opciones = {}) {
    const unaPagina =
        datos.vista === 'anual' && opciones.distribucion === 'una_pagina';
    const doc = crearDocumento({
        ...opciones,
        orientacion:
            opciones.orientacion ?? (unaPagina ? 'portrait' : 'landscape'),
    });
    doc.setProperties({
        title: `${tituloCalendario} ${datos.anio} · ${datos.vista}`,
    });
    const area = datos.departamento?.nombre ?? 'Todos los departamentos';
    if (unaPagina) {
        dibujarResumenAnual(doc, datos, area);
        pies(
            doc,
            `${tituloCalendario} · ${datos.anio} · Sin edades ni años de nacimiento`,
        );
        return doc;
    }
    let primera = true;
    for (const mes of datos.meses) {
        if (!primera) doc.addPage();
        primera = false;
        dibujarMesConDetalles(doc, datos, mes, area);
    }
    pies(
        doc,
        `${tituloCalendario} · ${datos.anio} · Sin edades ni años de nacimiento`,
    );
    return doc;
}

function dibujarCalendarioMensual(doc, mes, top, width, bottom) {
    const cellWidth = width / 7,
        cellHeight = (bottom - top - 20) / 6;
    doc.setFillColor(TEMA.background).rect(28, top, width, 20, 'F');
    diasSemana.forEach((day, index) => {
        doc.setTextColor(TEMA.muted)
            .setFontSize(9)
            .text(day, 28 + cellWidth * (index + 0.5), top + 14, {
                align: 'center',
            });
    });
    mes.dias.forEach((day, index) => {
        const x = 28 + (index % 7) * cellWidth,
            y = top + 20 + Math.floor(index / 7) * cellHeight;
        doc.setDrawColor(TEMA.border)
            .setLineWidth(0.5)
            .setFillColor(day.eventos.length ? TEMA.greenSoft : TEMA.white)
            .rect(x, y, cellWidth, cellHeight, 'FD');
        doc.setTextColor(day.del_mes ? TEMA.dark : TEMA.muted)
            .setFontSize(10)
            .text(String(day.dia), x + 6, y + 14);
        let cursor = y + 28;
        for (const event of day.eventos) {
            const rows = lineas(doc, nombreEvento(event), cellWidth - 12, 8);
            const space = rows.length * 10.8 + 4;
            if (cursor + space > y + cellHeight - 15) {
                doc.setTextColor(TEMA.greenInk)
                    .setFontSize(7)
                    .text('Ver detalle', x + 6, y + cellHeight - 6);
                break;
            }
            doc.setTextColor(
                event.tipo === 'aniversario' ? TEMA.dark : TEMA.greenInk,
            ).text(rows, x + 6, cursor);
            cursor += space;
        }
    });
}

function dibujarMesConDetalles(doc, datos, mes, area) {
    const width = doc.internal.pageSize.getWidth(),
        height = doc.internal.pageSize.getHeight();
    const calendarWidth = (width - 56 - 20) * 0.6;
    const x = 28 + calendarWidth + 20,
        detailWidth = width - 28 - x,
        bottom = height - 56;
    const fontSize = 9,
        lineHeight = fontSize * 1.35,
        gap = 12;
    let cursor, start;
    const dibujarPagina = (continuacion = false) => {
        if (continuacion) doc.addPage();
        const subtitle = `${area} · ${resumenEventos(mes.eventos)} · Empleados y departamentos vigentes al ${datos.referencia.split('-').reverse().join('/')}`;
        const top = cabecera(
            doc,
            `${mes.nombre} ${datos.anio} · ${tituloCalendario}${continuacion ? ' (continuación)' : ''}`,
            subtitle,
        );
        dibujarCalendarioMensual(doc, mes, top, calendarWidth, bottom);
        doc.setDrawColor(TEMA.border)
            .setLineWidth(0.5)
            .line(x - 10, top, x - 10, bottom);
        doc.setTextColor(TEMA.greenInk)
            .setFontSize(11)
            .text('Detalle de celebraciones', x, top + 14);
        doc.setFontSize(8)
            .setTextColor(TEMA.muted)
            .text(notaFebrero, 28, height - 34);
        start = top + 36;
        cursor = start;
    };
    dibujarPagina();
    if (!mes.eventos.length) {
        doc.setTextColor(TEMA.muted).text(
            lineas(doc, 'Sin celebraciones este mes.', detailWidth, fontSize),
            x,
            cursor,
        );
        return;
    }
    for (const event of mes.eventos) {
        const rows = lineas(
            doc,
            detalleEvento(event, mes),
            detailWidth,
            fontSize,
        );
        // Keep each entry together when possible; long entries may continue
        // beside a repeated calendar without clipping or dropping any text.
        if (cursor > start && cursor + (rows.length - 1) * lineHeight > bottom)
            dibujarPagina(true);
        while (rows.length) {
            const count = Math.max(
                1,
                Math.floor((bottom - cursor) / lineHeight) + 1,
            );
            const visible = rows.splice(0, count);
            doc.setTextColor(TEMA.dark)
                .setFontSize(fontSize)
                .text(visible, x, cursor);
            cursor += visible.length * lineHeight + gap;
            if (rows.length) dibujarPagina(true);
        }
    }
}

function dibujarResumenAnual(doc, datos, area) {
    const width = doc.internal.pageSize.getWidth(),
        height = doc.internal.pageSize.getHeight();
    const eventos = datos.meses.flatMap((mes) => mes.eventos);
    const top = cabecera(
        doc,
        `${tituloCalendario} ${datos.anio}`,
        `${area} · ${resumenEventos(eventos)} · Empleados y departamentos vigentes al ${datos.referencia.split('-').reverse().join('/')}`,
    );
    const gap = 10,
        columns = 3,
        rows = 4;
    const cardWidth = (width - 56 - gap * (columns - 1)) / columns;
    const cardHeight = (height - top - 56 - gap * (rows - 1)) / rows;
    const detalles = [];

    datos.meses.forEach((mes, index) => {
        const x = 28 + (index % columns) * (cardWidth + gap);
        const y = top + Math.floor(index / columns) * (cardHeight + gap);
        doc.setDrawColor(TEMA.border)
            .setLineWidth(0.5)
            .setFillColor(TEMA.white)
            .rect(x, y, cardWidth, cardHeight, 'FD');
        doc.setFillColor(TEMA.greenSoft).rect(x, y, cardWidth, 23, 'F');
        doc.setTextColor(TEMA.greenInk)
            .setFontSize(10)
            .text(mes.nombre, x + 8, y + 15);
        doc.setTextColor(TEMA.muted)
            .setFontSize(7)
            .text(String(mes.eventos.length), x + cardWidth - 8, y + 15, {
                align: 'right',
            });

        const cellWidth = (cardWidth - 16) / 7,
            cellHeight = 11;
        diasSemana.forEach((day, dayIndex) => {
            doc.setTextColor(TEMA.muted)
                .setFontSize(6)
                .text(day, x + 8 + cellWidth * (dayIndex + 0.5), y + 34, {
                    align: 'center',
                });
        });
        mes.dias.forEach((day, dayIndex) => {
            const center = x + 8 + cellWidth * ((dayIndex % 7) + 0.5);
            const baseline = y + 45 + Math.floor(dayIndex / 7) * cellHeight;
            if (day.eventos.length)
                doc.setFillColor(TEMA.greenSelected).rect(
                    center - cellWidth / 2,
                    baseline - 8,
                    cellWidth,
                    cellHeight,
                    'F',
                );
            doc.setTextColor(
                day.del_mes
                    ? day.eventos.length
                        ? TEMA.greenInk
                        : TEMA.dark
                    : TEMA.muted,
            )
                .setFontSize(7)
                .text(String(day.dia), center, baseline, { align: 'center' });
        });

        let cursor = y + 113;
        const limit = y + cardHeight - 23;
        for (const evento of mes.eventos) {
            const text = `${evento.dia}: ${nombreEvento(evento)}`;
            const lines = lineas(doc, text, cardWidth - 16, 7);
            if (cursor + (lines.length - 1) * 9.45 > limit) {
                doc.setTextColor(TEMA.greenInk)
                    .setFontSize(7)
                    .text(
                        'Lista completa en el detalle',
                        x + 8,
                        y + cardHeight - 8,
                    );
                detalles.push({ mes, eventos: mes.eventos });
                break;
            }
            doc.setTextColor(TEMA.dark).text(lines, x + 8, cursor);
            cursor += lines.length * 9.45 + 2;
        }
        if (!mes.eventos.length)
            doc.setTextColor(TEMA.muted)
                .setFontSize(7)
                .text('Sin celebraciones este mes.', x + 8, cursor);
    });

    doc.setFontSize(7)
        .setTextColor(TEMA.muted)
        .text(notaFebrero, 28, height - 34);
    for (const { mes, eventos } of detalles)
        agregarDetalles(doc, datos, mes, eventos, area);
}

function agregarDetalles(doc, datos, mes, eventos, area) {
    const width = doc.internal.pageSize.getWidth(),
        height = doc.internal.pageSize.getHeight();
    let cursor = height;
    const newPage = () => {
        doc.addPage();
        cursor =
            cabecera(
                doc,
                `${mes.nombre} ${datos.anio} · Detalle de celebraciones`,
                area,
            ) + 4;
    };
    for (const event of eventos) {
        const text = detalleEvento(event, mes);
        const space = lineas(doc, text, width - 72, 10).length * 13.5 + 14;
        if (cursor + space > height - 45) newPage();
        cursor = bloque(doc, text, 36, cursor, width - 72) + 14;
    }
}
