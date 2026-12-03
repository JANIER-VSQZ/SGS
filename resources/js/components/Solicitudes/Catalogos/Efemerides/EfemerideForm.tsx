import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { store, update } from '@/routes/catalogos/efemerides';
import type {
    Efemeride,
    ProyectoParaEfemeride,
} from '@/types/Solicitudes/Catalogos/efemeride';

interface Props {
    efemeride: Efemeride | null;
    proyectos: ProyectoParaEfemeride[];
    onClose: () => void;
    onCloseAutoFocus: (event: Event) => void;
}

export default function EfemerideForm({
    efemeride,
    proyectos,
    onClose,
    onCloseAutoFocus,
}: Props) {
    const form = useForm({
        nombre: efemeride?.nombre ?? '',
        descripcion: efemeride?.descripcion ?? '',
        fecha: efemeride?.fecha ?? '',
        proyecto_id: efemeride?.proyecto_id ?? null,
        es_recurrente: efemeride?.es_recurrente ?? false,
    });

    function guardar(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        form.submit(efemeride ? update(efemeride.id) : store(), {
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
                        {efemeride ? 'Editar efeméride' : 'Nueva efeméride'}
                    </DialogTitle>
                    <DialogDescription>
                        Selecciona «Institucional» si la efeméride no pertenece
                        a un proyecto.
                    </DialogDescription>
                </DialogHeader>

                <form className="grid gap-4" onSubmit={guardar}>
                    <div className="grid gap-2">
                        <Label htmlFor="efemeride-nombre">Nombre</Label>
                        <Input
                            id="efemeride-nombre"
                            name="nombre"
                            required
                            maxLength={150}
                            value={form.data.nombre}
                            onChange={(event) =>
                                form.setData('nombre', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.nombre)}
                            aria-describedby={
                                form.errors.nombre
                                    ? 'efemeride-nombre-error'
                                    : undefined
                            }
                        />
                        <InputError
                            id="efemeride-nombre-error"
                            message={form.errors.nombre}
                        />
                    </div>

                    <div className="grid gap-2 sm:grid-cols-2 sm:gap-4">
                        <div className="grid content-start gap-2">
                            <Label htmlFor="efemeride-fecha">Fecha</Label>
                            <Input
                                id="efemeride-fecha"
                                name="fecha"
                                type="date"
                                required
                                value={form.data.fecha}
                                onChange={(event) =>
                                    form.setData('fecha', event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.fecha)}
                                aria-describedby={
                                    form.errors.fecha
                                        ? 'efemeride-fecha-error'
                                        : undefined
                                }
                            />
                            <InputError
                                id="efemeride-fecha-error"
                                message={form.errors.fecha}
                            />
                        </div>

                        <div className="grid min-w-0 content-start gap-2">
                            <Label htmlFor="efemeride-proyecto">Proyecto</Label>
                            <select
                                id="efemeride-proyecto"
                                name="proyecto_id"
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive"
                                value={form.data.proyecto_id ?? ''}
                                onChange={(event) => {
                                    const valor = event.target.value;
                                    form.setData(
                                        'proyecto_id',
                                        valor === '' ? null : Number(valor),
                                    );
                                }}
                                aria-invalid={Boolean(form.errors.proyecto_id)}
                                aria-describedby={
                                    form.errors.proyecto_id
                                        ? 'efemeride-proyecto-error'
                                        : undefined
                                }
                            >
                                <option value="">Institucional</option>
                                {proyectos.map((proyecto) => (
                                    <option
                                        key={proyecto.id}
                                        value={proyecto.id}
                                    >
                                        {proyecto.nombre}
                                        {!proyecto.activo && ' (inactivo)'}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                id="efemeride-proyecto-error"
                                message={form.errors.proyecto_id}
                            />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="efemeride-recurrencia"
                                name="es_recurrente"
                                checked={form.data.es_recurrente}
                                onCheckedChange={(checked) =>
                                    form.setData(
                                        'es_recurrente',
                                        checked === true,
                                    )
                                }
                                aria-invalid={Boolean(
                                    form.errors.es_recurrente,
                                )}
                                aria-describedby={
                                    form.errors.es_recurrente
                                        ? 'efemeride-recurrencia-error'
                                        : undefined
                                }
                            />
                            <Label htmlFor="efemeride-recurrencia">
                                Se repite cada año
                            </Label>
                        </div>
                        <InputError
                            id="efemeride-recurrencia-error"
                            message={form.errors.es_recurrente}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="efemeride-descripcion">
                            Descripción (opcional)
                        </Label>
                        <textarea
                            id="efemeride-descripcion"
                            name="descripcion"
                            rows={3}
                            maxLength={10000}
                            value={form.data.descripcion}
                            onChange={(event) =>
                                form.setData('descripcion', event.target.value)
                            }
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive"
                            aria-invalid={Boolean(form.errors.descripcion)}
                            aria-describedby={
                                form.errors.descripcion
                                    ? 'efemeride-descripcion-error'
                                    : undefined
                            }
                        />
                        <InputError
                            id="efemeride-descripcion-error"
                            message={form.errors.descripcion}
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
                            {form.processing ? 'Guardando…' : 'Guardar'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
