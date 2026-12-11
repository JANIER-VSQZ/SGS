import {
    ejecuciones,
    estadosPublicacion,
} from '@/components/Solicitudes/opciones-trabajo';
import type { TipoEventoCalendario } from '@/types/Solicitudes/calendario';

export const zonaCalendario = 'America/Tegucigalpa';

export const tiposCalendario = {
    cobertura: { nombre: 'Cobertura', claro: '#1d4ed8', oscuro: '#93c5fd' },
    trabajo: { nombre: 'Trabajo', claro: '#b91c1c', oscuro: '#fca5a5' },
    publicacion: { nombre: 'Publicación', claro: '#6d28d9', oscuro: '#c4b5fd' },
    impresion: { nombre: 'Impresión', claro: '#9a3412', oscuro: '#fdba74' },
    entrega: { nombre: 'Entrega', claro: '#166534', oscuro: '#86efac' },
    efemeride: { nombre: 'Efeméride', claro: '#475569', oscuro: '#cbd5e1' },
    campana: { nombre: 'Campaña', claro: '#0e7490', oscuro: '#67e8f9' },
} satisfies Record<
    TipoEventoCalendario,
    { nombre: string; claro: string; oscuro: string }
>;

export const opcionesTipoCalendario = Object.entries(tiposCalendario).map(
    ([id, tipo]) => ({ id, ...tipo }),
);

export const estadosCalendario = [
    ...ejecuciones,
    { id: 'programada', nombre: estadosPublicacion.programada },
    { id: 'publicada', nombre: estadosPublicacion.publicada },
    { id: 'cancelada', nombre: estadosPublicacion.cancelada },
    { id: 'realizado', nombre: 'Realizado' },
];
