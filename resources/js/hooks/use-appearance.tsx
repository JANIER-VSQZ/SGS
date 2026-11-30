import { useSyncExternalStore } from 'react';
import {
    getAppearance,
    getResolvedAppearance,
    subscribeAppearance,
    updateAppearance,
} from '@/lib/appearance';

export type { Appearance, ResolvedAppearance } from '@/lib/appearance';
export { initializeTheme } from '@/lib/appearance';

export function useAppearance() {
    const appearance = useSyncExternalStore(
        subscribeAppearance,
        getAppearance,
        () => 'system' as const,
    );
    const resolvedAppearance = useSyncExternalStore(
        subscribeAppearance,
        getResolvedAppearance,
        () => 'light' as const,
    );

    return { appearance, resolvedAppearance, updateAppearance } as const;
}
