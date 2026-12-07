import type { Auth } from '@/types/auth';
import type { Modulo } from '@/types/navigation';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            puedeVerTrabajos: boolean;
            modulos: Modulo[];
            [key: string]: unknown;
        };
    }
}
