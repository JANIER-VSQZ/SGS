import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/catalogos/proyectos';
import type { Patrocinador } from '@/types/Solicitudes/Catalogos/patrocinador';
import type {
    Proyecto,
    ProyectoFormData,
} from '@/types/Solicitudes/Catalogos/proyecto';

interface Props {
    proyecto: Proyecto | null;
    patrocinadores: Patrocinador[];
    onClose: () => void;
    onCloseAutoFocus: (event: Event) => void;
}

export default function ProyectoForm({
    proyecto,
    patrocinadores,
    onClose,
    onCloseAutoFocus,
}: Props) {
    const editando = proyecto !== null;

    const form = useForm<ProyectoFormData>({
        nombre: proyecto?.nombre ?? '',
        descripcion: proyecto?.descripcion ?? '',
        patrocinador_id: proyecto?.patrocinador_id ?? null,
        fecha_finalizacion: proyecto?.fecha_finalizacion ?? '',
    });

    function handleSubmit(e: SubmitEvent<HTMLFormElement>) {
        e.preventDefault();

        form.submit(proyecto ? update(proyecto.id) : store(), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !form.processing) onClose();
            }}
        >
            <DialogContent
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto"
                onCloseAutoFocus={onCloseAutoFocus}
            >
                <DialogHeader>
                    <DialogTitle>
                        {editando ? 'Editar proyecto' : 'Nuevo proyecto'}
                    </DialogTitle>
                    <DialogDescription>
                        El nombre debe ser único dentro del catálogo.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} className="grid gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="proyecto-nombre">
                            Nombre del proyecto
                        </Label>
                        <Input
                            id="proyecto-nombre"
                            name="nombre"
                            value={form.data.nombre}
                            onChange={(e) =>
                                form.setData('nombre', e.target.value)
                            }
                            maxLength={150}
                            required
                            aria-invalid={Boolean(form.errors.nombre)}
                            aria-describedby={
                                form.errors.nombre
                                    ? 'proyecto-nombre-error'
                                    : undefined
                            }
                        />
                        <div id="proyecto-nombre-error" aria-live="polite">
                            <InputError message={form.errors.nombre} />
                        </div>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="proyecto-descripcion">
                            Descripción (opcional)
                        </Label>
                        <textarea
                            id="proyecto-descripcion"
                            name="descripcion"
                            rows={3}
                            maxLength={10000}
                            value={form.data.descripcion}
                            onChange={(e) =>
                                form.setData('descripcion', e.target.value)
                            }
                            aria-invalid={Boolean(form.errors.descripcion)}
                            aria-describedby={
                                form.errors.descripcion
                                    ? 'proyecto-descripcion-error'
                                    : undefined
                            }
                            className="min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm"
                        />
                        <InputError
                            id="proyecto-descripcion-error"
                            message={form.errors.descripcion}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="proyecto-patrocinador">
                            Patrocinador (opcional)
                        </Label>
                        <select
                            id="proyecto-patrocinador"
                            name="patrocinador_id"
                            value={form.data.patrocinador_id ?? ''}
                            onChange={(e) =>
                                form.setData(
                                    'patrocinador_id',
                                    e.target.value === ''
                                        ? null
                                        : Number(e.target.value),
                                )
                            }
                            aria-invalid={Boolean(form.errors.patrocinador_id)}
                            aria-describedby={
                                form.errors.patrocinador_id
                                    ? 'proyecto-patrocinador-error'
                                    : undefined
                            }
                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-base shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive md:text-sm"
                        >
                            <option value="">Sin patrocinador</option>
                            {patrocinadores.map((patrocinador) => (
                                <option
                                    key={patrocinador.id}
                                    value={patrocinador.id}
                                >
                                    {patrocinador.nombre}
                                    {!patrocinador.activo && ' (inactivo)'}
                                </option>
                            ))}
                        </select>
                        <InputError
                            id="proyecto-patrocinador-error"
                            message={form.errors.patrocinador_id}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="proyecto-finalizacion">
                            Mes y año de finalización (opcional)
                        </Label>
                        <Input
                            id="proyecto-finalizacion"
                            name="fecha_finalizacion"
                            type="month"
                            min="1000-01"
                            max="9999-12"
                            placeholder="AAAA-MM"
                            value={form.data.fecha_finalizacion}
                            onChange={(e) =>
                                form.setData(
                                    'fecha_finalizacion',
                                    e.target.value,
                                )
                            }
                            aria-invalid={Boolean(
                                form.errors.fecha_finalizacion,
                            )}
                            aria-describedby={
                                form.errors.fecha_finalizacion
                                    ? 'proyecto-finalizacion-error'
                                    : undefined
                            }
                        />
                        <InputError
                            id="proyecto-finalizacion-error"
                            message={form.errors.fecha_finalizacion}
                            role="alert"
                        />
                    </div>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                            >
                                Cancelar
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing
                                ? 'Guardando…'
                                : editando
                                  ? 'Guardar cambios'
                                  : 'Registrar proyecto'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
