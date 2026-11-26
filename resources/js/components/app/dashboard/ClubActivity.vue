<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BadgePercent,
    ChevronRight,
    Ellipsis,
    Handshake,
    Megaphone,
    Newspaper,
    Trophy,
    UserRound,
    UsersRound,
} from '@lucide/vue';
import type { Component } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { STATUS_LOOK, TYPE_LOOK } from '@/components/app/events/event-look';
import IconBadge from '@/components/app/IconBadge.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useEnums } from '@/composables/useEnums';
import { usePermission } from '@/composables/usePermission';
import { formatDate } from '@/lib/format';
import { index as events_ } from '@/routes/events';
import { index as partnerships_ } from '@/routes/partnerships';
import type { ActivePartnership, UpcomingEvent } from '@/types/dashboard';

/** Event mendatang dan promo aktif (BR-61); tidak mengikuti periode. */
defineProps<{ events: UpcomingEvent[]; partnerships: ActivePartnership[] }>();
const { label } = useEnums();
const { can } = usePermission();

const PARTNERSHIP_ICON: Record<App.Enums.PartnershipType, Component> = {
    discount_promo: BadgePercent,
    brand_collab: Handshake,
    sponsorship: Megaphone,
    endorsement: UserRound,
    media_partner: Newspaper,
    community: UsersRound,
    other: Ellipsis,
};
</script>

<template>
    <div class="grid gap-4 xl:grid-cols-2">
        <section
            class="min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
            data-test="upcoming-events"
        >
            <SectionHeading title="Event mendatang" :icon="Trophy">
                <Button
                    v-if="can('event.view')"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="events_().url"
                        >Semua event <ChevronRight
                    /></Link>
                </Button>
            </SectionHeading>
            <EmptyState
                v-if="!events.length"
                :icon="Trophy"
                title="Belum ada event mendatang"
            />
            <ul v-else class="grid gap-2">
                <li v-for="event in events" :key="event.id">
                    <!-- A link only for those who may open the event page. -->
                    <component
                        :is="can('event.view') ? Link : 'div'"
                        :href="
                            can('event.view')
                                ? events_({ query: { event: event.id } }).url
                                : undefined
                        "
                        class="flex items-center gap-3 rounded-xl border p-3 text-sm"
                        :class="
                            can('event.view')
                                ? 'transition hover:border-primary hover:bg-muted/50'
                                : ''
                        "
                    >
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-lg text-white"
                            :class="TYPE_LOOK[event.type].solid"
                        >
                            <component
                                :is="TYPE_LOOK[event.type].icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <span class="min-w-0 flex-1">
                            <b class="block break-words">{{ event.name }}</b>
                            <span class="block text-muted-foreground"
                                >{{ label('eventType', event.type) }} ·
                                {{ formatDate(event.start_date)
                                }}<template
                                    v-if="event.end_date !== event.start_date"
                                >
                                    – {{ formatDate(event.end_date) }}</template
                                ></span
                            >
                            <IconBadge
                                class="mt-1"
                                :icon="STATUS_LOOK[event.status].icon"
                                :tone="STATUS_LOOK[event.status].tone"
                                >{{
                                    label('eventStatus', event.status)
                                }}</IconBadge
                            >
                        </span>
                        <ChevronRight
                            v-if="can('event.view')"
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </component>
                </li>
            </ul>
        </section>
        <section
            class="min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <SectionHeading
                title="Promo & partner aktif"
                :icon="Handshake"
                tone="success"
            >
                <Button
                    v-if="can('partnership.view')"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="partnerships_().url"
                        >Semua program <ChevronRight
                    /></Link>
                </Button>
            </SectionHeading>
            <EmptyState
                v-if="!partnerships.length"
                :icon="Handshake"
                title="Belum ada promo atau partner aktif"
            />
            <ul v-else class="grid gap-2">
                <li
                    v-for="partnership in partnerships"
                    :key="partnership.id"
                    class="flex items-center gap-3 rounded-xl border p-3 text-sm"
                >
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-lg bg-success-soft text-success-strong"
                    >
                        <component
                            :is="PARTNERSHIP_ICON[partnership.type]"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </span>
                    <span class="min-w-0 flex-1">
                        <b class="block break-words">{{ partnership.name }}</b>
                        <span class="block text-muted-foreground"
                            >{{ label('partnershipType', partnership.type)
                            }}{{
                                partnership.partner_name
                                    ? ` · ${partnership.partner_name}`
                                    : ''
                            }}</span
                        >
                        <span class="block text-xs text-muted-foreground"
                            >{{ formatDate(partnership.start_date) }} –
                            {{
                                partnership.end_date
                                    ? formatDate(partnership.end_date)
                                    : 'tanpa batas akhir'
                            }}</span
                        >
                    </span>
                    <StatusBadge
                        enum-key="partnershipStatus"
                        :value="partnership.status"
                    />
                </li>
            </ul>
        </section>
    </div>
</template>
