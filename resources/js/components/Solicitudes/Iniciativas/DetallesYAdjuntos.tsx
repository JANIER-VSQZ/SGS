import type { Errores } from '@/types/Solicitudes/campo';
import type {
    Catalogos,
    Formulario,
    TrabajoFormulario,
} from '@/types/Solicitudes/iniciativa';
import ArchivosAdjuntos from './ArchivosAdjuntos';
import AvisoObservaciones from './AvisoObservaciones';
import DetalleCobertura from './DetalleCobertura';
import { DetalleProductoGrafico, DetalleVideo } from './DetallesTrabajo';
import { useObservacionesTrabajo } from './observaciones-contexto';
import { requisitosGenerales, requisitosTrabajo } from './requisitos-adjuntos';

type Props = {
    catalogos: Catalogos;
    datos: Formulario;
    actualizar: (datos: Formulario) => void;
    clave: () => string;
    errores: Errores;
    iniciativa?: number;
};

function AvisoDetalleTrabajo({ id }: { id?: number }) {
    const observaciones = useObservacionesTrabajo(id);
    return (
        <AvisoObservaciones
            observaciones={observaciones.filter(
                ({ campo }) => !campo || campo.includes('.'),
            )}
        />
    );
}

export default function DetallesYAdjuntos({
    catalogos,
    datos,
    actualizar,
    clave,
    errores,
    iniciativa,
}: Props) {
    function cambiarTrabajo(trabajo: TrabajoFormulario) {
        actualizar({
            ...datos,
            trabajos: datos.trabajos.map((fila) =>
                fila.clave === trabajo.clave ? trabajo : fila,
            ),
        });
    }

    return (
        <>
            <ArchivosAdjuntos
                titulo="Adjuntos generales"
                uso={requisitosGenerales(catalogos, datos.trabajos)}
                adjuntos={datos.adjuntos}
                actualizar={(adjuntos) => actualizar({ ...datos, adjuntos })}
                clave={clave}
                limites={catalogos.limites_adjuntos}
                campo="archivos"
                errores={errores}
                iniciativa={iniciativa}
            />
            {datos.trabajos.map((trabajo, indice) => {
                const servicio = catalogos.servicios.find(
                    (servicio) => servicio.id === trabajo.servicio,
                );
                const campo = 'trabajos.' + indice + '.';
                return (
                    <section
                        key={trabajo.clave}
                        className="grid gap-5 rounded-lg border p-4 sm:p-5"
                    >
                        <header className="grid gap-1">
                            <h3 className="font-semibold">
                                {trabajo.valores.titulo || servicio?.nombre}
                            </h3>
                            <p className="text-sm text-muted-foreground">
                                {servicio?.nombre}
                            </p>
                        </header>
                        <AvisoDetalleTrabajo id={trabajo.id} />
                        {servicio?.codigo === 'cobertura' && (
                            <DetalleCobertura
                                catalogos={catalogos}
                                cobertura={trabajo.cobertura}
                                actualizar={(cobertura) =>
                                    cambiarTrabajo({ ...trabajo, cobertura })
                                }
                                clave={clave}
                                errores={errores}
                                campo={campo + 'cobertura'}
                            />
                        )}
                        {servicio?.codigo === 'video' && (
                            <DetalleVideo
                                catalogos={catalogos}
                                valores={trabajo.video}
                                actualizar={(video) =>
                                    cambiarTrabajo({ ...trabajo, video })
                                }
                                errores={errores}
                                campo={campo + 'video'}
                            />
                        )}
                        {servicio?.codigo === 'producto_grafico' && (
                            <DetalleProductoGrafico
                                catalogos={catalogos}
                                filas={trabajo.graficos}
                                actualizar={(graficos) =>
                                    cambiarTrabajo({ ...trabajo, graficos })
                                }
                                clave={clave}
                                errores={errores}
                                campo={campo + 'graficos'}
                            />
                        )}
                        <ArchivosAdjuntos
                            titulo="Adjuntos del trabajo"
                            uso={requisitosTrabajo(catalogos, trabajo.servicio)}
                            adjuntos={trabajo.adjuntos}
                            actualizar={(adjuntos) =>
                                cambiarTrabajo({ ...trabajo, adjuntos })
                            }
                            clave={clave}
                            limites={catalogos.limites_adjuntos}
                            campo={campo + 'archivos'}
                            errores={errores}
                            iniciativa={iniciativa}
                            trabajoId={trabajo.id ?? 0}
                        />
                    </section>
                );
            })}
        </>
    );
}
