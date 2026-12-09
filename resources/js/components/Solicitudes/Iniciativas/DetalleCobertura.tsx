import { ChevronDown } from 'lucide-react';
import { useId } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import type { Valor } from '@/types/Solicitudes/campo';
import type { TrabajoFormulario } from '@/types/Solicitudes/iniciativa';
import { Campos } from './Campos';
import {
    camposCoberturaVisibles,
    campoDepartamento,
    extraerCampos,
    modalidadCobertura,
} from './campos-iniciativa';
import { gruposCobertura } from './campos-servicios';
import type { DetalleProps } from './DetallesTrabajo';
import FilasTrabajo from './FilasTrabajo';

type CoberturaProps = DetalleProps & {
    cobertura: TrabajoFormulario['cobertura'];
    actualizar: (cobertura: TrabajoFormulario['cobertura']) => void;
    clave: () => string;
};
export default function DetalleCobertura({
    catalogos,
    cobertura,
    actualizar,
    clave,
    errores,
    campo,
}: CoberturaProps) {
    const idServicios = useId();
    const { valores, tipos_cobertura } = cobertura;
    const visibles = camposCoberturaVisibles(catalogos, valores);
    const inicioFechas = visibles.findIndex(
        ({ nombre }) => nombre === 'fecha_inicio_evento',
    );
    const disponibles = catalogos.tipos_cobertura.filter(
        (tipo) =>
            tipo.activo !== false || tipos_cobertura.includes(Number(tipo.id)),
    );
    const seleccionados = disponibles.filter((tipo) =>
        tipos_cobertura.includes(Number(tipo.id)),
    );

    function cambiar(nombre: string, valor: Valor) {
        const siguientes = { ...valores, [nombre]: valor };
        if (nombre === 'modalidad_id') {
            const modalidad = modalidadCobertura(catalogos, siguientes);
            actualizar({
                ...cobertura,
                valores: {
                    ...extraerCampos(
                        camposCoberturaVisibles(catalogos, siguientes),
                        siguientes,
                    ),
                    departamento_id: modalidad?.permite_sede
                        ? siguientes.departamento_id
                        : null,
                },
            });
            return;
        }
        if (nombre === 'departamento_id') {
            siguientes.municipio_id = null;
        }
        if (nombre === 'municipio_id' && valor) {
            siguientes.departamento_id =
                catalogos.municipios.find(
                    (municipio) => String(municipio.id) === String(valor),
                )?.departamento_id ?? null;
        }
        actualizar({ ...cobertura, valores: siguientes });
    }

    const camposDespuesDeServicios = visibles
        .slice(inicioFechas)
        .flatMap((campo) =>
            campo.nombre === 'municipio_id'
                ? [
                      campoDepartamento(catalogos),
                      {
                          ...campo,
                          opciones: catalogos.municipios.filter(
                              (municipio) =>
                                  !valores.departamento_id ||
                                  String(municipio.departamento_id) ===
                                      String(valores.departamento_id),
                          ),
                      },
                  ]
                : [campo],
        );

    return (
        <div className="grid gap-5">
            <InputError message={errores[campo]} />
            <Campos
                campos={visibles.slice(0, inicioFechas)}
                valores={valores}
                errores={errores}
                prefijo={campo + '.'}
                actualizar={cambiar}
            />
            <div className="grid gap-2 sm:max-w-sm">
                <Label id={idServicios} htmlFor={idServicios + '-control'}>
                    Servicios de cobertura
                </Label>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            id={idServicios + '-control'}
                            type="button"
                            variant="outline"
                            className="h-auto min-w-0 justify-between whitespace-normal"
                            aria-labelledby={
                                idServicios + ' ' + idServicios + '-seleccion'
                            }
                        >
                            <span
                                id={idServicios + '-seleccion'}
                                className="min-w-0 text-left"
                            >
                                {seleccionados.length === 0
                                    ? 'Selecciona uno o varios servicios'
                                    : seleccionados
                                          .map((tipo) => tipo.nombre)
                                          .join(', ')}
                            </span>
                            <ChevronDown aria-hidden="true" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="start"
                        className="max-h-72 min-w-(--radix-dropdown-menu-trigger-width) overflow-y-auto"
                    >
                        {disponibles.length === 0 && (
                            <p className="px-2 py-1.5 text-sm text-muted-foreground">
                                Sin servicios disponibles
                            </p>
                        )}
                        {disponibles.map((tipo) => {
                            const id = Number(tipo.id);
                            return (
                                <DropdownMenuCheckboxItem
                                    key={id}
                                    checked={tipos_cobertura.includes(id)}
                                    onSelect={(evento) =>
                                        evento.preventDefault()
                                    }
                                    onCheckedChange={(marcado) =>
                                        actualizar({
                                            ...cobertura,
                                            tipos_cobertura: marcado
                                                ? [...tipos_cobertura, id]
                                                : tipos_cobertura.filter(
                                                      (actual) => actual !== id,
                                                  ),
                                        })
                                    }
                                >
                                    {tipo.nombre}
                                </DropdownMenuCheckboxItem>
                            );
                        })}
                    </DropdownMenuContent>
                </DropdownMenu>
                {Object.entries(errores)
                    .filter(([ruta]) =>
                        ruta.startsWith(campo + '.tipos_cobertura'),
                    )
                    .map(([ruta, error]) => (
                        <InputError key={ruta} message={error} />
                    ))}
            </div>
            <Campos
                campos={camposDespuesDeServicios}
                valores={valores}
                errores={errores}
                prefijo={campo + '.'}
                actualizar={cambiar}
            />
            {gruposCobertura.map((grupo) => (
                <FilasTrabajo
                    key={grupo.nombre}
                    {...grupo}
                    filas={cobertura[grupo.nombre]}
                    actualizar={(filas) =>
                        actualizar({ ...cobertura, [grupo.nombre]: filas })
                    }
                    clave={clave}
                    errores={errores}
                    campo={campo + '.' + grupo.nombre}
                />
            ))}
        </div>
    );
}
