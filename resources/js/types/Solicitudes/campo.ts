export type Valor = string | number | boolean | number[] | null;
export type Valores = Record<string, Valor>;
export type Errores = Partial<Record<string, string>>;

export type Opcion = { id: number | string; nombre: string; activo?: boolean };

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
        | 'select'
        | 'seleccion-multiple';
    placeholder?: string;
    requerido?: boolean;
    max?: number;
    min?: number;
    paso?: number;
    limiteNumerico?: number;
    opciones?: Opcion[];
};
