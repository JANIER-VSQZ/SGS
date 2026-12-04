import { useForm } from '@inertiajs/react';
import type { ReactNode, SubmitEvent } from 'react';
import InputError from '@/components/input-error';
import { catalogoSelectClass } from '@/components/Solicitudes/Catalogos/CatalogoFilters';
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
import { store, update } from '@/routes/catalogos/efemerides';
import type { PropsDialogoCatalogo } from '@/types/Solicitudes/Catalogos/catalogo';
import { meses } from '@/types/Solicitudes/Catalogos/efemeride';
import type {
    Efemeride,
    ProyectoParaEfemeride,
} from '@/types/Solicitudes/Catalogos/efemeride';

interface Props extends PropsDialogoCatalogo {
    efemeride: Efemeride | null;
    proyectos: ProyectoParaEfemeride[];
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
        dia: String(efemeride?.dia ?? ''),
        mes: String(efemeride?.mes ?? ''),
        dias_anticipacion: String(efemeride?.dias_anticipacion ?? 0),
        proyecto_id: String(efemeride?.proyecto_id ?? ''),
        es_recurrente: efemeride?.es_recurrente ?? false,
    });

    function guardar(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();
        if (form.processing) return;

        form.transform((datos) => ({
            ...datos,
            fecha: datos.es_recurrente ? null : datos.fecha,
            dia: datos.es_recurrente ? datos.dia : null,
            mes: datos.es_recurrente ? datos.mes : null,
        }));
        form.submit(efemeride ? update(efemeride.id) : store(), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    const proyectosDisponibles = proyectos.filter(
        (proyecto) => proyecto.activo || proyecto.id === efemeride?.proyecto_id,
    );

    function vincularCampo(nombre: keyof typeof form.data) {
        const id = `efemeride-${nombre}`;
        const error = form.errors[nombre];
        return {
            id,
            name: nombre,
            'aria-invalid': Boolean(error),
            'aria-describedby': error ? `${id}-error` : undefined,
        };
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
                        Los campos con asterisco son obligatorios.
                    </DialogDescription>
                </DialogHeader>
                <form className="grid gap-4" onSubmit={guardar}>
                    <fieldset disabled={form.processing} className="grid gap-4">
                        <Campo
                            nombre="nombre"
                            etiqueta="Nombre"
                            requerido
                            error={form.errors.nombre}
                        >
                            <Input
                                {...vincularCampo('nombre')}
                                required
                                maxLength={150}
                                value={form.data.nombre}
                                onChange={(event) =>
                                    form.setData('nombre', event.target.value)
                                }
                            />
                        </Campo>
                        <Campo
                            nombre="es_recurrente"
                            etiqueta="Recurrencia"
                            requerido
                            error={form.errors.es_recurrente}
                        >
                            <select
                                {...vincularCampo('es_recurrente')}
                                className={catalogoSelectClass}
                                value={
                                    form.data.es_recurrente ? 'anual' : 'unica'
                                }
                                onChange={(event) => {
                                    form.setData({
                                        ...form.data,
                                        es_recurrente:
                                            event.target.value === 'anual',
                                        fecha: '',
                                        dia: '',
                                        mes: '',
                                    });
                                    form.clearErrors('fecha', 'dia', 'mes');
                                }}
                            >
                                <option value="unica">Fecha única</option>
                                <option value="anual">Anual</option>
                            </select>
                        </Campo>
                        {form.data.es_recurrente ? (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Campo
                                    nombre="dia"
                                    etiqueta="Día"
                                    requerido
                                    error={form.errors.dia}
                                >
                                    <Input
                                        {...vincularCampo('dia')}
                                        type="number"
                                        required
                                        min={1}
                                        max={31}
                                        value={form.data.dia}
                                        onChange={(event) =>
                                            form.setData(
                                                'dia',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Campo>
                                <Campo
                                    nombre="mes"
                                    etiqueta="Mes"
                                    requerido
                                    error={form.errors.mes}
                                >
                                    <select
                                        {...vincularCampo('mes')}
                                        className={catalogoSelectClass}
                                        required
                                        value={form.data.mes}
                                        onChange={(event) =>
                                            form.setData(
                                                'mes',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Seleccionar mes
                                        </option>
                                        {meses.map((mes, indice) => (
                                            <option
                                                key={mes}
                                                value={indice + 1}
                                            >
                                                {mes}
                                            </option>
                                        ))}
                                    </select>
                                </Campo>
                            </div>
                        ) : (
                            <Campo
                                nombre="fecha"
                                etiqueta="Fecha específica"
                                requerido
                                error={form.errors.fecha}
                            >
                                <Input
                                    {...vincularCampo('fecha')}
                                    type="date"
                                    required
                                    min="1000-01-01"
                                    max="9999-12-31"
                                    value={form.data.fecha}
                                    onChange={(event) =>
                                        form.setData(
                                            'fecha',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Campo>
                        )}
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Campo
                                nombre="dias_anticipacion"
                                etiqueta="Días de anticipación"
                                error={form.errors.dias_anticipacion}
                            >
                                <Input
                                    {...vincularCampo('dias_anticipacion')}
                                    type="number"
                                    min={0}
                                    max={65535}
                                    value={form.data.dias_anticipacion}
                                    onChange={(event) =>
                                        form.setData(
                                            'dias_anticipacion',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Campo>
                            <Campo
                                nombre="proyecto_id"
                                etiqueta="Proyecto"
                                error={form.errors.proyecto_id}
                            >
                                <select
                                    {...vincularCampo('proyecto_id')}
                                    className={catalogoSelectClass}
                                    value={form.data.proyecto_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'proyecto_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Institucional</option>
                                    {proyectosDisponibles.map((proyecto) => (
                                        <option
                                            key={proyecto.id}
                                            value={proyecto.id}
                                        >
                                            {proyecto.nombre}
                                            {proyecto.activo
                                                ? ''
                                                : ' (inactivo)'}
                                        </option>
                                    ))}
                                </select>
                            </Campo>
                        </div>
                        <Campo
                            nombre="descripcion"
                            etiqueta="Descripción"
                            error={form.errors.descripcion}
                        >
                            <textarea
                                {...vincularCampo('descripcion')}
                                rows={3}
                                maxLength={10000}
                                value={form.data.descripcion}
                                onChange={(event) =>
                                    form.setData(
                                        'descripcion',
                                        event.target.value,
                                    )
                                }
                                className="min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive"
                            />
                        </Campo>
                    </fieldset>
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

function Campo({
    nombre,
    etiqueta,
    requerido,
    error,
    children,
}: {
    nombre: string;
    etiqueta: string;
    requerido?: boolean;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid min-w-0 content-start gap-2">
            <Label htmlFor={`efemeride-${nombre}`}>
                {etiqueta}
                {requerido && <span aria-hidden="true">*</span>}
            </Label>
            {children}
            <InputError
                id={`efemeride-${nombre}-error`}
                role="alert"
                message={error}
            />
        </div>
    );
}
