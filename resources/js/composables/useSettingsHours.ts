import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Jam operasional klub dari shared prop `club` (ClubSettings). */
export function useSettingsHours() {
    const page = usePage();

    return {
        openHour: computed(() => page.props.club?.open_hour ?? 6),
        closeHour: computed(() => page.props.club?.close_hour ?? 23),
    };
}
