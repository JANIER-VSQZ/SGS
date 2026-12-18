import { fechaVisible } from '@/lib/formato';
import type { DashboardProps } from '@/types/dashboard';

type BienvenidaProps = Pick<DashboardProps, 'fechaActual'> & {
    nombre: string;
};

export default function Bienvenida({ nombre, fechaActual }: BienvenidaProps) {
    const fecha = fechaVisible(`${fechaActual}T00:00:00z`, {
        dateStyle: 'full',
        timeZone: 'UTC',
    });

    return (
        <header className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
            <div className="min-w-0 space-y-1">
                <h1 className="text-xl font-semibold tracking-tight wrap-anywhere sm:text-2xl">
                    Hola, {nombre}
                </h1>
            </div>
            <time
                dateTime={fechaActual}
                className="sm:text.right text-sm text-muted-foreground"
            >
                {fecha}
            </time>
        </header>
    );
}
