export function fechaVisible(
    valor: unknown,
    opciones: Intl.DateTimeFormatOptions = {
        dateStyle: 'medium',
        timeStyle: 'short',
    },
): string {
    if (typeof valor !== 'string' || !valor) {
        return '—';
    }
    const fecha = new Date(valor);

    return Number.isNaN(fecha.getTime())
        ? valor
        : new Intl.DateTimeFormat('es-HN', opciones).format(fecha);
}

export function tamanoArchivo(bytes: number): string {
    const formato = new Intl.NumberFormat('es-HN', {
        maximumFractionDigits: 1,
    });
    return bytes >= 1024 * 1024
        ? formato.format(bytes / (1024 * 1024)) + ' MB'
        : formato.format(bytes / 1024) + ' KB';
}
