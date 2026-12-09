import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { claseControl } from '@/components/Solicitudes/CampoEditable';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { cancelar } from '@/routes/iniciativas';
import type { Encabezado } from '@/types/Solicitudes/iniciativa';

export default function CancelarIniciativaDialog({
    iniciativa,
    cerrar,
}: {
    iniciativa: Encabezado;
    cerrar: () => void;
}) {
    const form = useForm({ motivo: '' });
    const id = useId();
    const error = form.errors.motivo;
    const titulo =
        iniciativa.origen === 'planificacion'
            ? 'Cancelar campaña'
            : 'Cancelar iniciativa';

    function enviar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        if (!form.processing) {
            form.patch(cancelar.url(iniciativa.id), {
                preserveScroll: true,
                onSuccess: cerrar,
            });
        }
    }

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !form.processing) cerrar();
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{titulo}</DialogTitle>
                    <DialogDescription>
                        Se cancelarán los trabajos elegibles de «
                        {iniciativa.nombre_actividad}». Los adjuntos y el
                        historial seguirán disponibles.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={enviar} className="grid gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor={id}>Motivo de cancelación</Label>
                        <textarea
                            id={id}
                            className={claseControl}
                            required
                            maxLength={3000}
                            rows={4}
                            value={form.data.motivo}
                            aria-invalid={Boolean(error)}
                            aria-describedby={error ? id + '-error' : undefined}
                            disabled={form.processing}
                            onChange={(evento) =>
                                form.setData('motivo', evento.target.value)
                            }
                        />
                        <InputError id={id + '-error'} message={error} />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            onClick={cerrar}
                        >
                            Volver
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={
                                form.processing || !form.data.motivo.trim()
                            }
                        >
                            {form.processing ? 'Cancelando…' : titulo}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
