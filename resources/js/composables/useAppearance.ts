import type { ComputedRef, Ref } from 'vue';
import { computed, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    resolvedAppearance: ComputedRef<ResolvedAppearance>;
    updateAppearance: (value: Appearance) => void;
};

const appearance = ref<Appearance>('light');

/** Area kerja selalu terang; warna sidebar memakai token terpisah. */
export function initializeTheme(): void {
    if (typeof window === 'undefined') return;

    document.documentElement.classList.remove('dark');
    document.documentElement.style.colorScheme = 'light';
    localStorage.setItem('appearance', 'light');
    document.cookie = 'appearance=light;path=/;max-age=31536000;SameSite=Lax';
}

export function useAppearance(): UseAppearanceReturn {
    return {
        appearance,
        resolvedAppearance: computed<ResolvedAppearance>(() => 'light'),
        updateAppearance: initializeTheme,
    };
}
