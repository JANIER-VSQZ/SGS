import { Form, Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    FiltrosCatalogo,
    RutasCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

export const catalogoSelectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive';

interface Props {
    filtros: FiltrosCatalogo;
    index: RutasCatalogo['index'];
    placeholder: string;
    filtrosAdicionales?: (errors: Partial<Record<string, string>>) => ReactNode;
}

export default function CatalogoFilters({
    filtros,
    index,
    placeholder,
    filtrosAdicionales,
}: Props) {
    return (
        <Form
            key={JSON.stringify(filtros)}
            action={index()}
            options={{ preserveScroll: true, replace: true }}
            className="flex flex-wrap items-end gap-3 border-b p-4"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid min-w-0 flex-1 basis-48 gap-2 self-start">
                        <Label htmlFor="catalogo-buscar">Buscar</Label>
                        <Input
                            id="catalogo-buscar"
                            name="buscar"
                            type="search"
                            defaultValue={filtros.buscar ?? ''}
                            placeholder={placeholder}
                            maxLength={150}
                            aria-invalid={Boolean(errors.buscar)}
                            aria-describedby={
                                errors.buscar
                                    ? 'catalogo-buscar-error'
                                    : undefined
                            }
                        />
                        <InputError
                            id="catalogo-buscar-error"
                            message={errors.buscar}
                            role="alert"
                        />
                    </div>
                    <div className="grid gap-2 self-start">
                        <Label htmlFor="catalogo-estado">Estado</Label>
                        <select
                            id="catalogo-estado"
                            name="estado"
                            defaultValue={filtros.estado ?? ''}
                            className={catalogoSelectClass}
                            aria-invalid={Boolean(errors.estado)}
                            aria-describedby={
                                errors.estado
                                    ? 'catalogo-estado-error'
                                    : undefined
                            }
                        >
                            <option value="">Todos</option>
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                        <InputError
                            id="catalogo-estado-error"
                            message={errors.estado}
                            role="alert"
                        />
                    </div>
                    {filtrosAdicionales?.(errors)}
                    <Button type="submit" disabled={processing}>
                        <Search /> Buscar
                    </Button>
                    <Button variant="ghost" asChild>
                        <Link href={index()} replace preserveScroll>
                            Limpiar filtros
                        </Link>
                    </Button>
                </>
            )}
        </Form>
    );
}
