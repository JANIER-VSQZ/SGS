import type {
    Catalogos,
    Errores,
    Formulario,
    Persona,
} from '@/types/Solicitudes/iniciativa';
import { CampoEditable, Campos } from './Campos';
import {
    camposGenerales,
    camposPlanificacion,
    origenes,
} from './campos-iniciativa';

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
                campos={camposGenerales(catalogos)}
                valores={datos.general}
                errores={errores}
                actualizar={(nombre, valor) =>
                    actualizar({
                        ...datos,
                        general: { ...datos.general, [nombre]: valor },
                    })
                }
            />
            {datos.origen === 'planificacion' && (
                <Campos
                    campos={camposPlanificacion(catalogos)}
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
            )}
        </div>
    );
}
