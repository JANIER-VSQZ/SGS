import { MessageSquarePlus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type {
    Catalogos,
    Formulario,
    IniciativaDetalle,
    Persona,
} from '@/types/Solicitudes/iniciativa';
import BotonObservar from './BotonObservar';
import { CamposLectura } from './Campos';
import {
    camposGenerales,
    camposPlanificacion,
    fechaVisible,
    origenes,
} from './campos-iniciativa';
import type { DestinoRevision } from './campos-revision';
import SeccionAdjuntosLectura from './SeccionAdjuntosLectura';

export default function InformacionGeneralLectura({
    formulario,
    catalogos,
    persona,
    registro,
    observar,
    compacto,
}: {
    formulario: Pick<
        Formulario,
        'origen' | 'general' | 'planificacion' | 'adjuntos'
    >;
    catalogos: Catalogos;
    persona: Persona;
    registro?: Pick<
        IniciativaDetalle,
        'id' | 'creador' | 'fecha_registro' | 'fecha_envio'
    >;
    observar?: (destino: DestinoRevision) => void;
    compacto: boolean;
}) {
    const origen = origenes.find(
        (origen) => origen.id === formulario.origen,
    )?.nombre;

    return (
        <section
            className={cn(
                'grid min-w-0 rounded-lg border',
                compacto ? 'gap-2.5 bg-card p-3 sm:p-4' : 'gap-4 p-4 sm:p-5',
            )}
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="font-semibold">Información general</h3>
                {observar && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            observar({
                                tipo: 'general',
                                etiqueta: 'Observación general',
                            })
                        }
                    >
                        <MessageSquarePlus /> Observación general
                    </Button>
                )}
            </div>
            <dl
                className={cn(
                    'grid text-sm wrap-anywhere',
                    compacto
                        ? 'gap-x-4 gap-y-2 border-b pb-2.5 min-[360px]:grid-cols-2 [&_dt]:text-xs'
                        : 'gap-x-6 gap-y-4 sm:grid-cols-2',
                )}
            >
                <div>
                    <dt className="text-muted-foreground">Origen</dt>
                    <dd>{origen}</dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">
                        {formulario.origen === 'solicitud'
                            ? 'Solicitante'
                            : 'Registrado por'}
                    </dt>
                    <dd>{persona.empleado ?? persona.nombre ?? '—'}</dd>
                </div>
                {persona.empleado && persona.nombre !== persona.empleado && (
                    <div>
                        <dt className="text-muted-foreground">
                            Cuenta de usuario
                        </dt>
                        <dd>{persona.nombre}</dd>
                    </div>
                )}
                {registro && formulario.origen === 'solicitud' && (
                    <div>
                        <dt className="text-muted-foreground">
                            Registrado por
                        </dt>
                        <dd>{registro.creador}</dd>
                    </div>
                )}
                {registro && (
                    <div>
                        <dt className="text-muted-foreground">
                            Fecha de registro
                        </dt>
                        <dd>{fechaVisible(registro.fecha_registro)}</dd>
                    </div>
                )}
                {registro?.fecha_envio && (
                    <div>
                        <dt className="text-muted-foreground">
                            Fecha de envío
                        </dt>
                        <dd>{fechaVisible(registro.fecha_envio)}</dd>
                    </div>
                )}
            </dl>
            <CamposLectura
                campos={camposGenerales(catalogos).filter(
                    (campo) =>
                        !compacto ||
                        observar ||
                        campo.nombre !== 'nombre_actividad',
                )}
                valores={formulario.general}
                compacto={compacto}
                accion={
                    observar &&
                    ((campo) => (
                        <BotonObservar
                            etiqueta={campo.etiqueta}
                            agregar={() =>
                                observar({
                                    tipo: 'campo',
                                    campo: campo.nombre,
                                    etiqueta: campo.etiqueta,
                                })
                            }
                        />
                    ))
                }
            />
            {formulario.origen === 'planificacion' && (
                <CamposLectura
                    campos={camposPlanificacion(catalogos)}
                    valores={formulario.planificacion}
                    compacto={compacto}
                />
            )}
            <SeccionAdjuntosLectura
                adjuntos={formulario.adjuntos}
                iniciativa={registro?.id}
                observar={observar}
                compacto={compacto}
            />
        </section>
    );
}
