import { useForm } from '@inertiajs/react';
import { CampoEditable } from '@/components/Solicitudes/Iniciativas/Campos';
import { update } from '@/routes/trabajos/programacion';
import type { Catalogos } from '@/types/Solicitudes/iniciativa';
import type { TrabajoGestion } from '@/types/Solicitudes/trabajo';
import FormularioTrabajoDialog from './FormularioTrabajoDialog';
import type { CierreDialogoTrabajo } from './FormularioTrabajoDialog';

export default function ProgramarTrabajoDialog({
    trabajo,
    prioridades,
    cerrar,
    devolverFoco,
}: CierreDialogoTrabajo & {
    trabajo: TrabajoGestion;
    prioridades: Catalogos['prioridades'];
}) {
    const form = useForm({
        version: trabajo.version,
        prioridad_operativa_id: trabajo.prioridad_operativa_id,
        fecha_inicio_programada: trabajo.fecha_inicio_programada,
        fecha_entrega_acordada: trabajo.fecha_entrega_acordada,
        indicaciones_internas: trabajo.indicaciones_internas,
    });
    const errorTrabajo = Object.entries(form.errors).find(
        ([campo]) => campo === 'trabajo',
    )?.[1];

    return (
        <FormularioTrabajoDialog
            titulo="Editar programación"
            descripcion="Define las fechas, la prioridad y las indicaciones para el equipo."
            procesando={form.processing}
            deshabilitado={!form.isDirty || Boolean(form.errors.version)}
            error={form.errors.version ?? errorTrabajo}
            cerrar={cerrar}
            devolverFoco={devolverFoco}
            enviar={() =>
                form.put(update.url(trabajo.codigo), {
                    preserveScroll: true,
                    onSuccess: cerrar,
                })
            }
        >
            <CampoEditable
                campo={{
                    nombre: 'prioridad_operativa_id',
                    etiqueta: 'Prioridad operativa',
                    tipo: 'select',
                    opciones: prioridades,
                    placeholder: 'Sin prioridad',
                }}
                valor={form.data.prioridad_operativa_id}
                error={form.errors.prioridad_operativa_id}
                onChange={(valor) =>
                    form.setData(
                        'prioridad_operativa_id',
                        valor ? Number(valor) : null,
                    )
                }
            />
            <div className="grid gap-4 sm:grid-cols-2">
                {(
                    [
                        {
                            nombre: 'fecha_inicio_programada',
                            etiqueta: 'Inicio previsto',
                        },
                        {
                            nombre: 'fecha_entrega_acordada',
                            etiqueta: 'Entrega acordada',
                        },
                    ] as const
                ).map(({ nombre, etiqueta }) => (
                    <CampoEditable
                        key={nombre}
                        campo={{ nombre, etiqueta, tipo: 'datetime-local' }}
                        valor={form.data[nombre]}
                        error={form.errors[nombre]}
                        onChange={(valor) =>
                            form.setData(nombre, valor ? String(valor) : null)
                        }
                    />
                ))}
            </div>
            <CampoEditable
                campo={{
                    nombre: 'indicaciones_internas',
                    etiqueta: 'Indicaciones internas',
                    tipo: 'parrafo',
                    max: 10000,
                }}
                valor={form.data.indicaciones_internas}
                error={form.errors.indicaciones_internas}
                onChange={(valor) =>
                    form.setData(
                        'indicaciones_internas',
                        valor ? String(valor) : null,
                    )
                }
            />
        </FormularioTrabajoDialog>
    );
}
