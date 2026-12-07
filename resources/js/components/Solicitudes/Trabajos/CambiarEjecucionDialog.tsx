import { useForm } from '@inertiajs/react';
import { CampoEditable } from '@/components/Solicitudes/Iniciativas/Campos';
import { update } from '@/routes/trabajos/ejecucion';
import type {
    AccionEjecucion,
    TrabajoGestion,
} from '@/types/Solicitudes/trabajo';
import FormularioTrabajoDialog from './FormularioTrabajoDialog';
import type { CierreDialogoTrabajo } from './FormularioTrabajoDialog';

export default function CambiarEjecucionDialog({
    trabajo,
    accion,
    cerrar,
    devolverFoco,
}: CierreDialogoTrabajo & {
    trabajo: TrabajoGestion;
    accion: AccionEjecucion;
}) {
    const cancelar = accion.destino === 'cancelado';
    const form = useForm({
        estado_ejecucion: accion.destino,
        version: trabajo.version,
        motivo: '',
    });

    return (
        <FormularioTrabajoDialog
            titulo={`${accion.etiqueta} trabajo`}
            descripcion={`Confirma la acción para «${trabajo.titulo}».`}
            accion={accion.etiqueta}
            destructivo={cancelar}
            procesando={form.processing}
            deshabilitado={
                (cancelar && !form.data.motivo.trim()) ||
                Boolean(form.errors.version)
            }
            error={form.errors.version ?? form.errors.estado_ejecucion}
            cerrar={cerrar}
            devolverFoco={devolverFoco}
            enviar={() =>
                form.patch(update.url(trabajo.codigo), {
                    preserveScroll: true,
                    onSuccess: cerrar,
                })
            }
        >
            {cancelar && (
                <CampoEditable
                    campo={{
                        nombre: 'motivo',
                        etiqueta: 'Motivo de cancelación',
                        tipo: 'parrafo',
                        requerido: true,
                        max: 3000,
                    }}
                    valor={form.data.motivo}
                    error={form.errors.motivo}
                    onChange={(valor) =>
                        form.setData('motivo', String(valor ?? ''))
                    }
                />
            )}
        </FormularioTrabajoDialog>
    );
}
