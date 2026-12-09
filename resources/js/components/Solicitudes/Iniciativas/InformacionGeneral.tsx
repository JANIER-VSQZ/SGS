import { origenes } from '@/components/Solicitudes/opciones-trabajo';
import type { Errores, Valor } from '@/types/Solicitudes/campo';
import type {
    Catalogos,
    Formulario,
    Persona,
} from '@/types/Solicitudes/iniciativa';
import { CampoEditable, Campos } from './Campos';
import { camposGenerales, camposPlanificacion } from './campos-iniciativa';

export default function InformacionGeneral({
    catalogos,
    datos,
    actualizar,
    errores,
    seleccionOrigen,
    persona,
}: {
    catalogos: Catalogos;
    datos: Formulario;
    actualizar: (data: Formulario) => void;
    errores: Errores;
    seleccionOrigen: boolean;
    persona: Persona;
}) {
    const generales = camposGenerales(catalogos);
    const actualizarGeneral = (nombre: string, valor: Valor) =>
        actualizar({
            ...datos,
            general: { ...datos.general, [nombre]: valor },
        });

    return (
        <div className="grid gap-5">
            <div className="grid gap-4 sm:grid-cols-2">
                {seleccionOrigen ? (
                    <CampoEditable
                        campo={{
                            nombre: 'origen',
                            etiqueta: 'Origen',
                            tipo: 'select',
                            opciones: origenes,
                            requerido: true,
                            placeholder:
                                'Selecciona el origen de la iniciativa',
                        }}
                        valor={datos.origen}
                        onChange={(valor) =>
                            actualizar({
                                ...datos,
                                origen:
                                    valor === 'planificacion'
                                        ? valor
                                        : 'solicitud',
                            })
                        }
                        error={errores.origen}
                    />
                ) : (
                    <div className="grid content-start gap-1 text-sm">
                        <p className="text-muted-foreground">Origen</p>
                        <p className="font-medium">
                            {
                                origenes.find(
                                    (origen) => origen.id === datos.origen,
                                )?.nombre
                            }
                        </p>
                    </div>
                )}
                <div className="grid content-start gap-1 text-sm">
                    <p className="text-muted-foreground">
                        {datos.origen === 'solicitud'
                            ? 'Solicitante'
                            : 'Registrado por'}
                    </p>
                    <p className="font-medium">
                        {persona.empleado ?? persona.nombre ?? '—'}
                    </p>
                    {persona.empleado &&
                        persona.nombre !== persona.empleado && (
                            <p className="text-muted-foreground">
                                {persona.nombre}
                            </p>
                        )}
                </div>
            </div>
            <Campos
                campos={generales.slice(0, 2)}
                valores={datos.general}
                errores={errores}
                actualizar={actualizarGeneral}
            />
            {datos.origen === 'planificacion' && (
                <div className="grid gap-4">
                    <CampoEditable
                        campo={{
                            nombre: 'relacionadaConEfemeride',
                            etiqueta:
                                '¿El evento está relacionado con una fecha festiva o emblemática?',
                            tipo: 'boolean',
                        }}
                        valor={datos.relacionadaConEfemeride}
                        onChange={(valor) =>
                            actualizar({
                                ...datos,
                                relacionadaConEfemeride: valor === true,
                                planificacion: {
                                    ...datos.planificacion,
                                    efemerides_id: null,
                                },
                            })
                        }
                    />
                    <Campos
                        campos={camposPlanificacion(catalogos)
                            .filter(
                                ({ nombre }) =>
                                    nombre !== 'efemerides_id' ||
                                    datos.relacionadaConEfemeride,
                            )
                            .map((campo) => ({
                                ...campo,
                                requerido: campo.nombre === 'efemerides_id',
                            }))}
                        valores={datos.planificacion}
                        errores={errores}
                        prefijo="planificacion."
                        actualizar={(nombre, valor) =>
                            actualizar({
                                ...datos,
                                planificacion: {
                                    ...datos.planificacion,
                                    [nombre]: valor,
                                },
                            })
                        }
                    />
                </div>
            )}
            <Campos
                campos={generales.slice(2)}
                valores={datos.general}
                errores={errores}
                actualizar={actualizarGeneral}
            />
        </div>
    );
}
