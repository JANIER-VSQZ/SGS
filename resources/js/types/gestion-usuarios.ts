import type { Pagina, RangoPagina } from '@/types/paginacion';

export type MotivoEmpleado =
    | 'empleado_inactivo'
    | 'sin_correo'
    | 'correo_invalido'
    | 'correo_duplicado';

export type Rol = { id: number; nombre: string };
export type Persona = { id: number; nombre: string; fotografia: string | null };
export type Usuario = Persona & {
    correo: string;
    empleado: string | null;
    roles: Rol[];
    activo: boolean;
    empleado_inactivo: boolean;
    es_propio: boolean;
    creado: string | null;
};
export type Empleado = Persona & {
    correo: string | null;
    tipo_correo: string | null;
    correo_principal: boolean;
    puesto: string | null;
    sede: string | null;
    activo: boolean;
    motivo: MotivoEmpleado | null;
};
type DatosPaginados<T> = Pagina<T> & RangoPagina;
type Filtros = {
    tab: 'usuarios' | 'empleados';
    q: string;
    estado: '' | 'activo' | 'inactivo';
    rol: number | null;
};
export type Permisos = {
    crear: boolean;
    cambiar_rol: boolean;
    cambiar_estado: boolean;
    restablecer: boolean;
};
export type GestionUsuariosProps = {
    usuarios: DatosPaginados<Usuario> | null;
    empleados: DatosPaginados<Empleado> | null;
    roles: Rol[];
    permisos: Permisos;
    filtros: Filtros;
    indicadores: {
        registrados: number;
        activos: number;
        inactivos: number;
        empleados_sin_cuenta: number;
    };
};
export type Operacion =
    | { tipo: 'crear'; empleado: Empleado }
    | { tipo: 'rol' | 'estado' | 'restablecer'; usuario: Usuario };
