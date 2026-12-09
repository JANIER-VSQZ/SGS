import { Badge } from '@/components/ui/badge';

export default function EstadoActivo({ activo }: { activo: boolean }) {
    return (
        <Badge variant={activo ? 'secondary' : 'outline'}>
            {activo ? 'Activo' : 'Inactivo'}
        </Badge>
    );
}
