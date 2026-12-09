import type { Errores, Valores } from '@/types/Solicitudes/campo';
import type { Catalogos } from '@/types/Solicitudes/iniciativa';
import { CampoEditable, Campos } from './Campos';
import {
    campoDimension,
    camposMedidas,
    extraerCampos,
} from './campos-iniciativa';

export default function DimensionesProducto({
    catalogos,
    valores,
    actualizar,
    errores,
    prefijo,
}: {
    catalogos: Catalogos;
    valores: Valores;
    actualizar: (valores: Valores) => void;
    errores: Errores;
    prefijo: string;
}) {
    const dimension = campoDimension(catalogos);
    const medidas = camposMedidas(catalogos);
    const incluir = valores.incluir_dimensiones === true;
    const personalizar = valores.medida_personalizada === true;

    return (
        <div className="grid gap-4 border-t pt-4">
            <CampoEditable
                campo={{
                    nombre: 'incluir_dimensiones',
                    etiqueta: '¿Quieres añadir dimensiones?',
                    tipo: 'boolean',
                }}
                valor={incluir}
                ruta={incluir ? undefined : prefijo + 'dimensiones_id'}
                onChange={(valor) =>
                    actualizar({
                        ...valores,
                        ...extraerCampos(medidas, null),
                        incluir_dimensiones: valor === true,
                        medida_personalizada: false,
                        dimensiones_id: null,
                    })
                }
            />
            {incluir && (
                <div className="grid gap-4 sm:grid-cols-2">
                    <CampoEditable
                        campo={{
                            ...dimension,
                            requerido: true,
                            opciones: [
                                ...(dimension.opciones ?? []),
                                {
                                    id: 'otro',
                                    nombre: 'Otro (medidas personalizadas)',
                                },
                            ],
                        }}
                        valor={personalizar ? 'otro' : valores.dimensiones_id}
                        ruta={prefijo + 'dimensiones_id'}
                        error={errores[prefijo + 'dimensiones_id']}
                        onChange={(valor) =>
                            actualizar({
                                ...valores,
                                ...extraerCampos(medidas, null),
                                dimensiones_id: valor === 'otro' ? null : valor,
                                medida_personalizada: valor === 'otro',
                            })
                        }
                    />
                </div>
            )}
            {incluir && personalizar && (
                <Campos
                    campos={medidas}
                    valores={valores}
                    errores={errores}
                    prefijo={prefijo}
                    actualizar={(nombre, valor) =>
                        actualizar({ ...valores, [nombre]: valor })
                    }
                />
            )}
        </div>
    );
}
