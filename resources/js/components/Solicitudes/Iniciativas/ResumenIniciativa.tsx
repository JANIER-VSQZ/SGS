import { FileText, Link2 } from 'lucide-react';
import type {
    Adjuntos,
    Catalogos,
    Formulario,
    Persona,
    TrabajoDetalle,
} from '@/types/Solicitudes/iniciativa';
import { EnlaceAdjunto, tamano } from './ArchivosAdjuntos';
import { CamposLectura } from './Campos';
import {
    camposGenerales,
    camposPlanificacion,
    camposTrabajo,
    fechaVisible,
    origenes,
} from './campos-iniciativa';
import { DetalleLectura } from './DetallesTrabajo';
import { EstadosTrabajo } from './EstadosTrabajo';

function AdjuntosLectura({
    adjuntos,
    iniciativa,
}: {
    adjuntos: Adjuntos;
    iniciativa?: number;
}) {
    const existentes = adjuntos.existentes.filter(
        (adjunto) => !adjuntos.eliminados.includes(adjunto.id),
    );
    if (existentes.length === 0 && adjuntos.nuevos.length === 0) {
        return <p className="text-sm text-muted-foreground">Sin adjuntos.</p>;
    }

    return (
        <ul className="divide-y text-sm">
            {existentes.map((adjunto) => (
                <li key={adjunto.id} className="flex items-start gap-2 py-2">
                    {adjunto.url_externa ? (
                        <Link2 className="size-4 shrink-0" />
                    ) : (
                        <FileText className="size-4 shrink-0" />
                    )}
                    <div className="min-w-0">
                        {iniciativa ? (
                            <EnlaceAdjunto
                                adjunto={adjunto}
                                iniciativa={iniciativa}
                            />
                        ) : (
                            adjunto.nombre
                        )}
                        <p className="text-xs text-muted-foreground">
                            {adjunto.uso}
                            {adjunto.tamano_bytes != null &&
                                ' · ' + tamano(adjunto.tamano_bytes)}
                            {adjunto.tipo && ' · ' + adjunto.tipo}
                        </p>
                    </div>
                </li>
            ))}
            {adjuntos.nuevos.map((adjunto) => (
                <li key={adjunto.clave} className="flex items-start gap-2 py-2">
                    {adjunto.archivo ? (
                        <FileText className="size-4 shrink-0" />
                    ) : (
                        <Link2 className="size-4 shrink-0" />
                    )}
                    <div className="min-w-0">
                        <p className="font-medium wrap-break-word">
                            {adjunto.archivo?.name ?? adjunto.url_externa}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {adjunto.archivo
                                ? tamano(adjunto.archivo.size)
                                : 'Enlace externo'}
                        </p>
                    </div>
                </li>
            ))}
        </ul>
    );
}

type Props = {
    formulario: Formulario;
    catalogos: Catalogos;
    persona: Persona;
    registro?: {
        id: number;
        creador: string;
        fecha_registro: string | null;
        fecha_envio: string | null;
        trabajos: TrabajoDetalle[];
    };
};

export default function ResumenIniciativa({
    formulario,
    catalogos,
    persona,
    registro,
}: Props) {
    const origen = origenes.find(
        (origen) => origen.id === formulario.origen,
    )?.nombre;
    return (
        <div className="grid gap-5">
            <section className="grid gap-4 rounded-lg border p-4 sm:p-5">
                <h3 className="font-semibold">Información general</h3>
                <dl className="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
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
                    {persona.empleado &&
                        persona.nombre !== persona.empleado && (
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
                    campos={camposGenerales(catalogos)}
                    valores={formulario.general}
                />
                {formulario.origen === 'planificacion' && (
                    <CamposLectura
                        campos={camposPlanificacion(catalogos)}
                        valores={formulario.planificacion}
                    />
                )}
                <div className="grid gap-2 border-t pt-3">
                    <h4 className="text-sm font-medium">Adjuntos generales</h4>
                    <AdjuntosLectura
                        adjuntos={formulario.adjuntos}
                        iniciativa={registro?.id}
                    />
                </div>
            </section>
            <section className="grid gap-3">
                <h3 className="font-semibold">Trabajos comunicacionales</h3>
                {formulario.trabajos.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        Sin trabajos registrados.
                    </p>
                )}
                {formulario.trabajos.map((trabajo) => {
                    const servicio = catalogos.servicios.find(
                        (servicio) => servicio.id === trabajo.servicio,
                    );
                    const detalle = registro?.trabajos.find(
                        (detalle) => detalle.id === trabajo.id,
                    );
                    return (
                        <article
                            key={trabajo.clave}
                            className="grid gap-4 rounded-lg border p-4 sm:p-5"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <div className="grid gap-1">
                                    <h4 className="font-medium">
                                        {trabajo.valores.titulo}
                                    </h4>
                                    <p className="text-sm text-muted-foreground">
                                        {servicio?.nombre}
                                        {detalle && ' · ' + detalle.codigo}
                                    </p>
                                </div>
                                {detalle && (
                                    <EstadosTrabajo trabajo={detalle} />
                                )}
                            </div>
                            <CamposLectura
                                campos={camposTrabajo(catalogos).filter(
                                    (campo) => campo.nombre !== 'titulo',
                                )}
                                valores={trabajo.valores}
                            />
                            <DetalleLectura
                                catalogos={catalogos}
                                codigo={servicio?.codigo}
                                trabajo={trabajo}
                            />
                            {detalle?.motivo_cancelacion && (
                                <p className="text-sm wrap-break-word whitespace-pre-wrap">
                                    <span className="font-medium">
                                        Motivo de cancelación
                                    </span>{' '}
                                    · {detalle.motivo_cancelacion}
                                </p>
                            )}
                            {detalle?.motivo_rechazo && (
                                <p className="text-sm wrap-break-word whitespace-pre-wrap">
                                    <span className="font-medium">
                                        Motivo de rechazo
                                    </span>{' '}
                                    · {detalle.motivo_rechazo}
                                </p>
                            )}
                            <div className="grid gap-2 border-t pt-3">
                                <h5 className="text-sm font-medium">
                                    Adjuntos del trabajo
                                </h5>
                                <AdjuntosLectura
                                    adjuntos={trabajo.adjuntos}
                                    iniciativa={registro?.id}
                                />
                            </div>
                        </article>
                    );
                })}
            </section>
        </div>
    );
}
