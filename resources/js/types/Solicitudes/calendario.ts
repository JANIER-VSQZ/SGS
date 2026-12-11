export type TipoEventoCalendario =
    | 'cobertura'
    | 'trabajo'
    | 'publicacion'
    | 'impresion'
    | 'entrega'
    | 'efemeride'
    | 'campana';

export type OpcionCalendario = { id: number; nombre: string };

export type RangoCalendario = { inicio: string; fin: string };

export type FiltrosCalendario = Partial<
    Record<
        'tipo' | 'proyecto_id' | 'responsable_id' | 'estado',
        string | number
    >
>;

export type EventoCalendario = {
    id: string;
    tipo: TipoEventoCalendario;
    titulo: string;
    inicio: string;
    fin: string | null;
    dia_completo: boolean;
    estado: string | null;
    vencido: boolean;
    proyecto: OpcionCalendario | null;
    responsables: OpcionCalendario[];
    descripcion: string | null;
    origen_id: number;
    url_origen: string | null;
};

export type RespuestaCalendario = {
    eventos: EventoCalendario[];
    opciones: {
        proyectos: OpcionCalendario[];
        responsables: OpcionCalendario[];
    };
};
