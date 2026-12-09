import { claseControl } from '@/components/Solicitudes/CampoEditable';
import { aprobaciones } from '@/components/Solicitudes/opciones-trabajo';
import { Label } from '@/components/ui/label';

export default function FiltroEstadoAprobacion({
    estado,
    cambiar,
    textoInicial,
}: {
    estado: string;
    cambiar: (estado: string) => void;
    textoInicial: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="filtro-estado-aprobacion">
                Estado de aprobación
            </Label>
            <select
                id="filtro-estado-aprobacion"
                className={claseControl}
                value={estado}
                onChange={(evento) => cambiar(evento.target.value)}
            >
                <option value="">{textoInicial}</option>
                {aprobaciones.map((opcion) => (
                    <option key={opcion.id} value={opcion.id}>
                        {opcion.nombre}
                    </option>
                ))}
            </select>
        </div>
    );
}
