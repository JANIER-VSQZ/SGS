import { jsPDF } from 'jspdf';
import { TEMA } from './colores.js';

export function crearDocumento({
    formato = 'letter',
    orientacion = 'landscape',
} = {}) {
    const doc = new jsPDF({
        unit: 'pt',
        format: formato,
        orientation: orientacion,
        compress: true,
        putOnlyUsedFonts: true,
    });
    doc.setFont('helvetica');
    doc.setLineHeightFactor(1.35);
    doc.setProperties({
        title: 'Gestión institucional',
        author: 'Organigrama',
        creator: 'Organigrama local',
    });
    return doc;
}

export const limpiarTexto = (text) =>
    String(text ?? '')
        // eslint-disable-next-line no-control-regex -- Eliminar caracteres de control antes de generar el PDF.
        .replace(/[\x00-\x08\x0b\x0c\x0e-\x1f]/g, '')
        .replaceAll('\r', '');
export function lineas(doc, text, width, size = 10) {
    doc.setFontSize(size);
    return doc.splitTextToSize(limpiarTexto(text), width);
}

export function cabecera(doc, title, subtitle) {
    const width = doc.internal.pageSize.getWidth();
    doc.setTextColor(TEMA.greenDark).setFontSize(18);
    const titles = lineas(doc, title, width - 56, 18);
    doc.text(titles, 28, 35);
    let y = 35 + titles.length * 24;
    doc.setTextColor(TEMA.muted);
    const lines = lineas(doc, subtitle, width - 56, 9);
    doc.text(lines, 28, y);
    y += lines.length * 13;
    doc.setDrawColor(TEMA.border)
        .setLineWidth(0.6)
        .line(28, y, width - 28, y);
    return y + 16;
}

export function pies(doc, label) {
    const total = doc.getNumberOfPages();
    for (let page = 1; page <= total; page++) {
        doc.setPage(page);
        const width = doc.internal.pageSize.getWidth(),
            height = doc.internal.pageSize.getHeight();
        doc.setTextColor(TEMA.muted).setFontSize(8);
        doc.text(label, 28, height - 17);
        doc.text(`${page} / ${total}`, width - 28, height - 17, {
            align: 'right',
        });
    }
}

export function bloque(doc, text, x, y, width, size = 10, color = TEMA.dark) {
    const rows = lineas(doc, text, width, size);
    doc.setTextColor(color).text(rows, x, y);
    return y + rows.length * size * 1.35;
}
