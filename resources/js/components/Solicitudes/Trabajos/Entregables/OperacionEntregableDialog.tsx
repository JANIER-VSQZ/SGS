import { useForm } from '@inertiajs/react';
import { CampoEditable } from '@/components/Solicitudes/Iniciativas/Campos';
import { destroy, entrega, impresion } from '@/routes/trabajos/entregables';
import type { EntregableTrabajo } from '@/types/Solicitudes/entregable';
import type { Errores } from '@/types/Solicitudes/iniciativa';
import type { TrabajoGestion } from '@/types/Solicitudes/trabajo';
import FormularioTrabajoDialog from '../FormularioTrabajoDialog';
import type { CierreDialogoTrabajo } from '../FormularioTrabajoDialog';

export type OperacionEntregable = 'impresion' | 'entrega' | 'eliminar';

export default function OperacionEntregableDialog({
    operacion,
    trabajo,
    entregable,
    cerrar,
    devolverFoco,
    recargar,
}: CierreDialogoTrabajo & {
    operacion: OperacionEntregable;
    trabajo: TrabajoGestion;
    entregable: EntregableTrabajo;
    recargar: () => void;
}) {
    const esImpresion = operacion === 'impresion';
    const esEntrega = operacion === 'entrega';
    const corrigiendo = esImpresion && entregable.permisos.corregirImpresion;
    const titulo = esImpresion
        ? corrigiendo
            ? 'Corregir impresión'
            : 'Registrar impresión'
        : esEntrega
          ? 'Registrar entrega'
          : 'Eliminar entregable';
    const campoFecha = esImpresion ? 'fecha_impresion' : 'fecha_entrega';
    const form = useForm({
        version: trabajo.version,
        cantidad_impresiones: entregable.cantidad_impresiones?.toString() ?? '',
        fecha:
            (esImpresion
                ? entregable.fecha_impresion
                : entregable.fecha_entrega) ?? '',
        motivo: '',
    });
    const errores: Errores = form.errors;

    function enviar() {
        const parametros: [string, number] = [trabajo.codigo, entregable.id];
        const opciones = { preserveScroll: true, onSuccess: cerrar };

        if (esImpresion) {
            form.transform(
                ({ version, cantidad_impresiones, fecha, motivo }) => ({
                    version,
                    cantidad_impresiones,
                    fecha_impresion: fecha,
                    ...(corrigiendo ? { motivo } : {}),
                }),
            );
            form.submit(impresion(parametros), opciones);
        } else if (esEntrega) {
            form.transform(({ version, fecha }) => ({
                version,
                fecha_entrega: fecha,
            }));
            form.submit(entrega(parametros), opciones);
        } else {
            form.transform(({ version }) => ({ version }));
            form.submit(destroy(parametros), opciones);
        }
    }

    return (
        <FormularioTrabajoDialog
            titulo={titulo}
            descripcion={
                operacion === 'eliminar'
                    ? 'Se retirará «' +
                      entregable.nombre +
                      '» de los entregables del trabajo.'
                    : entregable.nombre
            }
            accion={operacion === 'eliminar' ? 'Eliminar' : titulo}
            destructivo={operacion === 'eliminar'}
            procesando={form.processing}
            deshabilitado={Boolean(errores.version)}
            error={
                errores.version ??
                errores.trabajo ??
                errores.entregable ??
                errores.se_imprime ??
                errores.se_entrega ??
                errores.archivos
            }
            cerrar={cerrar}
            devolverFoco={devolverFoco}
            recargar={errores.version ? recargar : undefined}
            enviar={enviar}
        >
            {esImpresion && (
                <CampoEditable
                    campo={{
                        nombre: 'cantidad_impresiones',
                        etiqueta: 'Cantidad de impresiones',
                        tipo: 'number',
                        requerido: true,
                        min: 1,
                        limiteNumerico: 4294967295,
                        paso: 1,
                    }}
                    valor={form.data.cantidad_impresiones}
                    onChange={(valor) =>
                        form.setData('cantidad_impresiones', String(valor))
                    }
                    error={errores.cantidad_impresiones}
                />
            )}
            {(esImpresion || esEntrega) && (
                <CampoEditable
                    campo={{
                        nombre: campoFecha,
                        etiqueta: esImpresion
                            ? 'Fecha y hora de impresión'
                            : 'Fecha y hora de entrega',
                        tipo: 'datetime-local',
                        placeholder: 'Hora de Honduras.',
                        requerido: true,
                    }}
                    valor={form.data.fecha}
                    onChange={(valor) => form.setData('fecha', String(valor))}
                    error={errores[campoFecha]}
                />
            )}
            {corrigiendo && (
                <CampoEditable
                    campo={{
                        nombre: 'motivo',
                        etiqueta: 'Motivo de la corrección',
                        tipo: 'parrafo',
                        requerido: true,
                        max: 2000,
                    }}
                    valor={form.data.motivo}
                    onChange={(valor) => form.setData('motivo', String(valor))}
                    error={errores.motivo}
                />
            )}
        </FormularioTrabajoDialog>
    );
}
