import FullCalendar from '@fullcalendar/react';
import type {
    CalendarRef,
    DatesSetInfo,
    EventClickInfo,
    EventInput,
} from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/react/daygrid';
import esLocale from '@fullcalendar/react/locales/es';
import classicTheme from '@fullcalendar/react/themes/classic';
import timeGridPlugin from '@fullcalendar/react/timegrid';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import type {
    EventoCalendario,
    RangoCalendario,
} from '@/types/Solicitudes/calendario';
import {
    opcionesTipoCalendario,
    tiposCalendario,
    zonaCalendario,
} from './opciones-calendario';
import '@fullcalendar/react/skeleton.css';
import '@fullcalendar/react/themes/classic/theme.css';
import '@fullcalendar/react/themes/classic/palette.css';
import './calendario.css';

const plugins = [dayGridPlugin, timeGridPlugin, classicTheme];
const vistas = [
    { id: 'dayGridMonth', nombre: 'Mes' },
    { id: 'timeGridWeek', nombre: 'Semana' },
    { id: 'timeGridDay', nombre: 'Día' },
];
const navegacion = [
    { accion: 'prev', etiqueta: 'Período anterior', Icono: ChevronLeft },
    { accion: 'next', etiqueta: 'Período siguiente', Icono: ChevronRight },
] as const;

export default function VistaCalendario({
    eventos,
    cambiarPeriodo,
    seleccionarEvento,
}: {
    eventos: EventoCalendario[];
    cambiarPeriodo: (rango: RangoCalendario) => void;
    seleccionarEvento: (
        evento: EventoCalendario,
        elemento: HTMLElement,
    ) => void;
}) {
    const calendario = useRef<CalendarRef>(null);
    const [periodo, setPeriodo] = useState({
        vista: 'dayGridMonth',
        titulo: '',
    });
    const { resolvedAppearance } = useAppearance();
    const oscuro = resolvedAppearance === 'dark';
    const tono = oscuro ? 'oscuro' : 'claro';
    const eventosPorId = new Map(eventos.map((evento) => [evento.id, evento]));
    const actividades: EventInput[] = eventos.map((evento) => {
        const cancelado =
            evento.estado === 'cancelado' || evento.estado === 'cancelada';
        const indicador = evento.vencido
            ? 'Vencido'
            : cancelado
              ? 'Cancelado'
              : null;

        return {
            id: evento.id,
            title: indicador
                ? `${indicador} · ${evento.titulo}`
                : evento.titulo,
            start: evento.inicio,
            end: evento.fin ?? undefined,
            allDay: evento.dia_completo,
            color: tiposCalendario[evento.tipo][tono],
            contrastColor: oscuro ? '#0f172a' : '#ffffff',
        };
    });

    function actualizarPeriodo({ startStr, endStr, view }: DatesSetInfo) {
        setPeriodo((actual) =>
            actual.vista === view.type && actual.titulo === view.title
                ? actual
                : { vista: view.type, titulo: view.title },
        );
        cambiarPeriodo({
            inicio: startStr.slice(0, 10),
            fin: endStr.slice(0, 10),
        });
    }

    function abrirEvento({ event, el }: EventClickInfo) {
        const detalle = eventosPorId.get(event.id);

        if (detalle) {
            seleccionarEvento(detalle, el);
        }
    }

    return (
        <div className="grid min-w-0 gap-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2
                    aria-live="polite"
                    className="text-lg font-semibold capitalize"
                >
                    {periodo.titulo}
                </h2>
                <div className="flex flex-wrap items-center gap-3">
                    <div
                        aria-label="Navegación del calendario"
                        role="group"
                        className="flex items-center gap-1"
                    >
                        {navegacion.map(({ accion, etiqueta, Icono }) => (
                            <Button
                                key={accion}
                                type="button"
                                size="icon"
                                variant="outline"
                                aria-label={etiqueta}
                                onClick={() =>
                                    calendario.current?.getApi()[accion]()
                                }
                            >
                                <Icono aria-hidden="true" />
                            </Button>
                        ))}
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => calendario.current?.getApi().today()}
                        >
                            Hoy
                        </Button>
                    </div>
                    <ToggleGroup
                        type="single"
                        size="sm"
                        variant="outline"
                        aria-label="Vista del calendario"
                        value={periodo.vista}
                        onValueChange={(vista) => {
                            if (vista) {
                                calendario.current?.getApi().changeView(vista);
                            }
                        }}
                    >
                        {vistas.map(({ id, nombre }) => (
                            <ToggleGroupItem key={id} value={id}>
                                {nombre}
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>
                </div>
            </div>
            <ul
                aria-label="Tipos de eventos"
                className="flex flex-wrap gap-x-4 gap-y-2 text-sm text-muted-foreground"
            >
                {opcionesTipoCalendario.map((tipo) => (
                    <li key={tipo.id} className="flex items-center gap-2">
                        <span
                            aria-hidden="true"
                            className="size-2.5 rounded-full"
                            style={{ backgroundColor: tipo[tono] }}
                        />
                        {tipo.nombre}
                    </li>
                ))}
            </ul>
            <div className="min-w-0 overflow-x-auto">
                <FullCalendar
                    ref={calendario}
                    className={cn(
                        'calendario-actividades',
                        periodo.vista === 'timeGridWeek' && 'min-w-[38rem]',
                    )}
                    plugins={plugins}
                    locale={esLocale}
                    timeZone={zonaCalendario}
                    firstDay={1}
                    colorScheme={resolvedAppearance}
                    initialView="dayGridMonth"
                    headerToolbar={false}
                    height="auto"
                    nextDayThreshold="00:00:00"
                    dayMaxEvents={3}
                    editable={false}
                    selectable={false}
                    eventInteractive
                    events={actividades}
                    datesSet={actualizarPeriodo}
                    eventClick={abrirEvento}
                />
            </div>
        </div>
    );
}
