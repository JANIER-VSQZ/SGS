import { useForm } from '@inertiajs/react';
import { CampoEditable } from '@/components/Solicitudes/Iniciativas/Campos';
import {
    cancelar,
    confirmar,
    store,
    update,
} from '@/routes/trabajos/entregables/publicaciones';
import type {
    EntregableTrabajo,
    PlataformaEntregable,
    PublicacionEntregable,
} from '@/types/Solicitudes/entregable';
import type { Errores } from '@/types/Solicitudes/iniciativa';
import type { TrabajoGestion } from '@/types/Solicitudes/trabajo';
import FormularioTrabajoDialog from '../FormularioTrabajoDialog';
import type { CierreDialogoTrabajo } from '../FormularioTrabajoDialog';

export type OperacionPublicacion = 'editar' | 'confirmar' | 'cancelar';

type AccionPublicacion =
    | { accion: 'crear'; envio: string }
    | { accion: OperacionPublicacion; publicacion: PublicacionEntregable };

type Props = CierreDialogoTrabajo &
    AccionPublicacion & {
        trabajo: TrabajoGestion;
        entregable: EntregableTrabajo;
        plataformas: PlataformaEntregable[];
        recargar: () => void;
    };

const titulos = {
    crear: 'Registrar publicación',
    editar: 'Editar publicación',
    confirmar: 'Confirmar publicación',
    cancelar: 'Cancelar publicación',
};

export default function PublicacionDialog(props: Props) {
    const {
        accion,
        trabajo,
        entregable,
        plataformas,
        cerrar,
        devolverFoco,
        recargar,
    } = props;
    const publicacion = props.accion === 'crear' ? null : props.publicacion;
    const planificando = accion === 'crear' || accion === 'editar';
    const plataformaActual = publicacion && {
        id: publicacion.plataforma_id,
        nombre: publicacion.plataforma,
        activo: false,
    };
    const opcionesPlataforma =
        plataformaActual &&
        !plataformas.some(({ id }) => id === plataformaActual.id)
            ? [...plataformas, plataformaActual]
            : plataformas;
    const form = useForm({
        version: trabajo.version,
        plataforma_id: publicacion?.plataforma_id ?? null,
        texto_publicacion: publicacion?.texto_publicacion ?? '',
        observaciones: publicacion?.observaciones ?? '',
        fecha_programada: publicacion?.fecha_programada ?? '',
        fecha_publicacion: '',
        url_publicacion: '',
        motivo: '',
    });
    const errores: Errores = form.errors;

    function enviar() {
        const opciones = { preserveScroll: true, onSuccess: cerrar };

        if (props.accion === 'crear' || props.accion === 'editar') {
            form.transform(
                ({
                    version,
                    plataforma_id,
                    texto_publicacion,
                    observaciones,
                    fecha_programada,
                }) => ({
                    version,
                    plataforma_id,
                    texto_publicacion,
                    observaciones,
                    fecha_programada: fecha_programada || null,
                    ...(props.accion === 'crear' ? { envio: props.envio } : {}),
                }),
            );
            const ruta =
                props.accion === 'crear'
                    ? store([trabajo.codigo, entregable.id])
                    : update([
                          trabajo.codigo,
                          entregable.id,
                          props.publicacion.id,
                      ]);
            form.submit(ruta, opciones);
        } else if (props.accion === 'confirmar') {
            form.transform(
                ({ version, fecha_publicacion, url_publicacion }) => ({
                    version,
                    fecha_publicacion,
                    url_publicacion,
                }),
            );
            form.submit(
                confirmar([
                    trabajo.codigo,
                    entregable.id,
                    props.publicacion.id,
                ]),
                opciones,
            );
        } else {
            form.transform(({ version, motivo }) => ({ version, motivo }));
            form.submit(
                cancelar([trabajo.codigo, entregable.id, props.publicacion.id]),
                opciones,
            );
        }
    }

    return (
        <FormularioTrabajoDialog
            titulo={titulos[accion]}
            descripcion={
                publicacion
                    ? entregable.nombre + ' · ' + publicacion.plataforma
                    : entregable.nombre
            }
            accion={accion === 'editar' ? 'Guardar cambios' : titulos[accion]}
            destructivo={accion === 'cancelar'}
            procesando={form.processing}
            deshabilitado={
                Boolean(errores.version) ||
                (accion === 'editar' && !form.isDirty)
            }
            error={
                errores.version ??
                errores.trabajo ??
                errores.entregable ??
                errores.publicacion ??
                errores.envio ??
                errores.se_publica ??
                errores.archivos
            }
            cerrar={cerrar}
            devolverFoco={devolverFoco}
            recargar={errores.version ? recargar : undefined}
            enviar={enviar}
        >
            {planificando && (
                <>
                    <CampoEditable
                        campo={{
                            nombre: 'plataforma_id',
                            etiqueta: 'Plataforma',
                            tipo: 'select',
                            requerido: true,
                            opciones: opcionesPlataforma,
                        }}
                        valor={form.data.plataforma_id}
                        onChange={(valor) =>
                            form.setData(
                                'plataforma_id',
                                valor ? Number(valor) : null,
                            )
                        }
                        error={errores.plataforma_id}
                    />
                    <CampoEditable
                        campo={{
                            nombre: 'texto_publicacion',
                            etiqueta: 'Texto de la publicación',
                            tipo: 'parrafo',
                            requerido: true,
                            max: 10000,
                        }}
                        valor={form.data.texto_publicacion}
                        onChange={(valor) =>
                            form.setData('texto_publicacion', String(valor))
                        }
                        error={errores.texto_publicacion}
                    />
                    <CampoEditable
                        campo={{
                            nombre: 'fecha_programada',
                            etiqueta: 'Fecha y hora programadas',
                            tipo: 'datetime-local',
                            placeholder:
                                'Hora de Honduras. Deja el campo vacío para mantener la publicación pendiente.',
                        }}
                        valor={form.data.fecha_programada}
                        onChange={(valor) =>
                            form.setData('fecha_programada', String(valor))
                        }
                        error={errores.fecha_programada}
                    />
                    <CampoEditable
                        campo={{
                            nombre: 'observaciones',
                            etiqueta: 'Observaciones',
                            tipo: 'parrafo',
                            max: 10000,
                        }}
                        valor={form.data.observaciones}
                        onChange={(valor) =>
                            form.setData('observaciones', String(valor))
                        }
                        error={errores.observaciones}
                    />
                </>
            )}
            {accion === 'confirmar' && (
                <>
                    <CampoEditable
                        campo={{
                            nombre: 'fecha_publicacion',
                            etiqueta: 'Fecha y hora de publicación',
                            tipo: 'datetime-local',
                            requerido: true,
                            placeholder: 'Hora de Honduras.',
                        }}
                        valor={form.data.fecha_publicacion}
                        onChange={(valor) =>
                            form.setData('fecha_publicacion', String(valor))
                        }
                        error={errores.fecha_publicacion}
                    />
                    <CampoEditable
                        campo={{
                            nombre: 'url_publicacion',
                            etiqueta: 'URL de la publicación',
                            tipo: 'url',
                            requerido: true,
                            max: 2048,
                        }}
                        valor={form.data.url_publicacion}
                        onChange={(valor) =>
                            form.setData('url_publicacion', String(valor))
                        }
                        error={errores.url_publicacion}
                    />
                </>
            )}
            {accion === 'cancelar' && (
                <CampoEditable
                    campo={{
                        nombre: 'motivo',
                        etiqueta: 'Motivo de la cancelación',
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
