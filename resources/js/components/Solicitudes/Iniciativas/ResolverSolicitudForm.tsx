import { useForm } from '@inertiajs/react';
import { useId, useState } from 'react';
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
import { resolver } from '@/routes/solicitudes/aprobaciones';
import type { BorradorObservacion } from '@/types/Solicitudes/revision';

type Decision = 'aceptada' | 'rechazada' | 'requiere_cambios';
type DatosDecision = {
    decision: Decision;
    motivo: string;
    version: number;
    observaciones: BorradorObservacion[];
    confirmadas: number[];
};

const decisiones: Record<Decision, string> = {
    aceptada: 'Aceptar solicitud',
    rechazada: 'Rechazar solicitud',
    requiere_cambios: 'Solicitar cambios',
};

export default function ResolverSolicitudForm({
    codigo,
    version,
    cantidad,
    puedeSolicitarCambios,
    observaciones,
    resumen,
    confirmadas,
    pendientes,
    alGuardar,
}: {
    codigo: string;
    version: number;
    cantidad: number;
    puedeSolicitarCambios: boolean;
    observaciones: BorradorObservacion[];
    resumen: string[];
    confirmadas: number[];
    pendientes: number;
    alGuardar: () => void;
}) {
    const [abierto, setAbierto] = useState(false);
    const motivoId = useId();
    const form = useForm<DatosDecision>({
        decision: 'aceptada',
        motivo: '',
        version,
        observaciones: [],
        confirmadas: [],
    });

    const esRechazo = form.data.decision === 'rechazada';
    const solicitaCambios = form.data.decision === 'requiere_cambios';
    const titulo = decisiones[form.data.decision];
    const erroresDecision = Object.entries(form.errors).filter(
        ([campo]) => campo !== 'motivo' && campo !== 'version',
    );

    function abrir(decision: Decision) {
        form.clearErrors();
        form.setData({
            decision,
            motivo: '',
            version,
            observaciones: decision === 'requiere_cambios' ? observaciones : [],
            confirmadas,
        });
        setAbierto(true);
    }

    function confirmar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        if (form.processing) {
            return;
        }
        form.patch(resolver.url({ iniciativa: codigo }), {
            preserveScroll: true,
            onSuccess: () => {
                setAbierto(false);
                alGuardar();
            },
            onError: (errores) => {
                if (errores.version) {
                    setAbierto(false);
                }
            },
        });
    }

    return (
        <section className="grid gap-3 rounded-xl border bg-card p-4 sm:p-5">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <h2 className="text-lg leading-snug font-semibold">
                    Decisión de Comunicaciones
                </h2>
                <p className="text-xs text-muted-foreground">
                    Versión actual {version}
                </p>
            </div>
            <InputError message={form.errors.version} role="alert" />
            {cantidad === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No hay trabajos disponibles para decidir en esta revisión.
                </p>
            ) : (
                <>
                    {confirmadas.length < pendientes && (
                        <p className="text-sm text-muted-foreground">
                            Para aceptar, confirma las observaciones resueltas
                            en el historial.
                        </p>
                    )}
                    {puedeSolicitarCambios && observaciones.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Agrega una observación para solicitar cambios.
                        </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            disabled={
                                form.processing ||
                                confirmadas.length < pendientes
                            }
                            onClick={() => abrir('aceptada')}
                        >
                            {decisiones.aceptada}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            onClick={() => abrir('rechazada')}
                        >
                            {decisiones.rechazada}
                        </Button>
                        {puedeSolicitarCambios && (
                            <Button
                                type="button"
                                variant="outline"
                                disabled={
                                    form.processing ||
                                    observaciones.length === 0
                                }
                                onClick={() => abrir('requiere_cambios')}
                            >
                                {decisiones.requiere_cambios}
                            </Button>
                        )}
                    </div>
                </>
            )}
            <Dialog
                open={abierto && cantidad > 0}
                onOpenChange={(siguiente) =>
                    !form.processing && setAbierto(siguiente)
                }
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{titulo}</DialogTitle>
                        <DialogDescription>
                            {solicitaCambios
                                ? 'El solicitante recibirá estas observaciones en el detalle de la solicitud.'
                                : cantidad === 1
                                  ? 'La decisión se aplicará al trabajo por revisar.'
                                  : `La decisión se aplicará a los ${cantidad} trabajos por revisar.`}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={confirmar} className="grid gap-4">
                        {erroresDecision.map(([campo, error]) => (
                            <InputError
                                key={campo}
                                message={error}
                                role="alert"
                            />
                        ))}
                        {solicitaCambios && (
                            <ul className="max-h-60 list-disc space-y-1 overflow-auto pl-5 text-sm">
                                {resumen.map((item, indice) => (
                                    <li
                                        key={indice}
                                        className="wrap-break-word whitespace-pre-wrap"
                                    >
                                        {item}
                                    </li>
                                ))}
                            </ul>
                        )}
                        {confirmadas.length > 0 && (
                            <p className="text-sm text-muted-foreground">
                                Observaciones que se confirmarán como resueltas
                                · {confirmadas.length}
                            </p>
                        )}
                        {esRechazo && (
                            <div className="grid gap-2">
                                <Label htmlFor={motivoId}>
                                    Motivo del rechazo
                                </Label>
                                <textarea
                                    id={motivoId}
                                    className={claseControl}
                                    rows={4}
                                    required
                                    maxLength={3000}
                                    disabled={form.processing}
                                    value={form.data.motivo}
                                    onChange={(evento) =>
                                        form.setData(
                                            'motivo',
                                            evento.target.value,
                                        )
                                    }
                                    aria-invalid={Boolean(form.errors.motivo)}
                                    aria-describedby={
                                        form.errors.motivo
                                            ? motivoId + '-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id={motivoId + '-error'}
                                    message={form.errors.motivo}
                                />
                            </div>
                        )}
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => setAbierto(false)}
                            >
                                Volver
                            </Button>
                            <Button
                                type="submit"
                                variant={esRechazo ? 'destructive' : 'default'}
                                disabled={
                                    form.processing ||
                                    (esRechazo && !form.data.motivo.trim())
                                }
                            >
                                {form.processing ? 'Guardando…' : titulo}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </section>
    );
}
