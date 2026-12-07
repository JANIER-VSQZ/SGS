import type {
    Errores,
    Opcion,
    Valor,
    Valores,
} from '@/types/Solicitudes/iniciativa';

export type Campo = {
    nombre: string;
    etiqueta: string;
    tipo?:
        | 'texto'
        | 'parrafo'
        | 'datetime-local'
        | 'number'
        | 'url'
        | 'boolean'
        | 'select';
    placeholder?: string;
    requerido?: boolean;
    max?: number;
    min?: number;
    paso?: number;
    limiteNumerico?: number;
    opciones?: Opcion[];
};

export const texto = (
    nombre: string,
    etiqueta: string,
    placeholder: string,
    max = 255,
): Campo => ({
    nombre,
    etiqueta,
    placeholder,
    max,
});
export const parrafo = (
    nombre: string,
    etiqueta: string,
    placeholder: string,
): Campo => ({
    ...texto(nombre, etiqueta, placeholder, 10000),
    tipo: 'parrafo',
});
export const fecha = (
    nombre: string,
    etiqueta: string,
    requerido = false,
): Campo => ({
    nombre,
    etiqueta,
    tipo: 'datetime-local',
    placeholder: 'Selecciona la fecha y la hora.',
    requerido,
});
export const opcion = (
    nombre: string,
    etiqueta: string,
    opciones: Opcion[],
    placeholder: string,
    requerido = false,
): Campo => ({
    nombre,
    etiqueta,
    tipo: 'select',
    opciones,
    placeholder,
    requerido,
});
export const marca = (nombre: string, etiqueta: string): Campo => ({
    nombre,
    etiqueta,
    tipo: 'boolean',
});
export const enlace = (
    nombre: string,
    etiqueta: string,
    placeholder: string,
): Campo => ({
    nombre,
    etiqueta,
    tipo: 'url',
    max: 2048,
    placeholder,
});

export function extraerCampos(
    campos: Campo[],
    origen: object | null | undefined,
): Valores {
    return Object.fromEntries(
        campos.map((campo) => {
            const valor: unknown = origen && Reflect.get(origen, campo.nombre);
            if (
                typeof valor === 'string' ||
                typeof valor === 'number' ||
                typeof valor === 'boolean'
            ) {
                return [campo.nombre, valor];
            }

            return [campo.nombre, campo.tipo === 'boolean' ? false : null];
        }),
    );
}

export function esEnlace(valor: Valor | undefined): boolean {
    if (typeof valor !== 'string') {
        return false;
    }
    try {
        return ['http:', 'https:'].includes(new URL(valor).protocol);
    } catch {
        return false;
    }
}

export function validarCampos(
    campos: Campo[],
    valores: Valores,
    prefijo = '',
): Errores {
    const errores: Errores = {};
    for (const campo of campos) {
        const valor = valores[campo.nombre];
        const ruta = prefijo + campo.nombre;
        if (
            valor == null ||
            (typeof valor === 'string' && valor.trim() === '')
        ) {
            if (campo.requerido) {
                errores[ruta] = 'Este campo es obligatorio.';
            }
            continue;
        }
        if (campo.tipo === 'number') {
            const formatoValido =
                campo.paso === 0.01
                    ? /^\d+(\.\d{1,2})?$/.test(String(valor))
                    : Number.isInteger(Number(valor));
            if (
                !formatoValido ||
                Number(valor) < (campo.min ?? 0) ||
                Number(valor) > (campo.limiteNumerico ?? 4294967295)
            ) {
                errores[ruta] =
                    campo.paso === 0.01
                        ? 'Ingresa una medida válida con hasta dos decimales.'
                        : 'Ingresa un número entero dentro del rango permitido.';
            }
        } else if (campo.tipo === 'url' && !esEnlace(valor)) {
            errores[ruta] =
                'Ingresa un enlace válido que comience con http:// o https://.';
        } else if (
            typeof valor === 'string' &&
            campo.max &&
            valor.length > campo.max
        ) {
            errores[ruta] =
                'El texto supera el límite de ' + campo.max + ' caracteres.';
        }
    }
    return errores;
}

export function fechaVisible(valor: Valor | undefined): string {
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
