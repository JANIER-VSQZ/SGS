import { MessageSquarePlus } from 'lucide-react';
import { Button } from '@/components/ui/button';

export default function BotonObservar({
    etiqueta,
    agregar,
}: {
    etiqueta: string;
    agregar: () => void;
}) {
    return (
        <Button
            type="button"
            size="icon"
            variant="ghost"
            className="size-7 justify-self-start"
            aria-label={'Observar ' + etiqueta}
            title={'Observar ' + etiqueta}
            onClick={agregar}
        >
            <MessageSquarePlus />
        </Button>
    );
}
