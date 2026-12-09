import type { Valores } from '@/types/Solicitudes/campo';
import type {
    Catalogos,
    TrabajoFormulario,
} from '@/types/Solicitudes/iniciativa';
import { CamposLectura } from './Campos';
import {
    camposCobertura,
    camposGraficos,
    camposVideo,
} from './campos-iniciativa';
import { camposDestinos, gruposCobertura } from './campos-servicios';

export default function DetalleTrabajoLectura({
    catalogos,
    codigo,
    trabajo,
    compacto = false,
}: {
    catalogos: Catalogos;
    codigo?: string;
    trabajo: TrabajoFormulario;
    compacto?: boolean;
}) {
    function destinosVisibles(
        servicio: 'video' | 'producto_grafico',
        valores: Valores,
    ) {
        return camposDestinos(catalogos, servicio, valores).filter(
            (campo) =>
                campo.tipo !== 'boolean' || valores[campo.nombre] === true,
        );
    }

    if (codigo === 'video') {
        return (
            <CamposLectura
                campos={[
                    ...camposVideo(catalogos),
                    ...destinosVisibles(codigo, trabajo.video),
                ]}
                valores={trabajo.video}
                compacto={compacto}
            />
        );
    }
    if (codigo === 'producto_grafico') {
        return trabajo.graficos.map((fila, indice) => (
            <div
                key={fila.clave}
                className={
                    compacto
                        ? 'grid gap-2 rounded-md border p-2.5'
                        : 'grid gap-2 rounded-md border p-3'
                }
            >
                <h4 className="text-sm font-medium">
                    Producto gráfico {indice + 1}
                </h4>
                <CamposLectura
                    campos={[
                        ...camposGraficos(catalogos),
                        ...destinosVisibles(codigo, fila.valores),
                    ]}
                    valores={fila.valores}
                    compacto={compacto}
                />
            </div>
        ));
    }
    if (codigo !== 'cobertura') {
        return null;
    }
    const cobertura = trabajo.cobertura;
    const tipos = catalogos.tipos_cobertura.filter((tipo) =>
        cobertura.tipos_cobertura.includes(Number(tipo.id)),
    );

    return (
        <div className={compacto ? 'grid gap-2.5' : 'grid gap-4'}>
            <CamposLectura
                campos={camposCobertura(catalogos)}
                valores={cobertura.valores}
                compacto={compacto}
            />
            {tipos.length > 0 && (
                <p className="text-sm">
                    <span className="font-medium">Servicios de cobertura</span>{' '}
                    · {tipos.map((tipo) => tipo.nombre).join(', ')}
                </p>
            )}
            {gruposCobertura.map(
                (grupo) =>
                    cobertura[grupo.nombre].length > 0 && (
                        <div key={grupo.nombre} className="grid gap-2">
                            <h4 className="text-sm font-medium">
                                {grupo.titulo}
                            </h4>
                            {cobertura[grupo.nombre].map((fila) => (
                                <div
                                    key={fila.clave}
                                    className={
                                        compacto
                                            ? 'rounded-md border p-2.5'
                                            : 'rounded-md border p-3'
                                    }
                                >
                                    <CamposLectura
                                        campos={grupo.campos}
                                        valores={fila.valores}
                                        compacto={compacto}
                                    />
                                </div>
                            ))}
                        </div>
                    ),
            )}
        </div>
    );
}
