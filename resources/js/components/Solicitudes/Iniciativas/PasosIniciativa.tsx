import { ArrowLeft, ArrowRight, Check, Save } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Errores } from '@/types/Solicitudes/campo';
import type {
    Catalogos,
    Formulario,
    Persona,
} from '@/types/Solicitudes/iniciativa';
import type {
    RespuestasRevision,
    Revision,
} from '@/types/Solicitudes/revision';
import DetallesYAdjuntos from './DetallesYAdjuntos';
import InformacionGeneral from './InformacionGeneral';
import { ContextoCorreccion } from './observaciones-contexto';
import RespuestasObservaciones from './RespuestasObservaciones';
import ResumenIniciativa from './ResumenIniciativa';
import SelectorServicios from './SelectorServicios';

export function NavegacionPasosIniciativa({
    pasos,
    paso,
    procesando,
    navegar,
}: {
    pasos: string[];
    paso: number;
    procesando: boolean;
    navegar: (paso: number) => void;
}) {
    return (
        <nav
            aria-label="Pasos del formulario"
            className="rounded-xl border bg-card p-3"
        >
            <ol className="grid grid-cols-2 gap-2 md:grid-cols-4">
                {pasos.map((nombre, indice) => (
                    <li key={nombre}>
                        <button
                            type="button"
                            disabled={procesando || indice > paso}
                            aria-current={indice === paso ? 'step' : undefined}
                            className={cn(
                                'flex h-full w-full items-center gap-2 rounded-md p-2 text-left text-sm disabled:cursor-default',
                                indice === paso
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground enabled:hover:bg-accent',
                            )}
                            onClick={() => navegar(indice)}
                        >
                            <span
                                className="grid size-6 shrink-0 place-items-center rounded-full border text-xs"
                                aria-hidden="true"
                            >
                                {indice < paso ? (
                                    <Check className="size-3.5" />
                                ) : (
                                    indice + 1
                                )}
                            </span>
                            {nombre}
                        </button>
                    </li>
                ))}
            </ol>
        </nav>
    );
}

export function ContenidoPasoIniciativa({
    paso,
    datos,
    catalogos,
    cambiar,
    clave,
    errores,
    puedePlanificar,
    persona,
    iniciativa,
    procesando,
    correccion,
    respuestas,
    actualizarRespuestas,
}: {
    paso: number;
    datos: Formulario;
    catalogos: Catalogos;
    cambiar: (datos: Formulario) => void;
    clave: () => string;
    errores: Errores;
    puedePlanificar: boolean;
    persona: Persona;
    iniciativa?: number;
    procesando: boolean;
    correccion?: Revision;
    respuestas: RespuestasRevision;
    actualizarRespuestas: (respuestas: RespuestasRevision) => void;
}) {
    return (
        <ContextoCorreccion.Provider
            value={
                correccion
                    ? {
                          observaciones: correccion.observaciones,
                          trabajos: datos.trabajos,
                      }
                    : null
            }
        >
            <fieldset disabled={procesando} className="grid min-w-0 gap-5">
                {paso === 0 && (
                    <InformacionGeneral
                        catalogos={catalogos}
                        datos={datos}
                        actualizar={cambiar}
                        errores={errores}
                        seleccionOrigen={puedePlanificar}
                        persona={persona}
                    />
                )}
                {paso === 1 && (
                    <SelectorServicios
                        catalogos={catalogos}
                        trabajos={datos.trabajos}
                        cambiar={(trabajos) => cambiar({ ...datos, trabajos })}
                        clave={clave}
                        errores={errores}
                    />
                )}
                {paso === 2 && (
                    <DetallesYAdjuntos
                        catalogos={catalogos}
                        datos={datos}
                        actualizar={cambiar}
                        clave={clave}
                        errores={errores}
                        iniciativa={iniciativa}
                    />
                )}
                {paso === 3 && (
                    <>
                        <ResumenIniciativa
                            formulario={datos}
                            catalogos={catalogos}
                            persona={persona}
                        />
                        {correccion && (
                            <RespuestasObservaciones
                                observaciones={correccion.observaciones}
                                respuestas={respuestas}
                                actualizar={actualizarRespuestas}
                                errores={errores}
                                catalogos={catalogos}
                            />
                        )}
                    </>
                )}
            </fieldset>
        </ContextoCorreccion.Provider>
    );
}

export function PiePasoIniciativa({
    paso,
    procesando,
    corrigiendo,
    navegar,
    cancelar,
}: {
    paso: number;
    procesando: boolean;
    corrigiendo: boolean;
    navegar: (paso: number) => void;
    cancelar: () => void;
}) {
    return (
        <footer className="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 sm:px-6">
            <Button
                type="button"
                variant="ghost"
                disabled={procesando}
                onClick={cancelar}
            >
                Cancelar
            </Button>
            <div className="flex gap-2">
                {paso > 0 && (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={procesando}
                        onClick={() => navegar(paso - 1)}
                    >
                        <ArrowLeft /> Anterior
                    </Button>
                )}
                <Button type="submit" disabled={procesando}>
                    {paso === 3 ? (
                        <>
                            <Save />{' '}
                            {procesando
                                ? 'Guardando…'
                                : corrigiendo
                                  ? 'Reenviar solicitud'
                                  : 'Guardar'}
                        </>
                    ) : (
                        <>
                            Siguiente <ArrowRight />
                        </>
                    )}
                </Button>
            </div>
        </footer>
    );
}
