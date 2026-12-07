import { useForm } from '@inertiajs/react';
import { useId, useState } from 'react';
import InputError from '@/components/input-error';
import { CampoEditable } from '@/components/Solicitudes/Iniciativas/Campos';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/trabajos/asignaciones';
import type {
    PersonaTrabajo,
    TrabajoGestion,
} from '@/types/Solicitudes/trabajo';
import FormularioTrabajoDialog from './FormularioTrabajoDialog';
import type { CierreDialogoTrabajo } from './FormularioTrabajoDialog';

export default function AsignarResponsablesDialog({
    trabajo,
    candidatos,
    cerrar,
    devolverFoco,
}: CierreDialogoTrabajo & {
    trabajo: TrabajoGestion;
    candidatos: PersonaTrabajo[];
}) {
    const id = useId();
    const [buscar, setBuscar] = useState('');
    const form = useForm({
        responsables_ids: trabajo.responsables.map(
            ({ usuario_id }) => usuario_id,
        ),
        responsable_principal_id:
            trabajo.responsables.find(({ principal }) => principal)
                ?.usuario_id ?? null,
        motivo: '',
        version: trabajo.version,
    });
    const {
        responsables_ids: seleccionados,
        responsable_principal_id: principal,
        motivo,
    } = form.data;
    const idsCandidatos = new Set(candidatos.map(({ id }) => id));
    const nombresActuales = trabajo.responsables.map(
        ({ usuario_id, nombre }) => ({ id: usuario_id, name: nombre }),
    );
    const opciones = [
        ...candidatos,
        ...nombresActuales.filter(({ id }) => !idsCandidatos.has(id)),
    ];
    const coincidencias = opciones.filter(({ name }) =>
        name.toLocaleLowerCase().includes(buscar.trim().toLocaleLowerCase()),
    );
    const requiereMotivo = trabajo.responsables.some(
        ({ usuario_id, principal: eraPrincipal }) =>
            !seleccionados.includes(usuario_id) ||
            eraPrincipal !== (principal === usuario_id),
    );
    const fueraDeEquipo = seleccionados.some((id) => !idsCandidatos.has(id));
    const errorResponsables =
        form.errors.responsables_ids ??
        Object.entries(form.errors).find(([campo]) =>
            campo.startsWith('responsables_ids.'),
        )?.[1];
    const errorTrabajo = Object.entries(form.errors).find(
        ([campo]) => campo === 'trabajo',
    )?.[1];

    function seleccionar(usuario: number, marcado: boolean) {
        const ids = marcado
            ? [...seleccionados, usuario]
            : seleccionados.filter((id) => id !== usuario);
        const elegidos = ids.filter((id) => idsCandidatos.has(id));
        const nuevoPrincipal =
            principal !== null && elegidos.includes(principal)
                ? principal
                : elegidos.length === 1
                  ? elegidos[0]
                  : null;
        form.setData({
            ...form.data,
            responsables_ids: ids,
            responsable_principal_id: nuevoPrincipal,
        });
        form.clearErrors(
            'responsables_ids',
            'responsable_principal_id',
            'motivo',
        );
    }

    return (
        <FormularioTrabajoDialog
            titulo={
                trabajo.responsables.length > 0
                    ? 'Cambiar responsables'
                    : 'Asignar responsables'
            }
            descripcion="Selecciona el equipo y elige un responsable principal."
            procesando={form.processing}
            deshabilitado={
                !form.isDirty ||
                fueraDeEquipo ||
                principal === null ||
                (requiereMotivo && !motivo.trim()) ||
                Boolean(form.errors.version)
            }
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
            {opciones.length > 0 ? (
                <div className="grid gap-2">
                    <Label htmlFor={`${id}-buscar`}>Buscar responsables</Label>
                    <Input
                        id={`${id}-buscar`}
                        type="search"
                        placeholder="Nombre del responsable"
                        value={buscar}
                        onChange={(evento) => setBuscar(evento.target.value)}
                    />
                    <fieldset
                        className="max-h-48 overflow-y-auto rounded-md border"
                        aria-label="Equipo de trabajo"
                        aria-describedby={
                            errorResponsables
                                ? `${id}-responsables-error`
                                : undefined
                        }
                    >
                        {coincidencias.length === 0 && (
                            <p className="p-3 text-sm text-muted-foreground">
                                Sin coincidencias.
                            </p>
                        )}
                        {coincidencias.map(({ id, name }) => (
                            <Label
                                key={id}
                                className="flex min-h-10 cursor-pointer items-center gap-2 border-b px-3 py-2 last:border-b-0 hover:bg-muted/40"
                            >
                                <Checkbox
                                    checked={seleccionados.includes(id)}
                                    disabled={
                                        !idsCandidatos.has(id) &&
                                        !seleccionados.includes(id)
                                    }
                                    onCheckedChange={(marcado) =>
                                        seleccionar(id, marcado === true)
                                    }
                                />
                                <span className="wrap-anywhere">
                                    {name}{' '}
                                    {!idsCandidatos.has(id) && (
                                        <span className="text-muted-foreground">
                                            (sin permiso vigente)
                                        </span>
                                    )}
                                </span>
                            </Label>
                        ))}
                    </fieldset>
                    <p
                        className="text-xs text-muted-foreground"
                        aria-live="polite"
                    >
                        {seleccionados.length}{' '}
                        {seleccionados.length === 1
                            ? 'persona seleccionada'
                            : 'personas seleccionadas'}
                    </p>
                    <InputError
                        id={`${id}-responsables-error`}
                        message={errorResponsables}
                        role="alert"
                    />
                    {fueraDeEquipo && (
                        <p className="text-sm text-muted-foreground">
                            Retira del equipo a las personas que ya no pueden
                            ejecutar trabajos.
                        </p>
                    )}
                </div>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No hay usuarios habilitados para ejecutar trabajos.
                </p>
            )}
            {seleccionados.length > 0 && (
                <CampoEditable
                    campo={{
                        nombre: 'responsable_principal_id',
                        etiqueta: 'Responsable principal',
                        tipo: 'select',
                        requerido: true,
                        opciones: candidatos
                            .filter(({ id }) => seleccionados.includes(id))
                            .map(({ id, name }) => ({ id, nombre: name })),
                    }}
                    valor={principal}
                    error={form.errors.responsable_principal_id}
                    onChange={(valor) =>
                        form.setData(
                            'responsable_principal_id',
                            valor ? Number(valor) : null,
                        )
                    }
                />
            )}
            {requiereMotivo && (
                <CampoEditable
                    campo={{
                        nombre: 'motivo',
                        etiqueta: 'Motivo del cambio',
                        tipo: 'parrafo',
                        requerido: true,
                        max: 3000,
                    }}
                    valor={motivo}
                    error={form.errors.motivo}
                    onChange={(valor) =>
                        form.setData('motivo', String(valor ?? ''))
                    }
                />
            )}
        </FormularioTrabajoDialog>
    );
}
