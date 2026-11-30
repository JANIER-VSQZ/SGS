export type ResolvedAppearance = 'light' | 'dark';
export type Appearance = ResolvedAppearance | 'system';

const listeners = new Set<() => void>();
let appearance: Appearance = 'system';
let systemTheme: MediaQueryList | undefined;

export function isAppearance(value: unknown): value is Appearance {
    return value === 'light' || value === 'dark' || value === 'system';
}

export const getAppearance = () => appearance;

export const getResolvedAppearance = (): ResolvedAppearance =>
    appearance === 'dark' || (appearance === 'system' && systemTheme?.matches)
        ? 'dark'
        : 'light';

function applyAppearance(): void {
    document.documentElement.dataset.appearance = appearance;
    document.documentElement.classList.toggle(
        'dark',
        getResolvedAppearance() === 'dark',
    );
    listeners.forEach((listener) => listener());
}

export function initializeTheme(): void {
    if (typeof window === 'undefined' || systemTheme) {
        return;
    }

    const stored = localStorage.getItem('appearance');
    const initial = document.documentElement.dataset.appearance;
    appearance = isAppearance(stored)
        ? stored
        : isAppearance(initial)
          ? initial
          : 'system';
    systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    systemTheme.addEventListener('change', applyAppearance);
    window.addEventListener('storage', (event) => {
        if (event.key === 'appearance' && isAppearance(event.newValue)) {
            appearance = event.newValue;
            applyAppearance();
        }
    });
    applyAppearance();
}

export function updateAppearance(mode: Appearance): void {
    appearance = mode;
    localStorage.setItem('appearance', mode);
    document.cookie = `appearance=${mode};path=/;max-age=31536000;SameSite=Lax`;
    applyAppearance();
}

export function subscribeAppearance(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}
