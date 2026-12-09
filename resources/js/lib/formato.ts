export function fechaVisible(valor: unknown): string {
    if (typeof valor !== 'string' || !valor) {
        return '—';
    }
    const fecha = new Date(valor);

    return Number.isNaN(fecha.getTime())
        ? valor
        : new Intl.DateTimeFormat('es-HN', {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(fecha);
}

export function tamanoArchivo(bytes: number): string {
    const formato = new Intl.NumberFormat('es-HN', {
        maximumFractionDigits: 1,
    });
    return bytes >= 1024 * 1024
        ? formato.format(bytes / (1024 * 1024)) + ' MB'
        : formato.format(bytes / 1024) + ' KB';
}
