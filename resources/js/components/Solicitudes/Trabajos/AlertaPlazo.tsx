import { Badge } from '@/components/ui/badge';
import type { TrabajoFila } from '@/types/Solicitudes/trabajo';

export default function AlertaPlazo({
    vencido,
    proximo_a_vencer,
}: Pick<TrabajoFila, 'vencido' | 'proximo_a_vencer'>) {
    if (vencido) {
        return <Badge variant="destructive">Vencido</Badge>;
    }

    if (proximo_a_vencer) {
        return (
            <Badge
                variant="secondary"
                className="border-amber-200 bg-amber-100 text-amber-950 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100"
            >
                Próximo a vencer
            </Badge>
        );
    }

    return null;
}
