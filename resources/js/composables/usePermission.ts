import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Cek permission di UI (docs/06). HANYA untuk menyembunyikan elemen —
 * otorisasi sebenarnya selalu di server. Jangan cek nama peran (ADR-014).
 */
export function usePermission() {
    const page = usePage();
    const permissions = computed(
        () => new Set(page.props.auth?.permissions ?? []),
    );

    const can = (permission: string): boolean =>
        permissions.value.has(permission);

    const canAny = (list: string[] | undefined): boolean =>
        !list ||
        list.length === 0 ||
        list.some((p) => permissions.value.has(p));

    return { can, canAny, permissions };
}
