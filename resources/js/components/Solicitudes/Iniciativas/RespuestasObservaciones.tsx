import InputError from '@/components/input-error';
import { claseControl } from '@/components/Solicitudes/CampoEditable';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { Errores } from '@/types/Solicitudes/campo';
import type { Catalogos } from '@/types/Solicitudes/iniciativa';
import type {
    Observacion,
    RespuestasRevision,
} from '@/types/Solicitudes/revision';
import { etiquetaObservacion } from './campos-revision';

export default function RespuestasObservaciones({
    observaciones,
    respuestas,
    actualizar,
    errores,
    catalogos,
}: {
    observaciones: Observacion[];
    respuestas: RespuestasRevision;
    actualizar: (respuestas: RespuestasRevision) => void;
    errores: Errores;
    catalogos: Catalogos;
}) {
    return (
        <section className="grid gap-3">
            <h3 className="font-semibold">Responder a Comunicaciones</h3>
            <p className="text-sm text-muted-foreground">
                Marca cada observación atendida o explica cómo la abordaste.
            </p>
            <InputError message={errores.respuestas} />
            <ul className="divide-y rounded-lg border px-4">
                {observaciones.map((observacion) => {
                    const id = observacion.id;
                    const respuesta = respuestas[id] ?? {
                        atendida: false,
                        respuesta: '',
                    };
                    const error =
                        errores['respuestas.' + id] ??
                        errores['respuestas.' + id + '.respuesta'];
                    return (
                        <li key={id} className="grid gap-2 py-3 text-sm">
                            <h4 className="font-medium wrap-break-word">
                                {etiquetaObservacion(catalogos, observacion)}
                            </h4>
                            <p className="wrap-break-word whitespace-pre-wrap">
                                {observacion.descripcion}
                            </p>
                            <label className="flex w-fit items-center gap-2">
                                <Checkbox
                                    checked={respuesta.atendida}
                                    onCheckedChange={(valor) =>
                                        actualizar({
                                            ...respuestas,
                                            [id]: {
                                                ...respuesta,
                                                atendida: valor === true,
                                            },
                                        })
                                    }
                                />
                                Marcar como atendida
                            </label>
                            <Label htmlFor={'respuesta-' + id}>Respuesta</Label>
                            <textarea
                                id={'respuesta-' + id}
                                rows={2}
                                className={claseControl}
                                maxLength={3000}
                                value={respuesta.respuesta}
                                aria-invalid={Boolean(error)}
                                aria-describedby={
                                    error ? 'respuesta-error-' + id : undefined
                                }
                                onChange={(evento) =>
                                    actualizar({
                                        ...respuestas,
                                        [id]: {
                                            ...respuesta,
                                            respuesta: evento.target.value,
                                        },
                                    })
                                }
                            />
                            <InputError
                                id={'respuesta-error-' + id}
                                message={error}
                            />
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
