<script setup lang="ts">
import StatusBadge from '@/components/app/StatusBadge.vue';
import { useEnums } from '@/composables/useEnums';
import { formatDate } from '@/lib/format';
import type { UpcomingEvent, ActivePartnership } from '@/types/dashboard';

defineProps<{ events: UpcomingEvent[]; partnerships: ActivePartnership[] }>();
const { label } = useEnums();
</script>

<template>
    <div class="grid gap-4 xl:grid-cols-2">
        <section class="rounded-xl bg-card p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-brand-dark">
                Event Mendatang
            </h2>
            <ul class="divide-y">
                <li
                    v-for="event in events"
                    :key="event.id"
                    class="grid gap-1 py-3"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <b class="text-sm">{{ event.name }}</b
                        ><StatusBadge
                            enum-key="eventStatus"
                            :value="event.status"
                        />
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ label('eventType', event.type) }} ·
                        {{ formatDate(event.start_date) }} –
                        {{ formatDate(event.end_date) }}
                    </p>
                </li>
            </ul>
            <p
                v-if="!events.length"
                class="py-6 text-center text-sm text-muted-foreground"
            >
                Belum ada event mendatang.
            </p>
        </section>
        <section class="rounded-xl bg-card p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-brand-dark">
                Promo & Partner Aktif
            </h2>
            <ul class="divide-y">
                <li
                    v-for="partnership in partnerships"
                    :key="partnership.id"
                    class="grid gap-1 py-3"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <b class="text-sm">{{ partnership.name }}</b
                        ><StatusBadge
                            enum-key="partnershipStatus"
                            :value="partnership.status"
                        />
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ label('partnershipType', partnership.type)
                        }}{{
                            partnership.partner_name
                                ? ` · ${partnership.partner_name}`
                                : ''
                        }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ formatDate(partnership.start_date) }} –
                        {{
                            partnership.end_date
                                ? formatDate(partnership.end_date)
                                : 'Tanpa batas akhir'
                        }}
                    </p>
                </li>
            </ul>
            <p
                v-if="!partnerships.length"
                class="py-6 text-center text-sm text-muted-foreground"
            >
                Belum ada promo atau partner aktif.
            </p>
        </section>
    </div>
</template>
