import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import InputError from '@/components/input-error';
import CampoEditable from '@/components/Solicitudes/CampoEditable';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/trabajos/entregables';
import type { LimitesAdjuntos } from '@/types/Solicitudes/adjunto';
import type { Errores } from '@/types/Solicitudes/campo';
import type {
    DestinoEntregable,
    EntregableTrabajo,
    UsoEntregable,
} from '@/types/Solicitudes/entregable';
import type { TrabajoGestion } from '@/types/Solicitudes/trabajo';
import FormularioTrabajoDialog from '../FormularioTrabajoDialog';
import type { CierreDialogoTrabajo } from '../FormularioTrabajoDialog';
import ArchivosEntregableForm from './ArchivosEntregableForm';
import type { ArchivoEntregableNuevo } from './ArchivosEntregableForm';

const destinos = [
    { campo: 'se_publica', destino: 'publicacion', etiqueta: 'Se publica' },
    { campo: 'se_imprime', destino: 'impresion', etiqueta: 'Se imprime' },
    { campo: 'se_entrega', destino: 'entrega', etiqueta: 'Se entrega' },
] as const satisfies ReadonlyArray<{
    campo: string;
    destino: DestinoEntregable;
    etiqueta: string;
}>;

export default function EntregableDialog({
    trabajo,
    entregable,
    envio,
    usos,
    limites,
    verInterno,
    cerrar,
    devolverFoco,
    recargar,
}: CierreDialogoTrabajo & {
    trabajo: TrabajoGestion;
    entregable?: EntregableTrabajo;
    envio?: string;
    usos: UsoEntregable[];
    limites: LimitesAdjuntos;
    verInterno: boolean;
    recargar: () => void;
}) {
    const id = useId();
    const form = useForm({
        version: trabajo.version,
        nombre: entregable?.nombre ?? '',
        descripcion: entregable?.descripcion ?? '',
        observaciones: entregable?.observaciones ?? '',
        se_publica: entregable?.se_publica ?? false,
        se_imprime: entregable?.se_imprime ?? false,
        se_entrega: entregable?.se_entrega ?? false,
        archivos: [] as ArchivoEntregableNuevo[],
        archivos_eliminados: [] as number[],
    });
    const errores: Errores = form.errors;
    const permitirCompartir =
        trabajo.iniciativa.origen === 'solicitud' && form.data.se_entrega;
    const editarArchivos = entregable?.permisos.editarArchivos ?? true;

    function enviar() {
        form.transform(
            ({ archivos, archivos_eliminados, observaciones, ...campos }) => {
                const datos = {
                    ...campos,
                    ...(verInterno ? { observaciones } : {}),
                    archivos: archivos.map(
                        ({
                            uso_archivo_id,
                            es_interno,
                            archivo,
                            url_externa,
                        }) => ({
                            uso_archivo_id,
                            es_interno: !permitirCompartir || es_interno,
                            ...(archivo ? { archivo } : { url_externa }),
                        }),
                    ),
                };

                return entregable
                    ? { ...datos, archivos_eliminados }
                    : { ...datos, envio };
            },
        );

        const opciones = { preserveScroll: true, onSuccess: cerrar };
        if (entregable && form.data.archivos.some(({ archivo }) => archivo)) {
            form.post(
                update.form([trabajo.codigo, entregable.id]).action,
                opciones,
            );
        } else {
            form.submit(
                entregable
                    ? update([trabajo.codigo, entregable.id])
                    : store(trabajo.codigo),
                opciones,
            );
        }
    }

    return (
        <FormularioTrabajoDialog
            titulo={entregable ? 'Editar entregable' : 'Nuevo entregable'}
            descripcion={
                entregable
                    ? entregable.nombre
                    : 'Selecciona los destinos del producto y agrega al menos un archivo o enlace.'
            }
            accion={entregable ? 'Guardar cambios' : 'Registrar entregable'}
            procesando={form.processing}
            deshabilitado={
                Boolean(errores.version) || Boolean(entregable && !form.isDirty)
            }
            error={
                errores.version ??
                errores.trabajo ??
                errores.entregable ??
                errores.envio
            }
            cerrar={cerrar}
            devolverFoco={devolverFoco}
            recargar={errores.version ? recargar : undefined}
            enviar={enviar}
        >
            <CampoEditable
                campo={{
                    nombre: 'nombre',
                    etiqueta: 'Nombre del producto',
                    requerido: true,
                    max: 150,
                }}
                valor={form.data.nombre}
                onChange={(valor) => form.setData('nombre', String(valor))}
                error={errores.nombre}
            />
            <CampoEditable
                campo={{
                    nombre: 'descripcion',
                    etiqueta: 'Descripción',
                    tipo: 'parrafo',
                    max: 10000,
                }}
                valor={form.data.descripcion}
                onChange={(valor) => form.setData('descripcion', String(valor))}
                error={errores.descripcion}
            />
            <fieldset
                className="grid gap-2 rounded-md border p-3"
                aria-describedby={
                    errores.destinos ? id + '-destinos' : undefined
                }
            >
                <legend className="px-1 text-sm font-medium">Destinos</legend>
                <div className="flex flex-wrap gap-x-5 gap-y-3">
                    {destinos.map(({ campo, destino, etiqueta }) => {
                        const bloqueado =
                            entregable?.permisos.destinosBloqueados[destino];
                        const control = id + '-' + campo;
                        const ayuda = bloqueado
                            ? 'Este destino tiene operaciones registradas.'
                            : errores[campo];

                        return (
                            <div key={campo} className="grid gap-1">
                                <div className="flex items-center gap-2">
                                    <Checkbox
                                        id={control}
                                        checked={form.data[campo]}
                                        disabled={bloqueado}
                                        aria-describedby={
                                            ayuda
                                                ? control + '-ayuda'
                                                : undefined
                                        }
                                        aria-invalid={Boolean(errores[campo])}
                                        onCheckedChange={(valor) =>
                                            form.setData(campo, valor === true)
                                        }
                                    />
                                    <Label htmlFor={control}>{etiqueta}</Label>
                                </div>
                                {bloqueado && (
                                    <p
                                        id={control + '-ayuda'}
                                        className="text-xs text-muted-foreground"
                                    >
                                        {ayuda}
                                    </p>
                                )}
                                {!bloqueado && (
                                    <InputError
                                        id={control + '-ayuda'}
                                        message={errores[campo]}
                                    />
                                )}
                            </div>
                        );
                    })}
                </div>
                <InputError id={id + '-destinos'} message={errores.destinos} />
            </fieldset>
            {verInterno && (
                <CampoEditable
                    campo={{
                        nombre: 'observaciones',
                        etiqueta: 'Observaciones internas',
                        tipo: 'parrafo',
                        max: 10000,
                    }}
                    valor={form.data.observaciones}
                    onChange={(valor) =>
                        form.setData('observaciones', String(valor))
                    }
                    error={errores.observaciones}
                />
            )}
            <ArchivosEntregableForm
                existentes={entregable?.archivos ?? []}
                nuevos={form.data.archivos}
                eliminados={form.data.archivos_eliminados}
                usos={usos}
                limites={limites}
                errores={errores}
                editable={editarArchivos}
                permitirCompartir={permitirCompartir}
                cambiarNuevos={(nuevos) => form.setData('archivos', nuevos)}
                cambiarEliminados={(eliminados) =>
                    form.setData('archivos_eliminados', eliminados)
                }
            />
            {form.processing && form.progress && (
                <progress
                    className="w-full"
                    value={form.progress.percentage}
                    max={100}
                    aria-label="Progreso de la carga"
                />
            )}
        </FormularioTrabajoDialog>
    );
}
