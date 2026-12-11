export function anclaEntregable(
    tipo: 'entregable' | 'publicacion',
    id: number,
) {
    return `${tipo}-${id}`;
}
