export interface Patrocinador {
    id: number;
    nombre: string;
    activo: boolean;
}

export interface PermisosPatrocinadores {
    ver: boolean;
    crear: boolean;
    editar: boolean;
    cambiarEstado: boolean;
}
