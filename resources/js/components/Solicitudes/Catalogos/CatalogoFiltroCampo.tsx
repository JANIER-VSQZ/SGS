import InputError from '@/components/input-error';
import { catalogoSelectClass } from '@/components/Solicitudes/Catalogos/CatalogoFilters';
import { Label } from '@/components/ui/label';
import type { OpcionCatalogo } from '@/types/Solicitudes/Catalogos/catalogo';

interface Props {
    nombre: string;
    etiqueta: string;
    valor?: string | null;
    error?: string;
    opciones: OpcionCatalogo[];
}

export default function CatalogoFiltroCampo({
    nombre,
    etiqueta,
    valor,
    error,
    opciones,
}: Props) {
    const id = `catalogo-filtro-${nombre}`;
    const atributos = {
        id,
        name: nombre,
        defaultValue: valor ?? '',
        'aria-invalid': Boolean(error),
        'aria-describedby': error ? `${id}-error` : undefined,
    };

    return (
        <div className="grid gap-2 self-start">
            <Label htmlFor={id}>{etiqueta}</Label>
            <select {...atributos} className={catalogoSelectClass}>
                <option value="">Todas</option>
                {opciones.map((opcion) => (
                    <option key={opcion.valor} value={opcion.valor}>
                        {opcion.texto}
                    </option>
                ))}
            </select>
            <InputError id={`${id}-error`} message={error} role="alert" />
        </div>
    );
}
