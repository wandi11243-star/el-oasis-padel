import { usePage } from '@inertiajs/vue3';
import type { EnumKey, EnumOption, EnumRegistry } from '@/types';

/**
 * Opsi enum dari server (label Indonesia + warna badge), lihat App\Enums\EnumRegistry.
 */
export function useEnums() {
    const page = usePage();

    const options = <K extends EnumKey>(key: K): EnumRegistry[K] =>
        page.props.enums?.[key] ?? ([] as unknown as EnumRegistry[K]);

    const find = (key: EnumKey, value: string | null | undefined) =>
        (options(key) as EnumOption[]).find((o) => o.value === value);

    const label = (key: EnumKey, value: string | null | undefined): string =>
        find(key, value)?.label ?? value ?? '-';

    return { options, find, label };
}
