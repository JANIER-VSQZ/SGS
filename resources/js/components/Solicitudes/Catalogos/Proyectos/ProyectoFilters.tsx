import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type SubmitEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/catalogos/proyectos';
import type { FiltrosProyecto } from '@/types/Solicitudes/Catalogos/proyecto';

interface Props {
    filtros: FiltrosProyecto;
}

export default function ProyectoFilters({ filtros }: Props) {
    const [buscar, setBuscar] = useState(filtros.buscar ?? '');

    const [estado, setEstado] = useState<string>(filtros.estado ?? '');

    function handleSubmit(e: SubmitEvent<HTMLFormElement>) {
        e.preventDefault();

        router.get(
            index.url(),
            {
                buscar: buscar.trim(),
                estado,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function limpiarFiltros() {
        setBuscar('');
        setEstado('');

        router.get(
            index.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    return (
        <form
            onSubmit={handleSubmit}
            className="flex flex-wrap items-end gap-3 border-b p-4"
        >
            <div className="grid min-w-0 flex-1 basis-48 gap-2">
                <Label htmlFor="proyectos-busqueda">Buscar</Label>
                <Input
                    id="proyectos-busqueda"
                    type="search"
                    value={buscar}
                    onChange={(e) => setBuscar(e.target.value)}
                    placeholder="Nombre del proyecto"
                    maxLength={150}
                />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="proyectos-estado">Estado</Label>
                <select
                    id="proyectos-estado"
                    value={estado}
                    onChange={(e) => setEstado(e.target.value)}
                    className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <option value="">Todos</option>
                    <option value="activo">Activos</option>
                    <option value="inactivo">Inactivos</option>
                </select>
            </div>

            <Button type="submit">
                <Search /> Buscar
            </Button>
            <Button type="button" variant="ghost" onClick={limpiarFiltros}>
                Limpiar filtros
            </Button>
        </form>
    );
}
