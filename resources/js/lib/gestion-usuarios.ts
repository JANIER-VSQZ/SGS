import type { Empleado, MotivoEmpleado } from '@/types/gestion-usuarios';

export const impedimentos = {
    empleado_inactivo: 'Empleado inactivo',
    sin_correo: 'Sin correo elegible',
    correo_invalido: 'Correo inválido',
    correo_duplicado: 'Correo ya registrado',
} satisfies Record<MotivoEmpleado, string>;

export const claseSelectorUsuarios =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive';
export function etiquetaRol(nombre: string) {
    const etiqueta = nombre.replaceAll('_', ' ');

    return etiqueta.charAt(0).toLocaleUpperCase('es-HN') + etiqueta.slice(1);
}

export function etiquetaCorreo(
    empleado: Pick<Empleado, 'tipo_correo' | 'correo_principal'>,
) {
    if (!empleado.tipo_correo) {
        return '—';
    }

    const tipo =
        empleado.tipo_correo === 'institucional' ? 'Institucional' : 'Personal';

    return empleado.correo_principal ? tipo + ' principal' : tipo;
}
