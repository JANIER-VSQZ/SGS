import type { ComponentProps } from 'react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const terminada = 'bg-[#EDE9FE] text-[#6B21A8]';
const cancelada = 'bg-[#F1F5F9] text-[#475569]';
const colores: Partial<Record<string, string>> = {
    aceptada: 'bg-[#DCFCE7] text-[#166534]',
    en_curso: 'bg-[#DBEAFE] text-[#1E40AF]',
    terminada,
    terminado: terminada,
    pendiente: 'bg-[#FEF3C7] text-[#92400E]',
    requiere_cambios: 'bg-[#FFEDD5] text-[#9A3412]',
    rechazada: 'bg-[#FEE2E2] text-[#991B1B]',
    cancelada,
    cancelado: cancelada,
};

export default function BadgeEstado({
    estado,
    className,
    variant = 'outline',
    ...props
}: ComponentProps<typeof Badge> & { estado: string | null }) {
    const color =
        estado && Object.hasOwn(colores, estado) ? colores[estado] : undefined;

    return (
        <Badge
            {...props}
            variant={color ? 'outline' : variant}
            className={cn(
                color
                    ? ['rounded-full border-transparent', color]
                    : variant === 'secondary' && 'dark:text-foreground',
                className,
            )}
        />
    );
}
