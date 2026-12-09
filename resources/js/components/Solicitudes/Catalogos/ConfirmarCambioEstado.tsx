import { useForm } from '@inertiajs/react';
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
import { etiquetaRegistro } from '@/types/Solicitudes/Catalogos/catalogo';
import type {
    PropsDialogoCatalogo,
    RegistroCatalogo,
    RutasCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

interface Props extends PropsDialogoCatalogo {
    registro: RegistroCatalogo;
    estado: RutasCatalogo['estado'];
    variante?: 'catalogo' | 'proyecto';
}

export default function ConfirmarCambioEstado({
    registro,
    estado,
    variante = 'catalogo',
    onClose,
    onCloseAutoFocus,
}: Props) {
    const form = useForm({ activo: !registro.activo });
    const accion = registro.activo ? 'Desactivar' : 'Activar';
    const nombre = etiquetaRegistro(registro);
    const esProyecto = variante === 'proyecto';
    const titulo = accion + ' ' + (esProyecto ? 'proyecto' : nombre);
    const descripcion = esProyecto
        ? registro.activo
            ? 'El proyecto dejará de estar disponible para nuevas solicitudes y conservará sus registros históricos.'
            : 'El proyecto estará disponible nuevamente para nuevas solicitudes.'
        : registro.activo
          ? 'El registro dejará de estar disponible para nuevas operaciones. Las relaciones históricas se conservarán.'
          : 'El registro volverá a estar disponible para nuevas operaciones.';
    const textoBoton = esProyecto ? titulo : accion;
    const textoProcesando = esProyecto ? 'Procesando…' : 'Guardando…';

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !form.processing) onClose();
            }}
        >
            <DialogContent onCloseAutoFocus={onCloseAutoFocus}>
                <DialogHeader>
                    <DialogTitle>{titulo}</DialogTitle>
                    <DialogDescription>{descripcion}</DialogDescription>
                </DialogHeader>
                {esProyecto ? (
                    <>
                        <p className="rounded-md bg-muted p-3 text-sm font-medium wrap-anywhere">
                            {nombre}
                        </p>
                        <div aria-live="polite">
                            <InputError message={form.errors.activo} />
                        </div>
                    </>
                ) : (
                    <InputError role="alert" message={form.errors.activo} />
                )}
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
                    <Button
                        type="button"
                        variant={registro.activo ? 'destructive' : 'default'}
                        disabled={form.processing}
                        onClick={() =>
                            form.submit(estado(registro.id), {
                                preserveScroll: true,
                                onSuccess: onClose,
                            })
                        }
                    >
                        {form.processing ? textoProcesando : textoBoton}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
