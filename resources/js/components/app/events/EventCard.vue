<script setup lang="ts">
import {
    CalendarDays,
    ChevronRight,
    GraduationCap,
    MapPin,
    Ticket,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { useEnums } from '@/composables/useEnums';
import {
    eventCourts,
    eventDates,
    eventFee,
    eventHours,
    eventParticipants,
    showsRegistration,
    STATUS_LOOK,
    TYPE_LOOK,
    VISIBILITY_LOOK,
} from './event-look';
import type { EventRow } from './types';

/** Satu event sebagai kartu poster; seluruh kartu membuka rinciannya. */
const props = defineProps<{ event: EventRow }>();
const emit = defineEmits<{ open: [id: number] }>();

const { label } = useEnums();
const type = computed(() => TYPE_LOOK[props.event.type]);
const status = computed(() => STATUS_LOOK[props.event.status]);
</script>

<template>
    <li
        class="group relative flex flex-col overflow-hidden rounded-xl border bg-card shadow-sm transition focus-within:ring-2 focus-within:ring-ring hover:border-primary hover:shadow-md"
        data-test="event-card"
    >
        <div
            class="relative aspect-[4/5] overflow-hidden"
            :class="event.status === 'cancelled' ? 'grayscale' : ''"
        >
            <img
                v-if="event.poster_url"
                :src="event.poster_url"
                :alt="`Poster ${event.name}`"
                loading="lazy"
                class="size-full object-cover"
            />
            <div
                v-else
                class="flex size-full flex-col items-center justify-center gap-3 p-4 text-center text-white"
                :class="type.band"
                data-test="event-card-placeholder"
            >
                <component :is="type.icon" class="size-16" aria-hidden="true" />
                <span class="text-sm font-bold tracking-wide uppercase">{{
                    label('eventType', event.type)
                }}</span>
            </div>
            <span class="absolute top-2 left-2 rounded-full bg-white">
                <IconBadge :icon="status.icon" :tone="status.tone">{{
                    label('eventStatus', event.status)
                }}</IconBadge>
            </span>
        </div>

        <div class="flex flex-1 flex-col gap-2 border-t p-3">
            <span
                class="inline-flex w-fit items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold text-white"
                :class="type.solid"
            >
                <component
                    :is="type.icon"
                    class="size-3.5"
                    aria-hidden="true"
                />
                {{ label('eventType', event.type) }}
            </span>
            <button
                type="button"
                class="line-clamp-2 text-left font-bold break-words outline-none after:absolute after:inset-0"
                :title="event.name"
                @click="emit('open', event.id)"
            >
                {{ event.name }}
            </button>
            <ul class="grid gap-1 text-sm">
                <li class="flex items-start gap-2">
                    <CalendarDays
                        class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ eventDates(event) }}
                    <template
                        v-if="
                            event.visibility !== 'public' && eventHours(event)
                        "
                        >· {{ eventHours(event) }}</template
                    >
                </li>
                <li class="flex items-start gap-2">
                    <MapPin
                        class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span class="line-clamp-1">{{
                        eventCourts(event.court_names)
                    }}</span>
                </li>
                <li
                    v-if="showsRegistration(event)"
                    class="flex items-start gap-2"
                >
                    <Users
                        class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ eventParticipants(event) }}
                </li>
                <li
                    v-if="event.visibility === 'public'"
                    class="flex items-start gap-2"
                >
                    <Ticket
                        class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ eventFee(event.registration_fee) }}
                </li>
            </ul>
            <div v-if="event.visibility !== 'public'">
                <IconBadge
                    :icon="VISIBILITY_LOOK[event.visibility].icon"
                    :tone="VISIBILITY_LOOK[event.visibility].tone"
                    >{{ label('eventVisibility', event.visibility) }}</IconBadge
                >
            </div>
            <div v-if="event.academy_tournament_id">
                <IconBadge :icon="GraduationCap" tone="info"
                    >Terhubung Academy</IconBadge
                >
            </div>
            <span
                class="mt-auto inline-flex h-8 items-center justify-center gap-1 rounded-md border bg-background text-sm font-medium group-hover:bg-accent"
                aria-hidden="true"
                >Lihat detail <ChevronRight class="size-4"
            /></span>
        </div>
    </li>
</template>
